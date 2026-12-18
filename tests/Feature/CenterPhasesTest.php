<?php

namespace Tests\Feature;

use App\Livewire\Admin\CenterTerms;
use App\Livewire\Center\Profile;
use App\Livewire\Checkout\Show;
use App\Livewire\Student\JoinCenter;
use App\Mail\CourseMessage;
use App\Models\Center;
use App\Models\CenterSettlement;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Refund;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\AccountOpened;
use App\Notifications\CenterAgreementReminder;
use App\Services\Centers\CenterService;
use App\Services\Centers\CenterStatement;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

/** Joining centers, the center pages, the financial agreement, reminders and exports. */
class CenterPhasesTest extends TestCase
{
    use RefreshDatabase;

    private Center $a;

    private Center $b;

    private User $adminA;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, SettingSeeder::class]);
        CenterContext::flush();

        Notification::fake();
        $service = app(CenterService::class);
        $this->a = $service->createCenter('Center A', 'Admin A', 'admin-a@example.com');
        $this->b = $service->createCenter('Center B', 'Admin B', 'admin-b@example.com');
        $this->adminA = User::where('email', 'admin-a@example.com')->first();
        $this->super = User::factory()->create();
        $this->super->assignRole('super_administrator');
    }

    private function student(): User
    {
        $user = User::factory()->create();
        $user->assignRole('student');

        return $user;
    }

    private function course(Center $center, string $slug, string $status = Course::STATUS_PUBLISHED): Course
    {
        $teacher = User::factory()->create();

        return Course::create([
            'center_id' => $center->id, 'title' => "Course {$slug}", 'slug' => $slug, 'created_by' => $teacher->id,
            'status' => $status, 'published_at' => now(), 'monthly_price' => 10, 'currency' => 'SDG',
        ]);
    }

    private function register(string $email, string $code = '')
    {
        return Volt::test('pages.auth.register')
            ->set('name', 'New Student')->set('email', $email)->set('mobile_number', '+249900000000')->set('country', 'Sudan')
            ->set('preferred_language', 'ar')->set('password', 'Password123!')->set('password_confirmation', 'Password123!')
            ->set('terms_accepted', true)->set('center_code', $code)
            ->call('register');
    }

    public function test_a_student_registering_with_a_center_code_joins_that_center(): void
    {
        $this->register('a@example.com', strtolower($this->a->join_code))->assertHasNoErrors();

        $user = User::where('email', 'a@example.com')->first();
        $this->assertSame([$this->a->id], $user->centers()->pluck('centers.id')->all());
        $this->assertSame('code', $user->centers->first()->pivot->joined_via);
    }

    public function test_registering_without_a_code_joins_the_main_center_and_a_wrong_code_is_refused(): void
    {
        $this->register('plain@example.com')->assertHasNoErrors();
        $this->assertSame([Center::MOTHER_ID], User::where('email', 'plain@example.com')->first()->centers()->pluck('centers.id')->all());

        $this->register('wrong@example.com', 'NOSUCHCODE')->assertHasErrors('center_code');
        $this->assertNull(User::where('email', 'wrong@example.com')->first());
    }

    public function test_a_suspended_centers_code_does_not_work(): void
    {
        $this->a->update(['is_active' => false]);

        $this->register('late@example.com', $this->a->join_code)->assertHasErrors('center_code');
    }

    public function test_guessing_codes_is_throttled(): void
    {
        for ($i = 0; $i < 10; $i++) {
            Livewire::actingAs($this->student())->test(JoinCenter::class)->set('code', 'WRONG'.$i)->call('join')->assertHasErrors('code');
        }

        Livewire::actingAs($this->student())->test(JoinCenter::class)->set('code', $this->a->join_code)->call('join')
            ->assertHasErrors('code');

        RateLimiter::clear('center-code:127.0.0.1');
    }

    public function test_one_account_joins_several_centers_and_sees_courses_of_all_of_them(): void
    {
        $student = $this->student();
        $courseA = $this->course($this->a, 'cx-a');
        $courseB = $this->course($this->b, 'cx-b');

        Livewire::actingAs($student)->test(JoinCenter::class)->set('code', $this->a->join_code)->call('join')->assertHasNoErrors();
        Livewire::actingAs($student)->test(JoinCenter::class)->set('code', $this->b->join_code)->call('join')->assertHasNoErrors();

        $this->assertEqualsCanonicalizing([$this->a->id, $this->b->id], $student->centers()->pluck('centers.id')->all());

        foreach ([$courseA, $courseB] as $course) {
            Enrolment::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'source' => 'admin', 'enrolled_at' => now()]);
        }

        $this->actingAs($student)->get(route('my-courses.index'))->assertOk()->assertSee('Course cx-a')->assertSee('Course cx-b');
    }

    public function test_joining_again_does_not_change_an_administrators_membership(): void
    {
        Livewire::actingAs($this->adminA)->test(JoinCenter::class)->set('code', $this->a->join_code)->call('join');

        $pivot = $this->a->members()->where('users.id', $this->adminA->id)->first()->pivot;
        $this->assertTrue((bool) $pivot->is_admin);
        $this->assertSame('admin', $pivot->joined_via);
    }

    public function test_enrolling_in_a_centers_course_makes_the_student_a_member(): void
    {
        $student = $this->student();
        Enrolment::create(['user_id' => $student->id, 'course_id' => $this->course($this->b, 'cx-e')->id, 'status' => 'active', 'source' => 'admin', 'enrolled_at' => now()]);

        $this->assertTrue($this->b->members()->where('users.id', $student->id)->exists());
        $this->assertFalse($this->a->members()->where('users.id', $student->id)->exists());
    }

    public function test_a_centers_lecturer_without_a_public_profile_is_shown_without_a_dead_link(): void
    {
        $course = $this->course($this->a, 'lec-a');
        $lecturer = User::find($course->created_by);
        $lecturer->update(['name' => 'Center Teacher']);
        $course->lecturers()->attach($lecturer->id, ['is_primary' => true]);

        $page = $this->get(route('centers.courses.show', [$this->a, 'lec-a']))->assertOk()->assertSee('Center Teacher');
        $page->assertDontSee(route('lecturers.show', $lecturer), false);
    }

    public function test_a_center_has_its_own_public_page_with_its_courses_only(): void
    {
        $this->course($this->a, 'pa');
        $this->course($this->b, 'pb');
        $this->course($this->a, 'draft-a', Course::STATUS_DRAFT);

        $this->get(route('centers.show', $this->a))->assertOk()->assertSee('Center A')->assertSee('Course pa')->assertDontSee('Course pb')->assertDontSee('Course draft-a');
        $this->get('/c/'.Center::mother()->slug)->assertNotFound();
        $this->get('/c/nothing-here')->assertNotFound();
    }

    public function test_the_main_catalogue_lists_every_center_and_sends_the_student_to_the_center(): void
    {
        $this->course($this->a, 'cat-a');
        $mine = $this->course(Center::mother(), 'cat-main');

        $this->get('/courses')->assertOk()->assertSee('Course cat-a')->assertSee('Course cat-main');
        $this->get('/courses?center='.$this->b->id)->assertDontSee('Course cat-a');

        $this->get('/courses/cat-a')->assertRedirect(route('centers.courses.show', [$this->a, 'cat-a']));
        $this->get('/courses/cat-main')->assertOk();
        $this->get(route('centers.courses.show', [$this->b, 'cat-a']))->assertNotFound();

        $this->get('/')->assertOk()->assertSee('Center A')->assertSee('Center B');
    }

    public function test_a_suspended_center_disappears_from_the_public_site_and_checkout(): void
    {
        $course = $this->course($this->a, 'sus-a');
        $this->a->update(['is_active' => false]);

        $this->get('/courses')->assertDontSee('Course sus-a');
        $this->get('/courses/sus-a')->assertNotFound();
        $this->get(route('centers.show', $this->a))->assertNotFound();

        Livewire::actingAs($this->student())->test(Show::class, ['course' => $course])->assertStatus(404);
    }

    public function test_a_center_admin_edits_the_center_page_and_logo(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->adminA)->test(Profile::class)
            ->set('description', 'We teach nursing.')->set('mailFromName', 'A Academy')
            ->set('logo', UploadedFile::fake()->image('logo.png'))
            ->call('save')->assertHasNoErrors();

        $center = $this->a->fresh();
        $this->assertSame('A Academy', $center->senderName());
        Storage::disk('public')->assertExists($center->logo_path);
        $this->get(route('centers.show', $center))->assertSee('We teach nursing.');
    }

    public function test_the_settings_page_is_only_for_center_administrators(): void
    {
        $this->actingAs($this->student())->get(route('center.settings'))->assertForbidden();
        $this->actingAs($this->adminA)->get(route('center.settings'))->assertOk()->assertSee('Center A');
    }

    private function pay(Course $course, float $amount, string $currency = 'SDG'): Transaction
    {
        return Transaction::create([
            'user_id' => $this->student()->id, 'course_id' => $course->id, 'amount' => $amount, 'currency' => $currency,
            'status' => 'succeeded', 'gateway' => 'bank_transfer', 'paid_at' => now(), 'type' => Transaction::TYPE_SUBSCRIPTION_PAYMENT,
        ]);
    }

    public function test_the_statement_counts_net_revenue_per_currency_and_the_share_due(): void
    {
        $courseA = $this->course($this->a, 'st-a');
        $this->pay($courseA, 100);
        $this->pay($courseA, 50);
        $this->pay($courseA, 20, 'USD');
        $this->pay($this->course($this->b, 'st-b'), 999); // another center, must not count
        Refund::create(['transaction_id' => $this->pay($courseA, 30)->id, 'amount' => 30, 'reason' => 'test', 'processed_by' => $this->super->id, 'status' => 'processed', 'processed_at' => now()]);

        $this->a->update(['finance_model' => Center::FINANCE_PERCENTAGE, 'share_percent' => 10]);
        $statement = app(CenterStatement::class)->forPeriod($this->a->fresh());

        $this->assertSame(150.0, $statement['net']['SDG']);
        $this->assertSame(20.0, $statement['net']['USD']);
        $this->assertSame(15.0, $statement['due']['SDG']);

        CenterSettlement::create(['center_id' => $this->a->id, 'amount' => 5, 'currency' => 'SDG', 'paid_on' => now()]);
        $this->assertSame(['SDG' => 10.0, 'USD' => 2.0], app(CenterStatement::class)->balance($this->a->fresh()));
    }

    public function test_a_center_with_no_agreement_owes_nothing(): void
    {
        $this->pay($this->course($this->a, 'none-a'), 500);

        $this->assertSame([], app(CenterStatement::class)->balance($this->a->fresh()));
    }

    public function test_the_agreement_is_edited_validated_and_settlements_recorded_by_the_platform_only(): void
    {
        Livewire::actingAs($this->super)->test(CenterTerms::class, ['center' => $this->a])
            ->set('financeModel', 'percentage')->set('sharePercent', '150')->call('saveTerms')->assertHasErrors('sharePercent')
            ->set('sharePercent', '12.5')->call('saveTerms')->assertHasNoErrors()
            ->set('amount', '40')->set('currency', 'SDG')->call('recordSettlement')->assertHasNoErrors();

        $this->assertSame('percentage', $this->a->fresh()->finance_model);
        $this->assertSame(1, CenterSettlement::where('center_id', $this->a->id)->count());

        Livewire::actingAs($this->super)->test(CenterTerms::class, ['center' => $this->a])
            ->set('financeModel', 'license')->call('saveTerms')->assertHasErrors(['licenseFee', 'licenseExpiresAt']);

        $this->actingAs($this->adminA)->get(route('admin.centers.terms', $this->b))->assertForbidden();
        $this->actingAs($this->super)->get(route('admin.centers.terms', Center::mother()))->assertNotFound();
    }

    public function test_a_center_cannot_delete_another_centers_payment_record(): void
    {
        $record = CenterSettlement::create(['center_id' => $this->b->id, 'amount' => 5, 'currency' => 'SDG', 'paid_on' => now()]);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::actingAs($this->super)->test(CenterTerms::class, ['center' => $this->a])->call('deleteSettlement', $record->id);
    }

    public function test_reminders_go_to_the_center_and_the_platform_once_in_two_weeks(): void
    {
        $this->a->update(['finance_model' => Center::FINANCE_LICENSE, 'license_fee' => 100, 'license_currency' => 'USD', 'license_expires_at' => now()->addDays(10)]);
        $this->b->update(['finance_model' => Center::FINANCE_LICENSE, 'license_fee' => 100, 'license_currency' => 'USD', 'license_expires_at' => now()->addMonths(6)]);

        $this->artisan('centers:remind')->assertSuccessful();

        Notification::assertSentTo($this->adminA, CenterAgreementReminder::class);
        Notification::assertSentTo($this->super, CenterAgreementReminder::class);
        Notification::assertNotSentTo(User::where('email', 'admin-b@example.com')->first(), CenterAgreementReminder::class);

        $this->artisan('centers:remind')->assertSuccessful();
        Notification::assertSentToTimes($this->adminA, CenterAgreementReminder::class, 1);
    }

    public function test_a_center_with_no_agreement_is_never_reminded(): void
    {
        $this->pay($this->course($this->a, 'rem-a'), 500);

        $this->artisan('centers:remind')->assertSuccessful();

        Notification::assertNotSentTo($this->adminA, CenterAgreementReminder::class);
    }

    public function test_the_export_is_only_for_the_centers_own_administrator_or_the_platform(): void
    {
        $this->actingAs($this->adminA)->get(route('center.export'))->assertOk()
            ->assertDownload('center-'.$this->a->slug.'-'.now()->format('Y-m-d').'.xlsx');

        $this->actingAs($this->student())->get(route('center.export'))->assertForbidden();
        $this->actingAs($this->adminA)->get(route('admin.centers.export', $this->b))->assertForbidden();
        $this->actingAs($this->super)->get(route('admin.centers.export', $this->b))->assertOk();
    }

    public function test_the_export_contains_only_that_centers_data(): void
    {
        $this->pay($this->course($this->a, 'ex-a'), 11);
        $this->pay($this->course($this->b, 'ex-b'), 22);

        $book = app(\App\Services\Centers\CenterExport::class)->build($this->a);
        $titles = array_column($book->getSheetByName('Courses')->toArray(), 0);

        $this->assertContains('Course ex-a', $titles);
        $this->assertNotContains('Course ex-b', $titles);
        $this->assertCount(2, $book->getSheetByName('Payments')->toArray()); // heading + one payment
    }

    public function test_emails_carry_the_centers_name(): void
    {
        $mail = new CourseMessage('Hi', 'Body', 'Course', 'Teacher', 't@example.com', 'Student', 'A Academy');
        $this->assertSame('A Academy', $mail->envelope()->from->name);
        $this->assertStringContainsString('A Academy', $mail->render());

        $user = User::factory()->create();
        $text = (new AccountOpened('token', 'A Academy'))->toMail($user)->render();
        $this->assertStringContainsString('A Academy', (string) $text);
    }
}
