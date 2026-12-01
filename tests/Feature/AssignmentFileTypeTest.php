<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Classes;
use App\Models\Learner;
use App\Models\Role;
use App\Models\Submission;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Homework is handed out and handed in as PDFs, so both sides of the assignment
 * flow accept them: the tutor can attach a PDF worksheet next to the pictures,
 * and a learner can submit a PDF (Word, PowerPoint, text, a photo or a ZIP work
 * too). Executables and scripts are still refused.
 */
class AssignmentFileTypeTest extends TestCase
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

    private function makeClass(Tutor $tutor, string $name = 'Assignment Class'): Classes
    {
        return Classes::create([
            'name' => $name,
            'code' => 'AS-' . strtoupper(uniqid()),
            'tutor_id' => $tutor->id,
            'is_active' => true,
        ]);
    }

    private function makeLearner(string $name): Learner
    {
        return Learner::create(['user_id' => $this->makeUser('learner', $name)->id]);
    }

    private function makeAssignment(Classes $class, Tutor $tutor, string $title = 'Read the worksheet'): Assignment
    {
        return Assignment::create([
            'class_id' => $class->id,
            'tutor_id' => $tutor->id,
            'title' => $title,
            'description' => 'Work through the sheet.',
            'due_date' => now()->addWeek(),
            'total_points' => 20,
            'status' => 'active',
        ]);
    }

    /** A real 1x1 PNG, so no GD extension is needed for the image rule. */
    private function fakePng(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'esh-img');
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    private function fakePdf(string $name = 'worksheet.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 200, 'application/pdf');
    }

    /** @return array<string, mixed> */
    private function assignmentPayload(Classes $class, array $files = []): array
    {
        return [
            'class_id' => $class->id,
            'title' => 'Read the worksheet',
            'description' => 'Work through the sheet.',
            'due_date' => now()->addWeek()->toDateString(),
            'total_points' => 20,
            'images' => $files,
        ];
    }

    public function test_a_tutor_can_attach_a_pdf_to_an_assignment(): void
    {
        Storage::fake('public');

        $tutor = $this->makeTutor('Worksheet Tutor');
        $class = $this->makeClass($tutor);

        $this->actingAs($tutor->user)
            ->post(route('tutor.assignments.store'), $this->assignmentPayload($class, [$this->fakePdf()]))
            ->assertRedirect(route('tutor.assignments.index'))
            ->assertSessionHasNoErrors();

        $assignment = Assignment::where('title', 'Read the worksheet')->firstOrFail();
        $paths = $assignment->imagePaths();

        $this->assertCount(1, $paths);
        Storage::disk('public')->assertExists($paths[0]);
        $this->assertTrue(Assignment::isPdf($paths[0]));
        $this->assertStringEndsWith('.pdf', $paths[0]);
    }

    public function test_a_tutor_can_attach_a_picture_and_a_pdf_together(): void
    {
        Storage::fake('public');

        $tutor = $this->makeTutor('Mixed Tutor');
        $class = $this->makeClass($tutor);

        $this->actingAs($tutor->user)
            ->post(route('tutor.assignments.store'), $this->assignmentPayload($class, [
                $this->fakePng('diagram.png'),
                $this->fakePdf('sheet.pdf'),
            ]))
            ->assertRedirect(route('tutor.assignments.index'))
            ->assertSessionHasNoErrors();

        $paths = Assignment::where('title', 'Read the worksheet')->firstOrFail()->imagePaths();

        $this->assertCount(2, $paths);
        $this->assertSame(1, collect($paths)->filter(function (string $path) {
            return Assignment::isPdf($path);
        })->count());
    }

    public function test_a_tutor_cannot_attach_an_executable(): void
    {
        Storage::fake('public');

        $tutor = $this->makeTutor('Executable Tutor');
        $class = $this->makeClass($tutor);

        $this->actingAs($tutor->user)
            ->from(route('tutor.assignments.create'))
            ->post(route('tutor.assignments.store'), $this->assignmentPayload($class, [
                UploadedFile::fake()->create('installer.exe', 10, 'application/x-msdownload'),
            ]))
            ->assertSessionHasErrors('images.0');

        $this->assertSame(0, Assignment::count());
    }

    public function test_a_pdf_attachment_is_shown_as_a_pdf_not_a_broken_picture(): void
    {
        Storage::fake('public');

        $tutor = $this->makeTutor('Chip Tutor');
        $class = $this->makeClass($tutor);
        $learner = $this->makeLearner('Chip Learner');
        $class->learners()->attach($learner->id);

        $this->actingAs($tutor->user)
            ->post(route('tutor.assignments.store'), $this->assignmentPayload($class, [$this->fakePdf()]))
            ->assertSessionHasNoErrors();

        $this->actingAs($learner->user)
            ->get(route('learner.assignments'))
            ->assertOk()
            ->assertSee('Read the worksheet')
            ->assertSee('title="Open the PDF"', false);
    }

    public function test_a_learner_can_submit_a_pdf(): void
    {
        Storage::fake('public');

        $tutor = $this->makeTutor('Submit Tutor');
        $class = $this->makeClass($tutor);
        $learner = $this->makeLearner('Submit Learner');
        $class->learners()->attach($learner->id);
        $assignment = $this->makeAssignment($class, $tutor);

        $this->actingAs($learner->user)
            ->post(route('learner.assignments.submit.store', $assignment), [
                'file' => $this->fakePdf('homework.pdf'),
                'notes' => 'All questions answered.',
            ])
            ->assertRedirect(route('learner.assignments'))
            ->assertSessionHasNoErrors();

        $submission = Submission::where('assignment_id', $assignment->id)->firstOrFail();

        Storage::disk('public')->assertExists($submission->file_path);
        $this->assertStringEndsWith('.pdf', $submission->file_path);
        $this->assertSame('submitted', $submission->status);
    }

    public function test_a_learner_cannot_submit_an_executable(): void
    {
        Storage::fake('public');

        $tutor = $this->makeTutor('Block Submit Tutor');
        $class = $this->makeClass($tutor);
        $learner = $this->makeLearner('Block Submit Learner');
        $class->learners()->attach($learner->id);
        $assignment = $this->makeAssignment($class, $tutor);

        $this->actingAs($learner->user)
            ->from(route('learner.assignments.submit', $assignment))
            ->post(route('learner.assignments.submit.store', $assignment), [
                'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Submission::where('assignment_id', $assignment->id)->count());
    }

    public function test_the_submit_form_points_learners_at_the_allowed_formats(): void
    {
        $tutor = $this->makeTutor('Format Tutor');
        $class = $this->makeClass($tutor);
        $learner = $this->makeLearner('Format Learner');
        $class->learners()->attach($learner->id);
        $assignment = $this->makeAssignment($class, $tutor);

        $this->actingAs($learner->user)
            ->get(route('learner.assignments.submit', $assignment))
            ->assertOk()
            ->assertSee('.pdf', false)
            ->assertSee('up to 100 MB');
    }
}
