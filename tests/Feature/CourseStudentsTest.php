<?php

namespace Tests\Feature;

use App\Livewire\Admin\Enrolments;
use App\Livewire\Lecturer\Students;
use App\Mail\CourseMessage;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use App\Support\WhatsApp;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class CourseStudentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function user(string $role, string $name, ?string $phone = null): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole($role);
        $user->profile()->create(['mobile_number' => $phone, 'country' => 'Sudan', 'preferred_language' => 'en']);

        return $user;
    }

    private function course(User $lecturer, string $slug, array $students = []): Course
    {
        $course = Course::create(['title' => ucfirst($slug), 'slug' => $slug, 'created_by' => $lecturer->id, 'status' => Course::STATUS_PUBLISHED]);

        foreach ($students as $student) {
            Enrolment::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => Enrolment::STATUS_ACTIVE, 'source' => 'admin', 'enrolled_at' => now()]);
        }

        return $course;
    }

    public function test_the_lecturer_sees_their_students_with_contact_details(): void
    {
        $lecturer = $this->user('lecturer', 'Lecturer');
        $sara = $this->user('student', 'Sara Student', '0912345678');
        $course = $this->course($lecturer, 'anatomy', [$sara]);
        $this->course($lecturer, 'other', [$this->user('student', 'Outside Person')]);

        Livewire::actingAs($lecturer)
            ->test(Students::class, ['course' => $course])
            ->assertSee('Sara Student')
            ->assertSee($sara->email)
            ->assertSee('https://wa.me/249912345678', false)
            ->assertDontSee('Outside Person');
    }

    public function test_assessment_results_and_the_average_appear_in_the_list(): void
    {
        $lecturer = $this->user('lecturer', 'Lecturer');
        $sara = $this->user('student', 'Sara Student');
        $course = $this->course($lecturer, 'anatomy', [$sara]);

        $quiz = \App\Models\Quiz::create(['course_id' => $course->id, 'title' => 'Midterm', 'is_published' => true, 'pass_mark_percent' => 50, 'created_by' => $lecturer->id]);
        foreach ([40, 80] as $i => $score) {
            \App\Models\QuizAttempt::create(['quiz_id' => $quiz->id, 'user_id' => $sara->id, 'attempt_number' => $i + 1, 'status' => 'graded', 'started_at' => now(), 'score_percent' => $score, 'passed' => $score >= 50]);
        }
        $essay = \App\Models\Assignment::create(['course_id' => $course->id, 'title' => 'Essay One', 'is_published' => true, 'max_points' => 20, 'created_by' => $lecturer->id]);
        \App\Models\AssignmentSubmission::create(['assignment_id' => $essay->id, 'user_id' => $sara->id, 'file_path' => 'x', 'file_name' => 'x', 'submitted_at' => now(), 'status' => 'graded', 'score' => 12]);

        // Best quiz attempt (80%) and 12/20 (60%) average to 70%.
        Livewire::actingAs($lecturer)
            ->test(Students::class, ['course' => $course])
            ->assertSee('Midterm')
            ->assertSee('80%')
            ->assertSee('12 / 20')
            ->assertSee('Average: 70%');
    }

    public function test_another_lecturer_cannot_see_the_list(): void
    {
        $course = $this->course($this->user('lecturer', 'Owner'), 'anatomy');

        Livewire::actingAs($this->user('lecturer', 'Stranger'))
            ->test(Students::class, ['course' => $course])
            ->assertForbidden();
    }

    public function test_bulk_email_sends_a_separate_message_to_each_student_with_reply_to_the_lecturer(): void
    {
        Mail::fake();
        $lecturer = $this->user('lecturer', 'Lecturer');
        $students = [$this->user('student', 'A'), $this->user('student', 'B')];
        $course = $this->course($lecturer, 'anatomy', $students);

        Livewire::actingAs($lecturer)
            ->test(Students::class, ['course' => $course])
            ->call('compose')
            ->set('subject', 'Exam')
            ->set('message', 'Sunday at 5')
            ->call('send')
            ->assertHasNoErrors();

        Mail::assertSent(CourseMessage::class, 2);
        Mail::assertSent(CourseMessage::class, fn (CourseMessage $mail) => count($mail->to) === 1 && $mail->hasReplyTo($lecturer->email));
    }

    public function test_a_single_message_cannot_reach_someone_outside_the_course(): void
    {
        Mail::fake();
        $lecturer = $this->user('lecturer', 'Lecturer');
        $course = $this->course($lecturer, 'anatomy', [$this->user('student', 'A')]);
        $outsider = $this->user('student', 'Outsider');

        Livewire::actingAs($lecturer)
            ->test(Students::class, ['course' => $course])
            ->call('compose', $outsider->id)
            ->set('subject', 'Hi')
            ->set('message', 'Hi')
            ->call('send')
            ->assertHasErrors('message');

        Mail::assertNothingSent();
    }

    public function test_the_list_can_be_downloaded_and_admin_enrolments_can_be_filtered(): void
    {
        $lecturer = $this->user('lecturer', 'Lecturer');
        $anatomy = $this->course($lecturer, 'anatomy', [$this->user('student', 'Anatomy Student')]);
        $this->course($lecturer, 'physics', [$this->user('student', 'Physics Student')]);

        Livewire::actingAs($lecturer)
            ->test(Students::class, ['course' => $anatomy])
            ->call('export')
            ->assertFileDownloaded('students-anatomy.xlsx');

        Livewire::actingAs($this->user('super_administrator', 'Admin'))
            ->test(Enrolments::class)
            ->set('courseFilter', (string) $anatomy->id)
            ->assertSee('Anatomy Student')
            ->assertDontSee('Physics Student');
    }

    public function test_whatsapp_numbers_are_normalised(): void
    {
        $this->assertSame('https://wa.me/249912345678', WhatsApp::link('0912 345 678', 'Sudan'));
        $this->assertSame('https://wa.me/966501234567', WhatsApp::link('0501234567', 'السعودية'));
        $this->assertSame('https://wa.me/249912345678', WhatsApp::link('+249 912 345 678'));
        $this->assertSame('https://wa.me/966501234567', WhatsApp::link('00966501234567', 'Sudan'));
        $this->assertNull(WhatsApp::link('-'));
    }
}