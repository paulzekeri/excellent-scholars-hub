<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Assignment;
use App\Models\LearningMaterial;
use App\Models\Classes;
use App\Models\ClassSubject;
use App\Models\Submission;
use App\Models\Tutor;
use App\Models\ClassSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OversightController extends Controller
{
    /**
     * View attendance records, optionally limited to a single class and/or tutor.
     *
     * The filter bar submits ?class_id=N and ?tutor_id=N to this action, and
     * /attendance/class/{classId} reaches the same view.
     */
    public function attendance(Request $request)
    {
        $classes = Classes::with('tutor.user')->get();

        return $this->attendanceView(
            $classes,
            $this->matchClass($classes, $request->input('class_id')),
            $request->input('tutor_id')
        );
    }

    /**
     * View all assignments and submissions, optionally limited to one class.
     */
    public function assignments(Request $request)
    {
        $classes = Classes::all();

        return $this->assignmentsView($classes, $this->matchClass($classes, $request->input('class_id')));
    }

    /**
     * View all learning materials, optionally limited to one class.
     */
    public function materials(Request $request)
    {
        $classes = Classes::all();

        return $this->materialsView($classes, $this->matchClass($classes, $request->input('class_id')));
    }

    /**
     * Filter attendance by class (and, optionally, tutor).
     */
    public function attendanceByClass(Request $request, $classId)
    {
        $classes = Classes::with('tutor.user')->get();

        return $this->attendanceView(
            $classes,
            Classes::findOrFail($classId),
            $request->input('tutor_id')
        );
    }

    /**
     * Filter assignments by class.
     */
    public function assignmentsByClass($classId)
    {
        $classes = Classes::all();

        return $this->assignmentsView($classes, Classes::findOrFail($classId));
    }

    /**
     * Filter materials by class.
     */
    public function materialsByClass($classId)
    {
        $classes = Classes::all();

        return $this->materialsView($classes, Classes::findOrFail($classId));
    }

    private function attendanceView($classes, $selectedClass, $tutorId = null)
    {
        // The tutor list follows the class: with a class chosen only its own
        // teachers are offered, so the two filters can never contradict each other.
        $tutors = $this->tutorOptions($selectedClass);
        $selectedTutor = $this->matchTutor($tutors, $tutorId);

        $attendance = Attendance::with(['classSchedule.class', 'classSchedule.tutor.user', 'learner.user'])
            ->join('class_schedules', 'attendance.class_schedule_id', '=', 'class_schedules.id')
            ->when($selectedClass, function ($query) use ($selectedClass) {
                $query->where('class_schedules.class_id', $selectedClass->id);
            })
            ->when($selectedTutor, function ($query) use ($selectedTutor) {
                $query->where('class_schedules.tutor_id', $selectedTutor->id);
            })
            ->select('attendance.*', 'class_schedules.class_id', 'class_schedules.start_time')
            ->orderBy('class_schedules.start_time', 'desc')
            ->paginate(50)
            ->withQueryString();

        return view('admin.oversight.attendance', compact('attendance', 'classes', 'tutors', 'selectedClass', 'selectedTutor'));
    }

    /**
     * Tutors offered in the attendance filter. With a class chosen the list
     * narrows to the people who actually teach it — its lead tutor and the
     * teacher of each of its subjects.
     *
     * @return \Illuminate\Support\Collection<int, Tutor>
     */
    private function tutorOptions($selectedClass = null)
    {
        $tutors = Tutor::with('user')->get();

        if ($selectedClass) {
            $ids = ClassSubject::where('class_id', $selectedClass->id)
                ->pluck('tutor_id')
                ->push($selectedClass->tutor_id)
                ->filter()
                ->unique();

            $tutors = $tutors->filter(function ($tutor) use ($ids) {
                return $ids->contains($tutor->id);
            });
        }

        return $tutors
            ->sortBy(function ($tutor) {
                return mb_strtolower((string) optional($tutor->user)->name);
            })
            ->values();
    }

    /**
     * Match the submitted tutor_id against the offered tutors. Blank, stale or
     * unknown values fall back to "All Tutors" so an old link still renders.
     */
    private function matchTutor($tutors, $tutorId)
    {
        if ($tutorId === null || $tutorId === '') {
            return null;
        }

        return $tutors->first(function ($tutor) use ($tutorId) {
            return (int) $tutor->id === (int) $tutorId;
        });
    }

    private function assignmentsView($classes, $selectedClass)
    {
        $assignments = Assignment::with(['class', 'tutor.user', 'submissions.learner.user'])
            ->when($selectedClass, function ($query) use ($selectedClass) {
                $query->where('class_id', $selectedClass->id);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(50)
            ->withQueryString();

        return view('admin.oversight.assignments', compact('assignments', 'classes', 'selectedClass'));
    }

    private function materialsView($classes, $selectedClass)
    {
        $materials = LearningMaterial::with(['class', 'tutor.user'])
            ->when($selectedClass, function ($query) use ($selectedClass) {
                $query->where('class_id', $selectedClass->id);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(50)
            ->withQueryString();

        return view('admin.oversight.materials', compact('materials', 'classes', 'selectedClass'));
    }

    /**
     * Match the submitted class_id against the loaded classes. Blank or unknown
     * values fall back to "All Classes" so a stale link still renders.
     */
    private function matchClass($classes, $classId)
    {
        if ($classId === null || $classId === '') {
            return null;
        }

        return $classes->first(function ($class) use ($classId) {
            return (int) $class->id === (int) $classId;
        });
    }

    /**
     * Review every submission for a single assignment (admins and the CEO).
     */
    public function submissions(Assignment $assignment)
    {
        $assignment->load(['class', 'tutor.user']);

        $submissions = Submission::where('assignment_id', $assignment->id)
            ->with('learner.user')
            ->get();

        return view('admin.oversight.submissions', compact('assignment', 'submissions'));
    }

    /**
     * Grade a learner submission on behalf of the class tutor.
     */
    public function gradeSubmission(Request $request, Submission $submission)
    {
        $assignment = $submission->assignment;

        $validated = $request->validate([
            'score' => 'required|integer|min:0|max:' . $assignment->total_points,
            'feedback' => 'nullable|string',
        ]);

        $submission->update([
            'score' => $validated['score'],
            'feedback' => $validated['feedback'] ?? null,
            'status' => 'graded',
            'graded_at' => now(),
        ]);

        return redirect()->route('admin.oversight.assignments.submissions', $assignment)
            ->with('success', 'Submission graded successfully.');
    }

    /**
     * Download a submitted assignment file.
     */
    public function downloadSubmission(Submission $submission)
    {
        if (!$submission->file_path || !Storage::disk('public')->exists($submission->file_path)) {
            return redirect()->back()->with('error', 'File not found.');
        }

        return Storage::disk('public')->download($submission->file_path);
    }
}
