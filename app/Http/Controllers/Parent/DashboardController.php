<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\ClassSchedule;
use App\Models\Learner;
use App\Models\LearningMaterial;
use App\Models\LearningGoal;
use App\Models\Payment;
use App\Models\Submission;
use App\Services\ClassScheduleService;
use App\Services\LearnerPasswordResetService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    /**
     * Sections available on the child details screen.
     */
    private const TABS = [
        'overview' => 'Overview',
        'schedule' => 'Class Schedule',
        'pending' => 'Pending Assignments',
        'completed' => 'Completed Assignments',
        'materials' => 'Materials Shared',
        'attendance' => 'Attendance',
        'goals' => 'Learning Goals',
    ];

    public function index()
    {
        $parent = auth()->user()->parent;

        $children = $parent
            ? Learner::where('parent_id', $parent->id)
                ->with(['user', 'classes:id,name,code'])
                ->orderBy('id')
                ->get()
            : collect();

        $childStats = $children->mapWithKeys(function (Learner $child) {
            return [$child->id => $this->statsFor($child)];
        });

        // Each child card previews this week's sessions only. Clicking opens the
        // child's schedule tab, which opens on the same week.
        $weekStart = ClassScheduleService::weekStart();
        $childWeekSessions = $children->mapWithKeys(function (Learner $child) use ($weekStart) {
            return [
                $child->id => $this->sessionsForWeek($child->classes->pluck('id'), $weekStart)->get(),
            ];
        });

        // Goals the school shared with this parent, across every child, so the
        // dashboard can show them without opening a child first.
        $sharedGoals = $this->dashboardGoals($children);

        return view('parent.dashboard', [
            'children' => $children,
            'childStats' => $childStats,
            'childWeekSessions' => $childWeekSessions,
            'weekStart' => $weekStart,
            'weekEnd' => $weekStart->copy()->addDays(6),
            'totalChildren' => $children->count(),
            'totalMissedClasses' => $childStats->sum('missedClasses'),
            'sharedGoals' => $sharedGoals->take(5),
            'sharedGoalsCount' => $sharedGoals->count(),
        ]);
    }

    /**
     * Email a one-time password-reset link for one of this parent's children to
     * the parent's own address (note 12). The parent is already signed in, so
     * ownership is the only check that matters.
     */
    public function sendChildPasswordReset(Learner $learner, LearnerPasswordResetService $learners)
    {
        $this->authorizeChild($learner);

        $childUser = $learner->user;

        if (! $childUser) {
            return back()->with('error', 'This child does not have an account yet.');
        }

        $guardianEmail = auth()->user()->email;

        if (! $guardianEmail) {
            return back()->with('error', 'Add an email address to your account before requesting a reset.');
        }

        $sent = $learners->send($childUser, $guardianEmail);

        return $sent
            ? back()->with('success', 'A one-time reset link for ' . $childUser->name . ' was emailed to ' . $guardianEmail . '.')
            : back()->with('error', 'We could not send the reset email right now. Please ask the school administrator.');
    }

    public function childProgress(Request $request, Learner $learner)
    {
        $this->authorizeChild($learner);

        $tab = $request->query('tab', 'overview');
        if (! is_string($tab) || ! array_key_exists($tab, self::TABS)) {
            $tab = 'overview';
        }

        $classIds = $learner->classes()->pluck('classes.id');
        $stats = $this->statsFor($learner, $classIds);

        // The Class Schedule tab opens on the current week. "All sessions"
        // keeps the full history, and the week arrows move one week at a time.
        $scheduleScope = $request->query('view') === 'all' ? 'all' : 'week';
        $scheduleWeekStart = $scheduleScope === 'week'
            ? ClassScheduleService::weekStart($request->query('week'))
            : null;

        $data = [
            'learner' => $learner->load(['user', 'classes.tutor.user']),
            'tabs' => self::TABS,
            'tab' => $tab,
            'stats' => $stats,
            'scheduleScope' => $scheduleScope,
            'scheduleWeekStart' => $scheduleWeekStart,
            'scheduleWeekEnd' => $scheduleWeekStart ? $scheduleWeekStart->copy()->addDays(6) : null,
            'missedClasses' => $this->missedClasses($learner),
            'unrecordedSessions' => ClassSchedule::whereIn('class_id', $classIds)
                ->where('end_time', '<', now())
                ->where('status', '!=', 'cancelled')
                ->whereDoesntHave('attendance', function ($query) use ($learner) {
                    $query->where('learner_id', $learner->id);
                })
                ->with('class')
                ->orderByDesc('start_time')
                ->get(),
        ];

        switch ($tab) {
            case 'schedule':
                $data['upcomingClasses'] = $scheduleScope === 'all'
                    ? $this->allSessions($classIds)->paginate(15)->withQueryString()
                    : $this->sessionsForWeek($classIds, $scheduleWeekStart)->get();
                break;

            case 'pending':
                $data['pendingAssignments'] = $this->pendingAssignments($learner, $classIds)
                    ->paginate(10)
                    ->withQueryString();
                break;

            case 'completed':
                $data['completedSubmissions'] = $this->completedSubmissions($learner, $classIds)
                    ->paginate(10)
                    ->withQueryString();
                break;

            case 'materials':
                $data['materials'] = LearningMaterial::whereIn('class_id', $classIds)
                    ->where('status', 'published')
                    ->with(['class', 'tutor.user'])
                    ->latest()
                    ->paginate(10)
                    ->withQueryString();
                break;

            case 'attendance':
                $data['attendance'] = $this->attendanceHistory($learner)
                    ->paginate(20)
                    ->withQueryString();
                break;

            case 'goals':
                $data['goals'] = $this->sharedGoals($learner, $classIds)
                    ->paginate(10)
                    ->withQueryString();
                break;

            default:
                $data['upcomingClasses'] = $this->upcomingSessions($classIds)->take(5)->get();
                $data['pendingAssignments'] = $this->pendingAssignments($learner, $classIds)->take(5)->get();
                $data['recentAttendance'] = $this->attendanceHistory($learner)->take(5)->get();
                break;
        }

        return view('parent.child-progress', $data);
    }

    /**
     * A parent may only open children linked to their own account.
     */
    private function authorizeChild(Learner $learner)
    {
        $parent = auth()->user()->parent;

        abort_unless($parent && (int) $learner->parent_id === (int) $parent->id, 403);
    }

    /**
     * Headline numbers shown on the dashboard cards and child tabs.
     */
    private function statsFor(Learner $learner, ?Collection $classIds = null): array
    {
        $classIds = $classIds ?? $learner->classes()->pluck('classes.id');

        $attendanceCounts = Attendance::where('learner_id', $learner->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recorded = (int) $attendanceCounts->sum();
        $attended = (int) ($attendanceCounts['present'] ?? 0) + (int) ($attendanceCounts['late'] ?? 0);

        return [
            'upcomingClasses' => $this->upcomingSessions($classIds)->count(),
            // The dashboard card and the schedule tile show this week only.
            'weekSessions' => $this->sessionsForWeek($classIds, ClassScheduleService::weekStart())->count(),
            'pendingAssignments' => $this->pendingAssignments($learner, $classIds)->count(),
            'completedAssignments' => $this->completedSubmissions($learner, $classIds)->count(),
            'materials' => LearningMaterial::whereIn('class_id', $classIds)
                ->where('status', 'published')
                ->count(),
            'missedClasses' => (int) ($attendanceCounts['absent'] ?? 0),
            'attendanceRecorded' => $recorded,
            'attendanceAttended' => $attended,
            'attendanceRate' => $recorded > 0 ? (int) round($attended / $recorded * 100) : null,
            'enrolledClasses' => $classIds->count(),
            'goals' => $this->sharedGoals($learner, $classIds)->count(),
            // Verified vs pending fees for the fee summary line on the dashboard.
            'fees' => Payment::totalsForLearner($learner->id),
        ];
    }

    /**
     * Goals the school chose to share with this parent: those written for this
     * learner, class goals for a class the learner belongs to, and anything the
     * school shared with this parent by name.
     */
    private function sharedGoals(Learner $learner, ?Collection $classIds = null)
    {
        $classIds = $classIds ?? $learner->classes()->pluck('classes.id');
        $parentUserId = auth()->id();

        return LearningGoal::with(['tutor.user', 'schoolClass'])
            ->where(function ($query) use ($learner, $classIds, $parentUserId) {
                $query->where(function ($legacy) use ($learner, $classIds) {
                    $legacy->where('shared_with_parent', true)
                        ->where(function ($scope) use ($learner, $classIds) {
                            $scope->where('learner_id', $learner->id)
                                ->orWhere(function ($inner) use ($classIds) {
                                    $inner->whereNull('learner_id')->whereIn('class_id', $classIds);
                                });
                        });
                })->orWhereHas('recipients', function ($share) use ($parentUserId) {
                    $share->where('user_id', $parentUserId);
                });
            })
            ->latest('shared_at')
            ->latest();
    }

    /**
     * Every goal the school shared with this parent, across all their children.
     * The child detail screens show one child at a time; this is what the
     * dashboard lists straight away.
     *
     * @param  Collection<int, Learner>  $children
     * @return Collection<int, LearningGoal>
     */
    private function dashboardGoals(Collection $children)
    {
        if ($children->isEmpty()) {
            return collect();
        }

        $learnerIds = $children->pluck('id')->all();
        $classIds = $children->flatMap(function (Learner $child) {
            return $child->classes->pluck('id');
        })->unique()->values()->all();

        $parentUserId = auth()->id();

        return LearningGoal::with(['learner.user', 'tutor.user', 'schoolClass'])
            ->where(function ($query) use ($learnerIds, $classIds, $parentUserId) {
                $query->where(function ($legacy) use ($learnerIds, $classIds) {
                    $legacy->where('shared_with_parent', true)
                        ->where(function ($scope) use ($learnerIds, $classIds) {
                            $scope->whereIn('learner_id', $learnerIds)
                                ->orWhere(function ($inner) use ($classIds) {
                                    $inner->whereNull('learner_id')->whereIn('class_id', $classIds);
                                });
                        });
                })->orWhereHas('recipients', function ($share) use ($parentUserId) {
                    $share->where('user_id', $parentUserId);
                });
            })
            ->latest('shared_at')
            ->latest('id')
            ->get();
    }

    /**
     * Scheduled sessions that have not started yet.
     */
    private function upcomingSessions(Collection $classIds)
    {
        return ClassSchedule::whereIn('class_id', $classIds)
            ->where('start_time', '>=', now())
            ->where('status', '!=', 'cancelled')
            ->with(['class.tutor.user'])
            ->orderBy('start_time');
    }

    /**
     * Every session in one week (Monday to Sunday), including sessions that have
     * already happened this week so the week reads as a timetable.
     */
    private function sessionsForWeek(Collection $classIds, $weekStart)
    {
        // The bounds are the viewer's week; start_time is saved on the school clock.
        $start = ClassScheduleService::storedTime($weekStart->copy()->startOfDay());
        $end = ClassScheduleService::storedTime($weekStart->copy()->startOfDay()->addDays(7));

        return ClassSchedule::whereIn('class_id', $classIds)
            ->where('status', '!=', 'cancelled')
            ->where('start_time', '>=', $start)
            ->where('start_time', '<', $end)
            ->with(['class', 'classSubject.subject', 'tutor.user'])
            ->orderBy('start_time');
    }

    /** All sessions (past and upcoming) for the "All sessions" view. */
    private function allSessions(Collection $classIds)
    {
        return ClassSchedule::whereIn('class_id', $classIds)
            ->where('status', '!=', 'cancelled')
            ->with(['class', 'classSubject.subject', 'tutor.user'])
            ->orderBy('start_time');
    }

    /**
     * Assignments for the child's classes that they have not submitted.
     */
    private function pendingAssignments(Learner $learner, Collection $classIds)
    {
        return Assignment::whereIn('class_id', $classIds)
            ->whereDoesntHave('submissions', function ($query) use ($learner) {
                $query->where('learner_id', $learner->id);
            })
            ->with(['class', 'tutor.user'])
            ->orderBy('due_date');
    }

    /**
     * Submissions the child has made for assignments in their classes.
     */
    private function completedSubmissions(Learner $learner, Collection $classIds)
    {
        return Submission::where('learner_id', $learner->id)
            ->whereHas('assignment', function ($query) use ($classIds) {
                $query->whereIn('class_id', $classIds);
            })
            ->with(['assignment.class', 'assignment.tutor.user'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('created_at');
    }

    /**
     * Attendance records for the child, newest session first.
     */
    private function attendanceHistory(Learner $learner)
    {
        return Attendance::where('learner_id', $learner->id)
            ->join('class_schedules', 'attendance.class_schedule_id', '=', 'class_schedules.id')
            ->select('attendance.*', 'class_schedules.start_time')
            ->with('classSchedule.class')
            ->orderByDesc('class_schedules.start_time');
    }

    /**
     * Sessions the child was explicitly marked absent for.
     */
    private function missedClasses(Learner $learner)
    {
        return $this->attendanceHistory($learner)
            ->where('attendance.status', 'absent')
            ->get();
    }
}
