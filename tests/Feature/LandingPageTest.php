<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\Role;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Guards the public landing page. The page is a standalone Blade view (Tailwind
 * CDN, no app layout), so a misplaced closing tag silently nests every section
 * inside the header and squeezes the whole page into the navigation bar.
 */
class LandingPageTest extends TestCase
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

    private function makeTutor(): Tutor
    {
        return Tutor::create([
            'user_id' => $this->makeUser('tutor', 'Landing Tutor')->id,
            'is_active' => true,
        ]);
    }

    public function test_guests_see_the_landing_page_with_a_closed_header(): void
    {
        $html = $this->get('/')
            ->assertOk()
            ->assertSee('Learning that fits your child')
            ->assertSee('Some of our classes')
            ->assertSee('From registration to results in four steps')
            ->assertSee('Ready to join the next term?')
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->getContent();

        // Header and page content must be siblings, never nested.
        $headerEnd = strpos($html, '</header>');
        $firstSection = strpos($html, '<section');

        $this->assertNotFalse($headerEnd, 'The landing page header is never closed.');
        $this->assertNotFalse($firstSection, 'The landing page has no sections.');
        $this->assertLessThan($firstSection, $headerEnd, 'Page sections must render after </header>.');

        $this->assertSame(1, substr_count($html, '<header'), 'The landing page must contain exactly one header.');
        $this->assertSame(1, substr_count($html, '</header>'), 'The landing page must close its header exactly once.');
        $this->assertSame(1, substr_count($html, '</html>'), 'The landing page must not contain duplicate closing markup.');
    }

    public function test_header_collapses_into_a_menu_on_small_screens(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $start = strpos($html, '<header');
        $end = strpos($html, '</header>');
        $header = substr($html, $start, $end - $start);

        // Phones get a compact menu button instead of the full section-link row.
        $this->assertStringContainsString('id="esh-mobile-menu"', $header, 'Small screens need a collapsible section menu.');
        $this->assertStringContainsString('aria-label="Open section menu"', $header);
        $this->assertStringContainsString('hidden lg:flex ml-auto', $header, 'The section links must only show on desktop.');

        // The brand must be allowed to shrink; a nowrap/shrink-0 brand pushes the
        // Register button off the viewport on 320-390px phones.
        $this->assertStringNotContainsString('whitespace-nowrap', $header, 'The header brand must not be forced onto one line.');
        $this->assertStringContainsString('flex min-w-0 items-center gap-2', $header, 'The brand needs min-w-0 so it can shrink.');
    }

    public function test_only_active_classes_are_advertised(): void
    {
        $tutor = $this->makeTutor();

        Classes::create([
            'name' => 'JSS1 English Mastery',
            'code' => 'ENG-' . uniqid(),
            'tutor_id' => $tutor->id,
            'is_active' => true,
            'show_on_landing' => true,
        ]);

        Classes::create([
            'name' => 'Retired Draft Class',
            'code' => 'DRAFT-' . uniqid(),
            'tutor_id' => $tutor->id,
            'is_active' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('JSS1 English Mastery')
            ->assertDontSee('Retired Draft Class')
            ->assertSee('Register for this class');
    }

    public function test_the_landing_switch_hides_a_class_without_closing_it(): void
    {
        $tutor = $this->makeTutor();

        Classes::create([
            'name' => 'Advertised Class',
            'code' => 'ADV-' . uniqid(),
            'tutor_id' => $tutor->id,
            'is_active' => true,
            'show_on_landing' => true,
        ]);

        Classes::create([
            'name' => 'Internal Remedial Group',
            'code' => 'REM-' . uniqid(),
            'tutor_id' => $tutor->id,
            'is_active' => true,
            'show_on_landing' => false,
        ]);

        // No switch value at all: the database default must keep it hidden.
        Classes::create([
            'name' => 'Unpublished Draft Class',
            'code' => 'DRF-' . uniqid(),
            'tutor_id' => $tutor->id,
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Advertised Class')
            ->assertDontSee('Internal Remedial Group')
            ->assertDontSee('Unpublished Draft Class')
            // The public cards no longer name the tutor or the class size.
            ->assertDontSee('Landing Tutor')
            ->assertDontSee('enrolled');
    }

    public function test_an_administrator_can_switch_a_class_on_and_off_the_landing_page(): void
    {
        $admin = $this->makeUser('admin', 'Classes Admin');
        $tutor = $this->makeTutor();

        $class = Classes::create([
            'name' => 'Marketing Class',
            'code' => 'MKT-' . uniqid(),
            'tutor_id' => $tutor->id,
            'is_active' => true,
            'show_on_landing' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('Landing Page')
            ->assertSee(route('admin.classes.landing.toggle', $class), false);

        // Switch off: the class keeps running but leaves the public page.
        $this->actingAs($admin)
            ->post(route('admin.classes.landing.toggle', $class))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($class->fresh()->show_on_landing);

        auth()->logout();
        // Drop the flash message from the switch action so the page only shows
        // what a real visitor would see.
        $this->flushSession();

        $this->get('/')->assertOk()->assertDontSee('Marketing Class');

        // Switch back on.
        $this->actingAs($admin)
            ->post(route('admin.classes.landing.toggle', $class))
            ->assertRedirect();

        $this->assertTrue($class->fresh()->show_on_landing);

        auth()->logout();
        $this->flushSession();

        $this->get('/')->assertOk()->assertSee('Marketing Class');
    }
}
