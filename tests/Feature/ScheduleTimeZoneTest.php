<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\ClassSchedule;
use App\Models\Learner;
use App\Models\Role;
use App\Models\Tutor;
use App\Models\User;
use App\Services\ViewerTimeZone;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A schedule is saved once, on the school clock (Africa/Lagos). Everyone who
 * opens it should read it on their own clock: a 1:00 pm lesson in Lagos is
 * 7:00 am in Toronto in the (northern) winter.
 */
class ScheduleTimeZoneTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $roleSlug, string $name, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $name,
            'email' => strtolower(preg_replace('/[^a-z0-9]+/i', '.', $name)) . '.' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role_id' => Role::where('slug', $roleSlug)->firstOrFail()->id,
            'is_active' => true,
        ], $attributes));
    }

    private function makeTutor(string $name): Tutor
    {
        return Tutor::create([
            'user_id' => $this->makeUser('tutor', $name)->id,
            'is_active' => true,
        ]);
    }

    private function makeClass(Tutor $tutor, string $name): Classes
    {
        return Classes::create([
            'name' => $name,
            'code' => 'TZ-' . strtoupper(uniqid()),
            'tutor_id' => $tutor->id,
            'subject' => 'Mathematics',
            'is_active' => true,
        ]);
    }

    private function makeLearner(string $name, ?string $timezone = null): Learner
    {
        return Learner::create([
            'user_id' => $this->makeUser('learner', $name, ['timezone' => $timezone])->id,
            'grade_level' => 'SS2',
        ]);
    }

    /** A session at the given moment on the school clock (Africa/Lagos). */
    private function makeSchedule(Tutor $tutor, Classes $class, string $title, string $schoolClockTime): ClassSchedule
    {
        $start = Carbon::parse($schoolClockTime, 'Africa/Lagos');

        return ClassSchedule::create([
            'class_id' => $class->id,
            'tutor_id' => $tutor->id,
            'title' => $title,
            'start_time' => $start,
            'end_time' => $start->copy()->addHour(),
            'status' => 'scheduled',
        ]);
    }

    /** A class with one learner, ready for a page request. */
    private function classWithLearner(Learner $learner, string $label): Classes
    {
        $class = $this->makeClass($this->makeTutor($label . ' Tutor'), $label . ' Class');
        $class->learners()->attach($learner->id);

        return $class->load('tutor');
    }

    public function test_a_learner_in_toronto_reads_a_lagos_lesson_on_their_own_clock(): void
    {
        $learner = $this->makeLearner('Timezone Toronto Learner', 'America/Toronto');
        $class = $this->classWithLearner($learner, 'Timezone Toronto');

        // Wednesday 14 January 2026, 1:00 pm in Lagos = 7:00 am EST in Toronto.
        $this->makeSchedule($class->tutor, $class, 'Chemistry live', '2026-01-14 13:00:00');

        $this->actingAs($learner->user)
            ->get(route('learner.classes', ['view' => 'all']))
            ->assertOk()
            ->assertSee('Chemistry live')
            ->assertSee('07:00 AM')
            ->assertSee('08:00 AM')
            ->assertSee('America/Toronto');
    }

    public function test_a_viewer_on_the_school_clock_still_sees_the_original_time(): void
    {
        $learner = $this->makeLearner('Timezone Lagos Learner');
        $class = $this->classWithLearner($learner, 'Timezone Lagos');

        $this->makeSchedule($class->tutor, $class, 'Chemistry live', '2026-01-14 13:00:00');

        $this->actingAs($learner->user)
            ->get(route('learner.classes', ['view' => 'all']))
            ->assertOk()
            ->assertSee('01:00 PM')
            ->assertSee('02:00 PM')
            ->assertSee('Africa/Lagos');
    }

    public function test_the_browser_cookie_is_honoured_even_though_it_is_not_encrypted(): void
    {
        $learner = $this->makeLearner('Timezone Cookie Learner');
        $class = $this->classWithLearner($learner, 'Timezone Cookie');

        $this->makeSchedule($class->tutor, $class, 'Physics live', '2026-01-14 13:00:00');

        // Exactly what the layout writes with document.cookie: a plain value,
        // not one of Laravel's encrypted cookies. EncryptCookies must leave it
        // alone (bootstrap/app.php) or the browser's timezone is lost.
        $this->actingAs($learner->user)
            ->withUnencryptedCookie(ViewerTimeZone::COOKIE, 'America/Toronto')
            ->get(route('learner.classes', ['view' => 'all']))
            ->assertOk()
            ->assertSee('07:00 AM')
            ->assertDontSee('01:00 PM');
    }

    public function test_an_unknown_timezone_falls_back_to_the_school_clock(): void
    {
        $learner = $this->makeLearner('Timezone Invalid Learner');
        $class = $this->classWithLearner($learner, 'Timezone Invalid');

        $this->makeSchedule($class->tutor, $class, 'Biology live', '2026-01-14 13:00:00');

        $this->actingAs($learner->user)
            ->withUnencryptedCookie(ViewerTimeZone::COOKIE, 'Not/AZone')
            ->get(route('learner.classes', ['view' => 'all']))
            ->assertOk()
            ->assertSee('01:00 PM');
    }

    public function test_the_profile_saves_and_clears_a_timezone_choice(): void
    {
        $user = $this->makeUser('parent', 'Timezone Profile Parent');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'timezone' => 'America/Toronto',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('America/Toronto', $user->fresh()->timezone);

        // A partial update that does not mention the timezone keeps it.
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('America/Toronto', $user->fresh()->timezone);

        // A blank choice goes back to "automatic" (the device's timezone).
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'timezone' => '',
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->timezone);
    }

    public function test_an_unknown_timezone_is_rejected_on_the_profile(): void
    {
        $user = $this->makeUser('parent', 'Timezone Invalid Profile Parent');

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'timezone' => 'Africa/Atlantis',
            ])
            ->assertSessionHasErrors('timezone');

        $this->assertNull($user->fresh()->timezone);
    }

    public function test_the_tutor_schedule_table_uses_the_viewers_clock(): void
    {
        $tutorUser = $this->makeUser('tutor', 'Timezone Tutor Table', ['timezone' => 'America/Toronto']);
        $tutor = Tutor::create(['user_id' => $tutorUser->id, 'is_active' => true]);
        $class = $this->makeClass($tutor, 'Timezone Tutor Table Class');

        $this->makeSchedule($tutor, $class, 'Tutor table lesson', '2026-01-14 13:00:00');

        $this->actingAs($tutorUser)
            ->get(route('tutor.schedules.index', ['view' => 'all']))
            ->assertOk()
            ->assertSee('Tutor table lesson')
            ->assertSee('07:00 AM')
            ->assertSee('08:00 AM')
            ->assertSee('America/Toronto');
    }

    public function test_the_model_converts_and_the_labels_use_the_viewers_clock(): void
    {
        $learner = $this->makeLearner('Timezone Model Learner', 'America/Toronto');
        $class = $this->classWithLearner($learner, 'Timezone Model');

        $schedule = $this->makeSchedule($class->tutor, $class, 'Model lesson', '2026-01-14 13:00:00');
        $schedule->update(['recurrence_rule' => 'weekly', 'recurrence_group' => 'tz-group-' . uniqid()]);

        $this->actingAs($learner->user);

        $this->assertSame('07:00', $schedule->startInViewerTimeZone()->format('H:i'));
        $this->assertSame('08:00', $schedule->endInViewerTimeZone()->format('H:i'));
        $this->assertSame('America/Toronto', $schedule->startInViewerTimeZone()->timezoneName);
        $this->assertSame('Every Wednesday, 7:00 am', $schedule->repeatLabel());
    }

    public function test_the_week_list_follows_the_viewers_own_week_boundary(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-14 12:00:00', 'Africa/Lagos'));

        try {
            $tutor = $this->makeTutor('Timezone Week Tutor');
            $schoolLearner = $this->makeLearner('Timezone Week Lagos Learner');
            $torontoLearner = $this->makeLearner('Timezone Week Toronto Learner', 'America/Toronto');
            $class = $this->makeClass($tutor, 'Timezone Week Class');
            $class->learners()->attach([$schoolLearner->id, $torontoLearner->id]);

            // Monday 00:30 in Lagos is still Sunday 19:30 in Toronto.
            $this->makeSchedule($tutor, $class, 'Late Sunday lesson', '2026-01-12 00:30:00');
            $this->makeSchedule($tutor, $class, 'Wednesday lesson', '2026-01-14 18:00:00');

            $this->actingAs($schoolLearner->user)
                ->get(route('learner.classes'))
                ->assertOk()
                ->assertSee('Late Sunday lesson')
                ->assertSee('Wednesday lesson');

            // In Toronto the first lesson belongs to the previous week.
            $this->actingAs($torontoLearner->user)
                ->get(route('learner.classes'))
                ->assertOk()
                ->assertDontSee('Late Sunday lesson')
                ->assertSee('Wednesday lesson');
        } finally {
            Carbon::setTestNow();
        }
    }
}
