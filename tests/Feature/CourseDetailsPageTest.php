<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\RecordedVideo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseDetailsPageTest extends TestCase
{
    use RefreshDatabase;

    private function course(array $overrides = []): Course
    {
        $teacher = User::factory()->create();

        $course = Course::create($overrides + [
            'title' => 'Anatomy', 'slug' => 'anatomy', 'short_description' => 'Learn the body', 'full_description' => 'A long text about the body systems.',
            'created_by' => $teacher->id, 'status' => Course::STATUS_PUBLISHED, 'monthly_price' => 10, 'currency' => 'USD', 'published_at' => now(),
            'certificate_available' => true,
        ]);
        $course->lecturers()->attach($teacher->id, ['is_primary' => true]);

        return $course;
    }

    public function test_the_page_shows_the_outline_and_upcoming_classes_but_never_links_or_lesson_content(): void
    {
        $course = $this->course();
        $section = CourseSection::create(['course_id' => $course->id, 'title' => 'The heart', 'position' => 1]);
        $lesson = Lesson::create(['course_section_id' => $section->id, 'title' => 'Chambers of the heart', 'description' => 'SECRET LESSON TEXT', 'content_type' => Lesson::TYPE_VIDEO, 'position' => 1]);
        RecordedVideo::create(['lesson_id' => $lesson->id, 'video_path' => 'videos/SECRETVIDEO.mp4', 'duration_seconds' => 1800]);
        LiveClass::create([
            'course_id' => $course->id, 'host_id' => $course->created_by, 'title' => 'Live Q and A', 'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHour(),
            'provider' => 'zoom', 'meeting_link' => 'https://zoom.example/SECRETMEETING', 'status' => LiveClass::STATUS_SCHEDULED,
        ]);
        LiveClass::create([
            'course_id' => $course->id, 'host_id' => $course->created_by, 'title' => 'Cancelled class', 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHour(),
            'provider' => 'zoom', 'meeting_link' => 'https://zoom.example/x', 'status' => LiveClass::STATUS_CANCELLED,
        ]);

        $page = $this->get(route('courses.show', 'anatomy'))->assertOk()
            ->assertSee('The heart')->assertSee('Chambers of the heart')->assertSee('30 min')
            ->assertSee('Live Q and A')->assertDontSee('Cancelled class')
            ->assertSee('A certificate when you complete the course');

        $page->assertDontSee('SECRETVIDEO')->assertDontSee('SECRETMEETING')->assertDontSee('SECRET LESSON TEXT');
    }

    public function test_a_course_with_only_a_title_does_not_repeat_it_as_description_and_hides_empty_sections(): void
    {
        $course = $this->course(['title' => 'CVS', 'slug' => 'cvs', 'short_description' => 'CVS', 'full_description' => 'CVS', 'certificate_available' => false]);

        $html = $this->get(route('courses.show', 'cvs'))->assertOk()->assertDontSee('About this course')->assertDontSee('What you get')->assertDontSee('Course content')->assertDontSee('Next live classes')->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        // The word appears in the title, breadcrumb and tab title, not once more as description text.
        $this->assertStringNotContainsString('<p class="mt-2 text-lg text-gray-800">CVS</p>', $html);
    }
}
