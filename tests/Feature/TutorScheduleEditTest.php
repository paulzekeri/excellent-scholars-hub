<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\ClassSchedule;
use App\Models\Role;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Client feedback: a lesson sometimes moves and a video room sometimes has to be
 * replaced, so the tutor fixes those two things themselves instead of asking the
 * school office — and nothing else on the session can be changed from there.
 *
 * The same round makes the meeting link compulsory when a tutor schedules a
 * class: no more "leave it blank and a room is generated".
 */
class TutorScheduleEditTest extends TestCase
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
            'code' => 'TE-' . strtoupper(uniqid()),
            'tutor_id' => $tutor->id,
            'is_active' => true,
        ]);
    }

    private function makeSchedule(
        Classes $class,
        Tutor $tutor,
        string $title = 'Physics lesson',
        string $start = '2026-11-23 09:00:00',
        string $status = 'scheduled'
    ): ClassSchedule {
        return ClassSchedule::create([
            'class_id' => $class->id,
            'tutor_id' => $tutor->id,
            'title' => $title,
            'start_time' => $start,
            'end_time' => date('Y-m-d H:i:s', strtotime($start) + 3600),
            'meeting_link' => 'https://meet.google.com/old-room',
            'meeting_platform' => 'google_meet',
            'status' => $status,
        ]);
    }

    public function test_a_tutor_can_change_the_time_and_the_link_of_their_own_session(): void
    {
        $tutor = $this->makeTutor('Editing Tutor');
        $class = $this->makeClass($tutor, 'Editing Class');
        $schedule = $this->makeSchedule($class, $tutor);

        $this->actingAs($tutor->user)
            ->get(route('tutor.schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('Edit Class Session')
            ->assertSee('Physics lesson')
            ->assertSee('value="2026-11-23T09:00"', false)
            ->assertSee('value="2026-11-23T10:00"', false)
            ->assertSee('https://meet.google.com/old-room');

        $this->actingAs($tutor->user)
            ->put(route('tutor.schedules.update', $schedule), [
                'start_time' => '2026-11-24 14:00',
                'end_time' => '2026-11-24 15:30',
                'meeting_link' => 'https://zoom.us/j/987654321',
            ])
            ->assertRedirect(route('tutor.schedules.index', ['week' => '2026-11-24']))
            ->assertSessionHas('success');

        $schedule = $schedule->fresh();

        $this->assertSame('2026-11-24 14:00:00', $schedule->start_time->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-24 15:30:00', $schedule->end_time->format('Y-m-d H:i:s'));
        $this->assertSame('https://zoom.us/j/987654321', $schedule->meeting_link);

        // Nothing else on the row moved.
        $this->assertSame('Physics lesson', $schedule->title);
        $this->assertSame($class->id, $schedule->class_id);
        $this->assertSame($tutor->id, $schedule->tutor_id);
        $this->assertSame('scheduled', $schedule->status);
    }

    public function test_the_edit_form_offers_only_the_time_and_the_link(): void
    {
        $tutor = $this->makeTutor('Limited Tutor');
        $class = $this->makeClass($tutor, 'Limited Class');
        $schedule = $this->makeSchedule($class, $tutor);

        $this->actingAs($tutor->user)
            ->get(route('tutor.schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('name="start_time"', false)
            ->assertSee('name="end_time"', false)
            ->assertSee('name="meeting_link"', false)
            ->assertDontSee('name="title"', false)
            ->assertDontSee('name="class_subject_id"', false)
            ->assertDontSee('name="class_id"', false)
            ->assertDontSee('name="description"', false)
            ->assertDontSee('name="status"', false);
    }

    public function test_posting_other_fields_does_not_change_them(): void
    {
        $tutor = $this->makeTutor('Ignored Fields Tutor');
        $class = $this->makeClass($tutor, 'Ignored Fields Class');
        $schedule = $this->makeSchedule($class, $tutor);

        $otherTutor = $this->makeTutor('Other Teacher');
        $otherClass = $this->makeClass($otherTutor, 'Other Class');

        $this->actingAs($tutor->user)
            ->put(route('tutor.schedules.update', $schedule), [
                'title' => 'Hijacked title',
                'class_id' => $otherClass->id,
                'tutor_id' => $otherTutor->id,
                'status' => 'completed',
                'description' => 'Changed without permission',
                'start_time' => '2026-11-23 09:00',
                'end_time' => '2026-11-23 10:00',
                'meeting_link' => 'https://meet.google.com/new-room',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $schedule = $schedule->fresh();

        $this->assertSame('Physics lesson', $schedule->title);
        $this->assertSame($class->id, $schedule->class_id);
        $this->assertSame($tutor->id, $schedule->tutor_id);
        $this->assertSame('scheduled', $schedule->status);
        $this->assertNull($schedule->description);
        $this->assertSame('https://meet.google.com/new-room', $schedule->meeting_link);
    }

    public function test_a_tutor_cannot_open_or_change_another_tutors_session(): void
    {
        $owner = $this->makeTutor('Owner Tutor');
        $class = $this->makeClass($owner, 'Owned Class');
        $schedule = $this->makeSchedule($class, $owner);

        $intruder = $this->makeTutor('Intruder Tutor');

        $this->actingAs($intruder->user)
            ->get(route('tutor.schedules.edit', $schedule))
            ->assertForbidden();

        $this->actingAs($intruder->user)
            ->put(route('tutor.schedules.update', $schedule), [
                'start_time' => '2026-11-24 14:00',
                'end_time' => '2026-11-24 15:00',
                'meeting_link' => 'https://meet.google.com/intruder-room',
            ])
            ->assertForbidden();

        $this->assertSame('https://meet.google.com/old-room', $schedule->fresh()->meeting_link);
    }

    public function test_a_completed_session_can_no_longer_be_edited(): void
    {
        $tutor = $this->makeTutor('Completed Tutor');
        $class = $this->makeClass($tutor, 'Completed Class');
        $schedule = $this->makeSchedule($class, $tutor, 'Physics lesson', '2026-11-23 09:00:00', 'completed');

        $this->actingAs($tutor->user)
            ->put(route('tutor.schedules.update', $schedule), [
                'start_time' => '2026-11-24 14:00',
                'end_time' => '2026-11-24 15:00',
                'meeting_link' => 'https://meet.google.com/late-room',
            ])
            ->assertRedirect(route('tutor.schedules.index', ['week' => '2026-11-23']))
            ->assertSessionHas('error');

        $schedule = $schedule->fresh();

        $this->assertSame('2026-11-23 09:00:00', $schedule->start_time->format('Y-m-d H:i:s'));
        $this->assertSame('https://meet.google.com/old-room', $schedule->meeting_link);
    }

    public function test_the_end_time_must_come_after_the_start_time(): void
    {
        $tutor = $this->makeTutor('Backwards Tutor');
        $class = $this->makeClass($tutor, 'Backwards Class');
        $schedule = $this->makeSchedule($class, $tutor);

        $this->actingAs($tutor->user)
            ->from(route('tutor.schedules.edit', $schedule))
            ->put(route('tutor.schedules.update', $schedule), [
                'start_time' => '2026-11-24 15:00',
                'end_time' => '2026-11-24 14:00',
                'meeting_link' => 'https://meet.google.com/backwards-room',
            ])
            ->assertSessionHasErrors('end_time');

        $this->assertSame('2026-11-23 09:00:00', $schedule->fresh()->start_time->format('Y-m-d H:i:s'));
    }

    public function test_a_meeting_link_is_required_when_a_tutor_schedules_a_class(): void
    {
        $tutor = $this->makeTutor('No Link Tutor');
        $class = $this->makeClass($tutor, 'No Link Class');

        $this->actingAs($tutor->user)
            ->from(route('tutor.schedules.create'))
            ->post(route('tutor.schedules.store'), [
                'class_id' => $class->id,
                'title' => 'Lesson with no room',
                'start_time' => '2026-11-23 09:00:00',
                'end_time' => '2026-11-23 10:00:00',
                'meeting_link' => '',
            ])
            ->assertSessionHasErrors('meeting_link');

        $this->assertSame(0, ClassSchedule::where('class_id', $class->id)->count());

        // With a real link the same submission is accepted, and the tutor's own
        // link is stored — nothing is generated for them.
        $this->actingAs($tutor->user)->post(route('tutor.schedules.store'), [
            'class_id' => $class->id,
            'title' => 'Lesson with a room',
            'start_time' => '2026-11-23 09:00:00',
            'end_time' => '2026-11-23 10:00:00',
            'meeting_platform' => 'google_meet',
            'meeting_link' => 'https://meet.google.com/tutor-room',
        ])->assertRedirect(route('tutor.schedules.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('class_schedules', [
            'class_id' => $class->id,
            'meeting_link' => 'https://meet.google.com/tutor-room',
        ]);
    }

    public function test_the_new_schedule_form_no_longer_offers_a_free_generated_room(): void
    {
        $tutor = $this->makeTutor('Form Link Tutor');

        $this->actingAs($tutor->user)
            ->get(route('tutor.schedules.create'))
            ->assertOk()
            ->assertSee('name="meeting_link"', false)
            ->assertSee('Required.')
            ->assertDontSee('Leave this blank')
            // The school creates the link, so there is no platform to choose.
            ->assertDontSee('Meeting Platform')
            ->assertDontSee('name="meeting_platform"', false);
    }
}
