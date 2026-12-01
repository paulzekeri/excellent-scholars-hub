<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ClassSchedule;
use App\Models\Classes;
use App\Models\ClassSubject;
use App\Services\ClassScheduleService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $tutor = auth()->user()->tutor;

        // The same problem as the admin list: a tutor teaching one class for
        // years would page through hundreds of sessions. Open on the current
        // week; "All schedules" keeps the full history for reference.
        $scope = $request->query('view') === 'all' ? 'all' : 'week';
        $weekStart = $scope === 'week' ? ClassScheduleService::weekStart($request->query('week')) : null;
        $weekEnd = $weekStart ? $weekStart->copy()->addDays(6) : null;

        $query = ClassSchedule::where('tutor_id', $tutor->id)
            ->with('class', 'classSubject.subject', 'classSubject.tutor.user')
            ->when($weekStart, function ($query) use ($weekStart) {
                // start_time is on the school clock; the week is the tutor's.
                $query->whereBetween('start_time', [
                    ClassScheduleService::storedTime($weekStart->copy()->startOfDay()),
                    ClassScheduleService::storedTime($weekStart->copy()->addDays(6)->endOfDay()),
                ]);
            });

        if ($scope === 'all') {
            $schedules = $query->orderBy('start_time')->paginate(25)->withQueryString();
        } else {
            $schedules = $query->orderBy('start_time')->get();
        }

        return view('tutor.schedules.index', [
            'schedules' => $schedules,
            'scope' => $scope,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'matchedSessions' => $scope === 'all' ? $schedules->total() : $schedules->count(),
        ]);
    }

    public function create()
    {
        $tutor = auth()->user()->tutor;

        // A tutor schedules only the class subjects they themselves teach. The
        // session's teacher is read from that row, so another subject's lessons
        // never end up under the wrong tutor.
        $classSubjects = ClassSubject::with(['class', 'subject'])
            ->where('tutor_id', $tutor->id)
            ->whereHas('class', function ($query) {
                $query->where('is_active', true);
            })
            ->get()
            ->sortBy(function (ClassSubject $row) {
                return mb_strtolower(($row->class->name ?? '') . '|' . ($row->subject->name ?? ''));
            })
            ->values();

        return view('tutor.schedules.create', [
            'classSubjects' => $classSubjects,
            'weekdays' => ClassScheduleService::weekdays(),
        ]);
    }

    public function store(Request $request)
    {
        $tutor = auth()->user()->tutor;
        $service = app(ClassScheduleService::class);

        $repeat = $request->input('repeat') === ClassScheduleService::REPEAT_WEEKLY
            ? ClassScheduleService::REPEAT_WEEKLY
            : ClassScheduleService::REPEAT_NONE;

        $validated = $request->validate(array_merge([
            // New flow: choose one of the tutor's own class subjects.
            'class_subject_id' => [
                'nullable',
                Rule::exists('class_subject', 'id')->where('tutor_id', $tutor->id),
            ],
            // Legacy flow (old bookmarks/API): class only, as before.
            'class_id' => [
                'required_without:class_subject_id',
                Rule::exists('classes', 'id')->whereIn('id', Classes::idsTaughtBy($tutor->id)),
            ],
            'title' => 'required|string|max:255',
            // A scheduled class is a video lesson, so the tutor must supply the
            // room the learners will join. Nothing is generated automatically.
            'meeting_link' => 'required|url|max:255',
            'meeting_platform' => 'nullable|in:google_meet,zoom,jitsi',
            'description' => 'nullable|string',
            // A tutor can set the Monday lesson once and repeat it every week,
            // or run the same class on several days at different times.
            'repeat' => 'nullable|in:none,weekly',
        ], ClassScheduleService::repeatRules($repeat)));

        if (! empty($validated['class_subject_id'])) {
            $classSubject = ClassSubject::findOrFail($validated['class_subject_id']);

            $validated['class_id'] = $classSubject->class_id;
        } else {
            if (array_key_exists('class_subject_id', $validated)) {
                $validated['class_subject_id'] = null;
            }
        }

        if ($errors = $service->seriesErrors($validated)) {
            throw ValidationException::withMessages($errors);
        }

        $validated['tutor_id'] = $tutor->id;

        $sessions = $service->createSeries($validated);

        $message = $sessions->count() > 1
            ? $sessions->count() . ' sessions created — every ' . ClassScheduleService::slotSummary($sessions)
                . ' from ' . $sessions->first()->start_time->format('M d, Y') . '.'
            : 'Schedule created successfully.';

        return redirect()->route('tutor.schedules.index')->with('success', $message);
    }

    /**
     * Change the time or the video link of one of this tutor's own sessions.
     *
     * Only those two things are editable: class, subject, teacher, title and
     * description stay exactly as the school set them, so a lesson can never be
     * quietly moved to another class or handed to another teacher here.
     */
    public function edit(ClassSchedule $schedule)
    {
        $this->ensureOwnSchedule($schedule);

        $schedule->load('class', 'classSubject.subject');

        return view('tutor.schedules.edit', ['schedule' => $schedule]);
    }

    public function update(Request $request, ClassSchedule $schedule)
    {
        $this->ensureOwnSchedule($schedule);

        // A completed session already counts on the monthly tutor report, so its
        // date must not move afterwards. The school office can still correct it.
        if ($schedule->isCompleted()) {
            return redirect()
                ->route('tutor.schedules.index', ['week' => $schedule->startInViewerTimeZone()->toDateString()])
                ->with('error', 'This session is already marked as completed, so its time and meeting link can no longer be changed. Ask the school office if it needs correcting.');
        }

        $validated = $request->validate([
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'meeting_link' => 'required|url|max:255',
        ]);

        // Only these three columns are written, whatever else is posted.
        $schedule->update([
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'meeting_link' => $validated['meeting_link'],
        ]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'schedule.updated',
            'description' => 'Tutor changed the time and meeting link of "' . $schedule->title . '".',
            'model_type' => ClassSchedule::class,
            'model_id' => $schedule->id,
        ]);

        // Land back on the week the session now belongs to, so a lesson moved to
        // another week is still in front of the tutor after saving.
        return redirect()
            ->route('tutor.schedules.index', ['week' => $schedule->startInViewerTimeZone()->toDateString()])
            ->with('success', 'Session updated — the class now sees the new time and meeting link.');
    }

    /** A tutor may only touch the sessions that are their own. */
    private function ensureOwnSchedule(ClassSchedule $schedule): void
    {
        $tutor = auth()->user()->tutor;

        abort_unless(
            $tutor && (int) $schedule->tutor_id === (int) $tutor->id,
            403,
            'You can only change your own class sessions.'
        );
    }

    public function markCompleted(ClassSchedule $schedule)
    {
        if ($schedule->isCompleted()) {
            return redirect()->back()->with('error', 'This class session is already marked as completed.');
        }

        // Ensure the schedule's end time has already passed
        if (! $schedule->hasEnded()) {
            return redirect()->back()->with('error', 'This class session has not ended yet. You can only mark it as completed after the scheduled end time.');
        }

        $schedule->update([
            'status' => 'completed',
            'completed_at' => now(),
            'completed_by' => auth()->id(),
        ]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'schedule.completed',
            'description' => 'Tutor marked "' . $schedule->title . '" as completed.',
            'model_type' => ClassSchedule::class,
            'model_id' => $schedule->id,
        ]);

        return redirect()->back()->with('success', 'Class marked as completed.');
    }
}
