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
 * Administrators review attendance across the whole school. The page used to
 * filter by class only; a tutor filter sits beside it now, because the question
 * "how is Mr Ade's attendance looking?" is asked as often as "how is this class
 * doing?", and a class can run several subjects with different teachers.
 */
class AdminAttendanceFilterTest extends TestCase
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
            'code' => 'AT-' . strtoupper(uniqid()),
            'tutor_id' => $tutor->id,
            'is_active' => true,
        ]);
    }

    private function makeLearner(string $name): Learner
    {
        return Learner::create(['user_id' => $this->makeUser('learner', $name)->id]);
    }

    /** A past session with one attendance row: what the oversight page lists. */
    private function markAttendance(Classes $class, Tutor $tutor, Learner $learner, string $start): void
    {
        $schedule = ClassSchedule::create([
            'class_id' => $class->id,
            'tutor_id' => $tutor->id,
            'title' => $class->name . ' lesson',
            'start_time' => $start,
            'end_time' => date('Y-m-d H:i:s', strtotime($start) + 3600),
            'meeting_link' => 'https://meet.google.com/attendance-room',
            'status' => 'completed',
        ]);

        Attendance::create([
            'class_schedule_id' => $schedule->id,
            'learner_id' => $learner->id,
            'status' => 'present',
            'marked_at' => now(),
        ]);
    }

    /**
     * Two tutors, two classes, one attendance row each.
     *
     * @return array{0: User, 1: Tutor, 2: Tutor, 3: Classes, 4: Classes}
     */
    private function seedTwoTeachers(): array
    {
        $admin = $this->makeUser('admin', 'Attendance Admin');
        $ada = $this->makeTutor('Ada Attendance');
        $bayo = $this->makeTutor('Bayo Attendance');
        $adaClass = $this->makeClass($ada, 'Attendance Maths Class');
        $bayoClass = $this->makeClass($bayo, 'Attendance Physics Class');

        $this->markAttendance($adaClass, $ada, $this->makeLearner('Alpha Learner'), '2026-11-20 10:00:00');
        $this->markAttendance($bayoClass, $bayo, $this->makeLearner('Bravo Learner'), '2026-11-21 11:00:00');

        return [$admin, $ada, $bayo, $adaClass, $bayoClass];
    }

    public function test_the_page_offers_a_tutor_filter_next_to_the_class_filter(): void
    {
        [$admin] = $this->seedTwoTeachers();

        $this->actingAs($admin)
            ->get(route('admin.oversight.attendance'))
            ->assertOk()
            ->assertSee('Filter by Class:')
            ->assertSee('Filter by Tutor:')
            ->assertSee('name="class_id"', false)
            ->assertSee('name="tutor_id"', false)
            ->assertSee('All Classes')
            ->assertSee('All Tutors')
            ->assertSee('Ada Attendance')
            ->assertSee('Bayo Attendance');
    }

    public function test_attendance_can_be_filtered_by_tutor(): void
    {
        [$admin, $ada, , $adaClass] = $this->seedTwoTeachers();

        $this->actingAs($admin)
            ->get(route('admin.oversight.attendance', ['tutor_id' => $ada->id]))
            ->assertOk()
            ->assertSee('Alpha Learner')
            ->assertDontSee('Bravo Learner')
            // The class filter keeps its own value, and the tutor stays selected.
            ->assertSee('value="' . $adaClass->id . '"', false)
            ->assertSee('value="' . $ada->id . '" selected', false);
    }

    public function test_attendance_can_be_filtered_by_class_and_tutor_together(): void
    {
        [$admin, $ada, , $adaClass] = $this->seedTwoTeachers();

        $this->actingAs($admin)
            ->get(route('admin.oversight.attendance', ['class_id' => $adaClass->id, 'tutor_id' => $ada->id]))
            ->assertOk()
            ->assertSee('Alpha Learner')
            ->assertDontSee('Bravo Learner');
    }

    public function test_the_tutor_list_narrows_to_the_chosen_class(): void
    {
        [$admin, $ada, $bayo, $adaClass] = $this->seedTwoTeachers();

        $this->actingAs($admin)
            ->get(route('admin.oversight.attendance', ['class_id' => $adaClass->id]))
            ->assertOk()
            ->assertSee('Ada Attendance')
            ->assertDontSee('Bayo Attendance');
    }

    public function test_a_tutor_who_does_not_teach_the_chosen_class_is_ignored(): void
    {
        [$admin, $ada, , , $bayoClass] = $this->seedTwoTeachers();

        // Bayo's class + Ada as the tutor: the tutor list for that class does not
        // contain Ada, so the stale filter falls back to the class alone instead
        // of quietly showing nothing.
        $this->actingAs($admin)
            ->get(route('admin.oversight.attendance', ['class_id' => $bayoClass->id, 'tutor_id' => $ada->id]))
            ->assertOk()
            ->assertSee('Bravo Learner')
            ->assertDontSee('Alpha Learner');
    }

    public function test_the_class_link_route_keeps_the_tutor_filter(): void
    {
        [$admin, , $bayo, , $bayoClass] = $this->seedTwoTeachers();

        $this->actingAs($admin)
            ->get(route('admin.oversight.attendance.class', ['classId' => $bayoClass->id, 'tutor_id' => $bayo->id]))
            ->assertOk()
            ->assertSee('Bravo Learner')
            ->assertDontSee('Alpha Learner');
    }

    public function test_the_records_show_who_taught_the_session(): void
    {
        [$admin] = $this->seedTwoTeachers();

        $this->actingAs($admin)
            ->get(route('admin.oversight.attendance'))
            ->assertOk()
            ->assertSee('Tutor')
            ->assertSee('Ada Attendance')
            ->assertSee('Bayo Attendance');
    }

    public function test_a_tutor_cannot_open_the_attendance_oversight_page(): void
    {
        [$admin, $ada] = $this->seedTwoTeachers();

        $this->actingAs($ada->user)
            ->get(route('admin.oversight.attendance'))
            ->assertForbidden();
    }
}
