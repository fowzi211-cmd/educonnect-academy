<?php

namespace Tests\Feature;

use App\Livewire\Center\Members;
use App\Livewire\Center\Profile;
use App\Models\Center;
use App\Models\Course;
use App\Models\User;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CenterPublicFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Center $center;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        CenterContext::flush();
        Notification::fake();

        $service = app(CenterService::class);
        $this->center = $service->createCenter('Karar', 'Admin', 'admin@example.com');
        $this->admin = User::where('email', 'admin@example.com')->first();
        $this->teacher = $service->addMember($this->center, 'Dr Teacher', 'teacher@example.com', true);
    }

    private function course(string $slug, bool $published = true): Course
    {
        $course = Course::create([
            'center_id' => $this->center->id, 'title' => "Course {$slug}", 'slug' => $slug, 'created_by' => $this->teacher->id,
            'status' => $published ? Course::STATUS_PUBLISHED : Course::STATUS_DRAFT, 'monthly_price' => 0, 'currency' => 'SDG', 'published_at' => now(),
        ]);
        $course->lecturers()->attach($this->teacher->id, ['is_primary' => true]);

        return $course;
    }

    public function test_the_center_chooses_a_color_but_only_a_plain_hex_value_is_accepted(): void
    {
        Livewire::actingAs($this->admin)->test(Profile::class)
            ->set('brandColor', 'red;}</style><script>')->call('save')->assertHasErrors('brandColor')
            ->set('brandColor', '#1d4ed8')->call('save')->assertHasNoErrors();

        $this->assertSame('#1d4ed8', $this->center->fresh()->brand_color);
        $this->get(route('centers.show', $this->center))->assertOk()->assertSee('#1d4ed8', false);

        // A bad value stored some other way still never reaches the stylesheet.
        $this->center->forceFill(['brand_color' => 'url(evil)'])->save();
        $this->assertSame('#111827', $this->center->fresh()->accent());
    }

    public function test_a_center_lecturer_has_a_public_page_inside_the_center_with_the_bio_the_center_wrote(): void
    {
        $this->course('c-one');
        $this->course('c-draft', published: false);

        Livewire::actingAs($this->admin)->test(Members::class)
            ->call('editBio', $this->teacher->id)->set('bio', 'Twenty years of teaching.')->call('saveBio')->assertHasNoErrors();

        $this->get(route('centers.show', $this->center))->assertSee('Dr Teacher')->assertSee(route('centers.lecturers.show', [$this->center, $this->teacher]), false);

        $this->get(route('centers.lecturers.show', [$this->center, $this->teacher]))
            ->assertOk()->assertSee('Twenty years of teaching.')->assertSee('Course c-one')->assertDontSee('Course c-draft');

        // The course page links to it, so there is no dead lecturer link.
        $this->get(route('centers.courses.show', [$this->center, 'c-one']))->assertSee(route('centers.lecturers.show', [$this->center, $this->teacher]), false);
    }

    public function test_the_lecturer_page_is_only_for_lecturers_of_that_center_and_open_centers(): void
    {
        $student = User::factory()->create();
        app(CenterService::class)->addMember($this->center, 'Just A Student', 'student@example.com', false);
        $studentInCenter = User::where('email', 'student@example.com')->first();
        $otherCenter = app(CenterService::class)->createCenter('Other', 'O', 'o@example.com');

        $this->get(route('centers.lecturers.show', [$this->center, $studentInCenter]))->assertNotFound();
        $this->get(route('centers.lecturers.show', [$this->center, $student]))->assertNotFound();
        $this->get(route('centers.lecturers.show', [$otherCenter, $this->teacher]))->assertNotFound();

        $this->center->update(['is_active' => false]);
        $this->get(route('centers.lecturers.show', [$this->center, $this->teacher]))->assertNotFound();
    }

    public function test_only_a_center_can_edit_the_bio_of_its_own_lecturers(): void
    {
        $other = app(CenterService::class)->createCenter('Other', 'O', 'o@example.com');
        $otherAdmin = User::where('email', 'o@example.com')->first();

        $this->expectException(\Illuminate\Database\RecordNotFoundException::class);
        Livewire::actingAs($otherAdmin)->test(Members::class)->call('editBio', $this->teacher->id);
    }

    public function test_the_qr_code_is_an_svg_for_the_centers_own_links_and_for_center_admins_only(): void
    {
        $response = $this->actingAs($this->admin)->get(route('center.qr', 'register'));
        $response->assertOk();
        $this->assertStringContainsString('image/svg+xml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $response->getContent());

        $this->actingAs($this->admin)->get(route('center.qr', ['page', 'download' => 1]))
            ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="karar-page-qr.svg"');

        $this->actingAs($this->admin)->get(route('center.qr', 'nonsense'))->assertNotFound();
        $this->actingAs($this->teacher)->get(route('center.qr', 'page'))->assertForbidden();
        auth()->logout();
        $this->get(route('center.qr', 'page'))->assertRedirect(route('login'));
    }

    public function test_the_sitemap_lists_what_visitors_can_see_and_nothing_hidden(): void
    {
        $this->course('seo-live');
        $this->course('seo-draft', published: false);
        $hidden = app(CenterService::class)->createCenter('Hidden', 'H', 'h@example.com');
        $hidden->update(['is_active' => false]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString(route('centers.show', $this->center), $xml);
        $this->assertStringContainsString(route('centers.courses.show', [$this->center, 'seo-live']), $xml);
        $this->assertStringContainsString(route('centers.lecturers.show', [$this->center, $this->teacher]), $xml);
        $this->assertStringContainsString(route('for-lecturers'), $xml);
        $this->assertStringNotContainsString('seo-draft', $xml);
        $this->assertStringNotContainsString('/c/'.$hidden->slug, $xml);

        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'), false)->assertSee('Disallow: /admin', false);
    }

    public function test_public_pages_carry_a_canonical_link_and_share_tags(): void
    {
        $this->get(route('centers.show', $this->center))
            ->assertSee('<link rel="canonical" href="'.route('centers.show', $this->center).'">', false)
            ->assertSee('property="og:title"', false);
    }
}
