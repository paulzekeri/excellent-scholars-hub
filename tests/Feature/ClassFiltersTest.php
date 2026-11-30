<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\Role;
use App\Models\Subject;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Admin → Classes can be filtered by class name, subject and tutor.
 *
 * The tutor filter must find a class whether the tutor leads it or only takes
 * one of its subjects, and the subject filter must also match classes saved
 * before subjects became a separate catalogue (the legacy `subject` column).
 */
class ClassFiltersTest extends TestCase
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
        return Tutor::create([
            'user_id' => $this->makeUser('tutor', $name)->id,
            'is_active' => true,
        ]);
    }

    private function makeClass(Tutor $lead, string $name, array $extra = []): Classes
    {
        return Classes::create(array_merge([
            'name' => $name,
            'code' => 'CLS-' . strtoupper(uniqid()),
            'tutor_id' => $lead->id,
            'is_active' => true,
        ], $extra));
    }

    public function test_the_classes_page_shows_the_filter_controls(): void
    {
        $admin = $this->makeUser('admin', 'Filter Admin');

        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('Class name')
            ->assertSee('All subjects')
            ->assertSee('All tutors')
            ->assertSee('Filter');
    }

    public function test_classes_can_be_filtered_by_name(): void
    {
        $admin = $this->makeUser('admin', 'Name Filter Admin');
        $john = $this->makeTutor('John Filter Tutor');

        $this->makeClass($john, 'JSS1 Mathematics Clinic');
        $this->makeClass($john, 'SS2 Physics Intensive');

        $this->actingAs($admin)
            ->get(route('admin.classes.index', ['name' => 'Mathematics']))
            ->assertOk()
            ->assertSee('JSS1 Mathematics Clinic')
            ->assertDontSee('SS2 Physics Intensive');
    }

    public function test_classes_can_be_filtered_by_subject(): void
    {
        $admin = $this->makeUser('admin', 'Subject Filter Admin');
        $john = $this->makeTutor('John Subject Tutor');

        $physics = Subject::create(['name' => 'Filter Physics ' . uniqid()]);
        $chemistry = Subject::create(['name' => 'Filter Chemistry ' . uniqid()]);

        $physicsClass = $this->makeClass($john, 'Physics Only Class');
        $physicsClass->syncSubjectAssignments([['subject_id' => $physics->id, 'tutor_id' => $john->id]]);

        $chemistryClass = $this->makeClass($john, 'Chemistry Only Class');
        $chemistryClass->syncSubjectAssignments([['subject_id' => $chemistry->id, 'tutor_id' => $john->id]]);

        $this->actingAs($admin)
            ->get(route('admin.classes.index', ['subject_id' => $physics->id]))
            ->assertOk()
            ->assertSee('Physics Only Class')
            ->assertDontSee('Chemistry Only Class');
    }

    public function test_a_legacy_subject_column_is_still_found_by_the_subject_filter(): void
    {
        $admin = $this->makeUser('admin', 'Legacy Filter Admin');
        $john = $this->makeTutor('John Legacy Tutor');

        $subject = Subject::create(['name' => 'Legacy Biology ' . uniqid()]);

        // A class saved before subjects were a separate list only has the text
        // in the old `subject` column.
        $this->makeClass($john, 'Old Biology Class', ['subject' => $subject->name]);
        $this->makeClass($john, 'Other Class');

        $this->actingAs($admin)
            ->get(route('admin.classes.index', ['subject_id' => $subject->id]))
            ->assertOk()
            ->assertSee('Old Biology Class')
            ->assertDontSee('Other Class');
    }

    public function test_classes_can_be_filtered_by_the_lead_tutor_or_a_subject_teacher(): void
    {
        $admin = $this->makeUser('admin', 'Tutor Filter Admin');
        $john = $this->makeTutor('John Lead Tutor');
        $ada = $this->makeTutor('Ada Subject Tutor');

        $this->makeClass($john, 'John Led Class');
        $this->makeClass($ada, 'Ada Led Class');

        // John leads this class but Ada teaches its Physics lessons.
        $shared = $this->makeClass($john, 'Shared Physics Class');
        $shared->syncSubjectAssignments([['subject' => 'Shared Physics ' . uniqid(), 'tutor_id' => $ada->id]]);

        $this->actingAs($admin)
            ->get(route('admin.classes.index', ['tutor_id' => $ada->id]))
            ->assertOk()
            ->assertSee('Ada Led Class')
            ->assertSee('Shared Physics Class')
            ->assertDontSee('John Led Class');
    }

    public function test_the_filters_combine(): void
    {
        $admin = $this->makeUser('admin', 'Combined Filter Admin');
        $john = $this->makeTutor('John Combined Tutor');

        $maths = Subject::create(['name' => 'Combined Maths ' . uniqid()]);

        $match = $this->makeClass($john, 'JSS2 Combined Maths Clinic');
        $match->syncSubjectAssignments([['subject_id' => $maths->id, 'tutor_id' => $john->id]]);

        // Same name and tutor, but a different subject.
        $wrongSubject = $this->makeClass($john, 'JSS2 Combined Science Clinic');
        $wrongSubject->syncSubjectAssignments([['subject' => 'Combined English ' . uniqid(), 'tutor_id' => $john->id]]);

        // Same subject and tutor, but a different name.
        $wrongName = $this->makeClass($john, 'JSS2 Combined Maths Advanced');
        $wrongName->syncSubjectAssignments([['subject_id' => $maths->id, 'tutor_id' => $john->id]]);

        $this->actingAs($admin)
            ->get(route('admin.classes.index', [
                'name' => 'Clinic',
                'subject_id' => $maths->id,
                'tutor_id' => $john->id,
            ]))
            ->assertOk()
            ->assertSee('JSS2 Combined Maths Clinic')
            ->assertDontSee('JSS2 Combined Science Clinic')
            ->assertDontSee('JSS2 Combined Maths Advanced');
    }
}
