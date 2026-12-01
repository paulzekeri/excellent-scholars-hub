<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Classes;
use App\Models\ClassSchedule;
use App\Models\Learner;
use App\Models\Role;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The sessions the tutors created before the meeting link was compulsory cannot
 * be joined at all. The school clears them out from Academics → Schedules →
 * "Sessions without a link": pick a class and a date range, review the list, then
 * delete the set — without ever touching a session that has a link, a completed
 * session, or one outside the range.
 */
class AdminScheduleCleanupTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $roleSlug, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => strtolower(preg_replace('/[^a-z0-9]+/i', '.', $name)) . '.' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role_id' => Role::where('slug', $roleSlug)->firstOrFail()->id,
            'is_active' => true,
        ]);
    }

    private function makeTutor(string $name): Tutor
    {
        return Tutor::create(['user_id' => $this->makeUser('tutor', $name)->id]);
    }

    private function makeClass(Tutor $tutor, string $name): Classes
    {
        return Classes::create([
            'name' => $name,
            'code' => 'CL-' . strtoupper(uniqid()),
            'tutor_id' => $tutor->id,
            'is_active' => true,
        ]);
    }

    private function makeSchedule(
        Classes $class,
        Tutor $tutor,
        string $title,
        string $start = '2026-11-24 10:00:00',
        ?string $link = null,
        string $status = 'scheduled'
    ): ClassSchedule {
        return ClassSchedule::create([
            'class_id' => $class->id,
            'tutor_id' => $tutor->id,
            'title' => $title,
            'start_time' => $start,
            'end_time' => date('Y-m-d H:i:s', strtotime($start) + 3600),
            'meeting_link' => $link,
            'status' => $status,
        ]);
    }

    private function makeLearner(string $name): Learner
    {
        return Learner::create(['user_id' => $this->makeUser('learner', $name)->id]);
    }

    public function test_the_cleanup_screen_lists_only_linkless_sessions_in_the_chosen_range(): void
    {
        $admin = $this->makeUser('admin', 'Cleanup Admin');
        $tutor = $this->makeTutor('Cleanup Tutor');
        $classA = $this->makeClass($tutor, 'Cleanup Class A');
        $classB = $this->makeClass($tutor, 'Cleanup Class B');

        $target = $this->makeSchedule($classA, $tutor, 'No Link In Range');
        $this->makeSchedule($classB, $tutor, 'No Link Other Class');
        $this->makeSchedule($classA, $tutor, 'Has Link In Range', '2026-11-24 11:00:00', 'https://meet.google.com/ok');
        $this->makeSchedule($classA, $tutor, 'No Link Out Of Range', '2030-05-05 10:00:00');
        $this->makeSchedule($classA, $tutor, 'No Link Completed', '2026-11-24 12:00:00', null, 'completed');

        $this->actingAs($admin)
            ->get(route('admin.schedules.without-links', [
                'class_id' => $classA->id,
                'from' => '2026-11-23',
                'to' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee('Sessions Without a Meeting Link')
            ->assertSee('No Link In Range')
            ->assertDontSee('No Link Other Class')
            ->assertDontSee('Has Link In Range')
            ->assertDontSee('No Link Out Of Range')
            ->assertDontSee('No Link Completed')
            ->assertSee(route('admin.schedules.without-links.destroy'), false);

        $this->assertNotNull($target->fresh());
    }

    public function test_deleting_removes_only_the_linkless_sessions_in_the_range(): void
    {
        $admin = $this->makeUser('admin', 'Cleanup Delete Admin');
        $tutor = $this->makeTutor('Cleanup Delete Tutor');
        $classA = $this->makeClass($tutor, 'Delete Class A');
        $classB = $this->makeClass($tutor, 'Delete Class B');

        $target = $this->makeSchedule($classA, $tutor, 'Delete Me');
        $otherClass = $this->makeSchedule($classB, $tutor, 'Keep Other Class');
        $withLink = $this->makeSchedule($classA, $tutor, 'Keep With Link', '2026-11-24 11:00:00', 'https://zoom.us/j/123');
        $outOfRange = $this->makeSchedule($classA, $tutor, 'Keep Out Of Range', '2030-05-05 10:00:00');
        $completed = $this->makeSchedule($classA, $tutor, 'Keep Completed', '2026-11-24 12:00:00', null, 'completed');

        $this->actingAs($admin)
            ->delete(route('admin.schedules.without-links.destroy'), [
                'class_id' => $classA->id,
                'from' => '2026-11-23',
                'to' => '2026-11-30',
                'confirm' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($target->fresh());
        $this->assertNotNull($otherClass->fresh());
        $this->assertNotNull($withLink->fresh());
        $this->assertNotNull($outOfRange->fresh());
        $this->assertNotNull($completed->fresh());

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'schedule.cleanup',
            'user_id' => $admin->id,
        ]);
    }

    public function test_the_attendance_of_a_deleted_session_goes_with_it(): void
    {
        $admin = $this->makeUser('admin', 'Attendance Cleanup Admin');
        $tutor = $this->makeTutor('Attendance Cleanup Tutor');
        $class = $this->makeClass($tutor, 'Attendance Cleanup Class');
        $schedule = $this->makeSchedule($class, $tutor, 'Attendance Session');
        $learner = $this->makeLearner('Attendance Cleanup Learner');

        $attendance = Attendance::create([
            'class_schedule_id' => $schedule->id,
            'learner_id' => $learner->id,
            'status' => 'present',
            'marked_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.schedules.without-links.destroy'), [
                'class_id' => $class->id,
                'from' => '2026-11-23',
                'to' => '2026-11-30',
                'confirm' => '1',
            ])
            ->assertSessionHas('success');

        $this->assertNull($schedule->fresh());
        $this->assertDatabaseMissing('attendance', ['id' => $attendance->id]);
    }

    public function test_a_completed_session_is_never_deleted(): void
    {
        $admin = $this->makeUser('admin', 'Completed Cleanup Admin');
        $tutor = $this->makeTutor('Completed Cleanup Tutor');
        $class = $this->makeClass($tutor, 'Completed Cleanup Class');
        $completed = $this->makeSchedule($class, $tutor, 'Counted On The Report', '2026-11-24 10:00:00', null, 'completed');

        $this->actingAs($admin)
            ->delete(route('admin.schedules.without-links.destroy'), [
                'class_id' => $class->id,
                'from' => '2026-11-23',
                'to' => '2026-11-30',
                'confirm' => '1',
            ])
            ->assertSessionHas('error');

        $this->assertNotNull($completed->fresh());
    }

    public function test_a_class_or_a_date_range_is_required(): void
    {
        $admin = $this->makeUser('admin', 'Scope Admin');
        $tutor = $this->makeTutor('Scope Tutor');
        $class = $this->makeClass($tutor, 'Scope Class');
        $schedule = $this->makeSchedule($class, $tutor, 'Scope Session');

        $this->actingAs($admin)
            ->delete(route('admin.schedules.without-links.destroy'), [
                'class_id' => '',
                'from' => '',
                'to' => '',
                'confirm' => '1',
            ])
            ->assertRedirect(route('admin.schedules.without-links'))
            ->assertSessionHas('error');

        $this->assertNotNull($schedule->fresh());
    }

    public function test_the_confirmation_box_is_required(): void
    {
        $admin = $this->makeUser('admin', 'Confirm Admin');
        $tutor = $this->makeTutor('Confirm Tutor');
        $class = $this->makeClass($tutor, 'Confirm Class');
        $schedule = $this->makeSchedule($class, $tutor, 'Confirm Session');

        $this->actingAs($admin)
            ->from(route('admin.schedules.without-links'))
            ->delete(route('admin.schedules.without-links.destroy'), [
                'class_id' => $class->id,
                'from' => '2026-11-23',
                'to' => '2026-11-30',
            ])
            ->assertSessionHasErrors('confirm');

        $this->assertNotNull($schedule->fresh());
    }

    public function test_the_end_date_cannot_come_before_the_start_date(): void
    {
        $admin = $this->makeUser('admin', 'Dates Admin');

        $this->actingAs($admin)
            ->from(route('admin.schedules.without-links'))
            ->get(route('admin.schedules.without-links', ['from' => '2026-11-30', 'to' => '2026-11-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_a_tutor_cannot_open_the_cleanup_screen(): void
    {
        $tutor = $this->makeTutor('Cleanup Intruder');

        $this->actingAs($tutor->user)
            ->get(route('admin.schedules.without-links'))
            ->assertForbidden();
    }

    public function test_the_schedules_page_links_to_the_cleanup_screen(): void
    {
        $admin = $this->makeUser('admin', 'Link To Cleanup Admin');

        $this->actingAs($admin)
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Sessions without a link')
            ->assertSee(route('admin.schedules.without-links'), false);
    }
}
