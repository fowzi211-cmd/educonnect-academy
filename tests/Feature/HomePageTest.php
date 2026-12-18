<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    private function course(string $slug, ?User $teacher = null): Course
    {
        $teacher ??= User::factory()->create();
        $course = Course::create([
            'title' => "Course {$slug}", 'slug' => $slug, 'created_by' => $teacher->id, 'status' => Course::STATUS_PUBLISHED,
            'monthly_price' => 0, 'currency' => 'USD', 'published_at' => now(),
        ]);
        $course->lecturers()->attach($teacher->id, ['is_primary' => true]);

        return $course;
    }

    public function test_small_numbers_are_not_advertised(): void
    {
        $this->course('one');
        $this->course('two');

        $this->get('/')->assertOk()->assertDontSee('Published Courses')->assertDontSee('Active Students');
    }

    public function test_the_strip_appears_once_two_real_counts_reach_the_threshold_and_counts_only_what_is_visible(): void
    {
        $teachers = User::factory()->count(10)->create();
        $courses = collect(range(1, 10))->map(fn ($i) => $this->course("c{$i}", $teachers[$i - 1]));

        // Fifteen real enrolments in published courses, plus accounts that registered and never enrolled.
        User::factory()->count(30)->create()->each(fn ($u) => null);
        User::factory()->count(12)->create()->each(fn ($student) => Enrolment::create(['user_id' => $student->id, 'course_id' => $courses[0]->id, 'status' => 'active', 'enrolled_at' => now()]));

        // A draft course and its teacher do not count.
        $draft = $this->course('draft');
        $draft->update(['status' => Course::STATUS_DRAFT]);

        $page = $this->get('/')->assertOk()->assertSee('Published Courses')->assertSee('Expert Lecturers')->assertSee('Active Students');
        $page->assertSee('10+', false)->assertSee('12+', false);
    }

    public function test_training_centers_show_as_cards_with_description_and_course_count(): void
    {
        $this->seed(RoleSeeder::class);
        CenterContext::flush();
        Notification::fake();

        $center = app(CenterService::class)->createCenter('Karar', 'Admin', 'admin@example.com');
        $center->update(['description' => 'Medical training in Khartoum.', 'brand_color' => '#0f766e']);

        $this->get('/')->assertOk()->assertSee('Karar')->assertSee('Medical training in Khartoum.')->assertSee('Courses coming soon')->assertSee('#0f766e', false);

        $teacher = User::factory()->create();
        Course::create(['center_id' => $center->id, 'title' => 'K1', 'slug' => 'k1', 'created_by' => $teacher->id, 'status' => Course::STATUS_PUBLISHED, 'monthly_price' => 0, 'currency' => 'USD', 'published_at' => now()]);

        $this->get('/')->assertSee('1 course')->assertDontSee('Courses coming soon');
    }
}
