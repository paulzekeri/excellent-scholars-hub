<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\Learner;
use App\Models\Role;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * "The dropdown to enroll a learner to a class — can the names be
 * alphabetically sorted?" The class page lists every active learner in the
 * "Enroll a Learner" select, sorted by display name (case-insensitive).
 */
class EnrolLearnerOrderTest extends TestCase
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

    private function makeLearner(string $name): Learner
    {
        return Learner::create([
            'user_id' => $this->makeUser('learner', $name)->id,
            'grade_level' => 'SS2',
        ]);
    }

    public function test_the_enrol_learner_dropdown_is_sorted_by_name(): void
    {
        $admin = $this->makeUser('admin', 'Enrol Order Admin');

        $tutor = Tutor::create([
            'user_id' => $this->makeUser('tutor', 'Enrol Order Tutor')->id,
            'is_active' => true,
        ]);

        $class = Classes::create([
            'name' => 'Enrol Order Class',
            'code' => 'ORD-' . strtoupper(uniqid()),
            'tutor_id' => $tutor->id,
            'is_active' => true,
        ]);

        // Created deliberately out of order; "mike" is lower-case on purpose so
        // the comparison is proven to be case-insensitive.
        $this->makeLearner('Zara Zebra');
        $this->makeLearner('mike mike');
        $this->makeLearner('Aaron Apple');

        $this->actingAs($admin)
            ->get(route('admin.classes.show', $class))
            ->assertOk()
            ->assertSee('name="learner_id"', false)
            ->assertSeeInOrder(['Aaron Apple', 'mike mike', 'Zara Zebra']);
    }

    public function test_an_enrolled_learner_is_not_offered_again_and_the_rest_stay_sorted(): void
    {
        $admin = $this->makeUser('admin', 'Enrol Skip Admin');

        $tutor = Tutor::create([
            'user_id' => $this->makeUser('tutor', 'Enrol Skip Tutor')->id,
            'is_active' => true,
        ]);

        $class = Classes::create([
            'name' => 'Enrol Skip Class',
            'code' => 'SKP-' . strtoupper(uniqid()),
            'tutor_id' => $tutor->id,
            'is_active' => true,
        ]);

        $enrolled = $this->makeLearner('Bella Enrolled');
        $this->makeLearner('Yusuf Young');
        $this->makeLearner('Ada Adams');

        $class->learners()->attach($enrolled->id);

        $response = $this->actingAs($admin)
            ->get(route('admin.classes.show', $class))
            ->assertOk();

        $response->assertSeeInOrder(['Ada Adams', 'Yusuf Young']);

        // Bella appears in the enrolled table but not as an option in the select.
        $this->assertStringNotContainsString(
            '>Bella Enrolled (',
            $response->getContent()
        );
    }
}
