<?php

namespace Tests\Feature;

use App\Models\Learner;
use App\Models\ParentModel;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * "I can filter by any column header" on Admin → Users: name, username, email,
 * phone, role, parent/guardian and status each have their own box under the
 * heading, and the filters combine.
 */
class AdminUserFiltersTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $roleSlug, string $name, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $name,
            'email' => 'user.' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role_id' => Role::where('slug', $roleSlug)->firstOrFail()->id,
            'is_active' => true,
        ], $attributes));
    }

    private function makeParent(string $name, array $attributes = []): ParentModel
    {
        return ParentModel::create([
            'user_id' => $this->makeUser('parent', $name, $attributes)->id,
            'is_active' => true,
        ]);
    }

    private function makeLearner(string $name, ?ParentModel $parent = null): Learner
    {
        return Learner::create([
            'user_id' => $this->makeUser('learner', $name)->id,
            'parent_id' => $parent ? $parent->id : null,
            'grade_level' => 'SS2',
        ]);
    }

    public function test_every_column_heading_has_a_filter_box_in_the_same_form(): void
    {
        $admin = $this->makeUser('admin', 'Header Filter Admin');

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('id="user-filters"', false)
            ->assertSee('form="user-filters"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="role"', false)
            ->assertSee('name="guardian"', false)
            ->assertSee('name="status"', false);
    }

    public function test_the_name_username_email_and_phone_columns_filter_the_list(): void
    {
        $admin = $this->makeUser('admin', 'Column Filter Admin');
        $token = strtolower(substr(uniqid(), -5));

        $target = $this->makeUser('learner', 'Target ' . $token, [
            'username' => 'username_' . $token,
            'email' => 'target.' . $token . '@example.com',
            'phone' => '+23480' . $token,
        ]);
        $other = $this->makeUser('learner', 'Other Person ' . strrev($token));

        $cases = [
            'name' => 'Target ' . $token,
            'username' => 'username_' . $token,
            'email' => 'target.' . $token,
            'phone' => '+23480' . $token,
        ];

        foreach ($cases as $column => $value) {
            $this->actingAs($admin)
                ->get(route('admin.users.index', [$column => $value]))
                ->assertOk()
                ->assertSee($target->name)
                ->assertDontSee($other->name);
        }
    }

    public function test_the_table_is_sorted_by_name_and_a_heading_toggles_the_order(): void
    {
        $admin = $this->makeUser('admin', 'Sort Order Admin');

        $this->makeUser('learner', 'Zulu Sort Learner');
        $this->makeUser('learner', 'alpha Sort Learner');

        // Default: alphabetical by name (case-insensitive), newest-first gone.
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'Sort Learner']))
            ->assertOk()
            ->assertSeeInOrder(['alpha Sort Learner', 'Zulu Sort Learner']);

        // Clicking Name again flips it to Z–A.
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'Sort Learner', 'sort' => 'name', 'direction' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['Zulu Sort Learner', 'alpha Sort Learner']);

        // Any unsupported sort column is ignored rather than reaching SQL.
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['sort' => 'password', 'direction' => 'desc']))
            ->assertOk();

        // Role sorting runs through the roles table, not a users column.
        $this->makeUser('learner', 'RoleSort Student');
        $this->makeUser('tutor', 'RoleSort Teacher');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'RoleSort', 'sort' => 'role']))
            ->assertOk()
            ->assertSeeInOrder(['RoleSort Student', 'RoleSort Teacher']);
    }

    public function test_the_parent_guardian_column_matches_a_guardian_name_or_email(): void
    {
        $admin = $this->makeUser('admin', 'Guardian Filter Admin');
        $token = strtolower(substr(uniqid(), -5));

        $parent = $this->makeParent('Guardian ' . $token, ['email' => 'guardian.' . $token . '@example.com']);
        $child = $this->makeLearner('Child Of Guardian ' . $token, $parent);

        $otherParent = $this->makeParent('Someone Else ' . strrev($token), ['email' => 'else.' . $token . '.other@example.com']);
        $otherChild = $this->makeLearner('Other Child ' . strrev($token), $otherParent);

        // A guardian's name finds both the guardian account and their child.
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['guardian' => 'Guardian ' . $token]))
            ->assertOk()
            ->assertSee($parent->user->name)
            ->assertSee($child->user->name)
            ->assertDontSee($otherParent->user->name)
            ->assertDontSee($otherChild->user->name);

        // A guardian's email works the same way.
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['guardian' => 'guardian.' . $token . '@example.com']))
            ->assertOk()
            ->assertSee($child->user->name)
            ->assertDontSee($otherChild->user->name);
    }

    public function test_role_and_status_filters_combine_with_a_column_filter(): void
    {
        $admin = $this->makeUser('admin', 'Combo Filter Admin');
        $token = strtolower(substr(uniqid(), -5));

        $activeTutor = $this->makeUser('tutor', 'Active Tutor ' . $token, ['is_active' => true]);
        $inactiveTutor = $this->makeUser('tutor', 'Inactive Tutor ' . $token, ['is_active' => false]);
        $activeLearner = $this->makeUser('learner', 'Active Learner ' . $token, ['is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'tutor', 'name' => $token]))
            ->assertOk()
            ->assertSee($activeTutor->name)
            ->assertSee($inactiveTutor->name)
            ->assertDontSee($activeLearner->name);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['status' => 'inactive', 'name' => $token]))
            ->assertOk()
            ->assertSee($inactiveTutor->name)
            ->assertDontSee($activeTutor->name);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'tutor', 'status' => 'active', 'name' => $token]))
            ->assertOk()
            ->assertSee($activeTutor->name)
            ->assertDontSee($inactiveTutor->name)
            ->assertDontSee($activeLearner->name);
    }
}
