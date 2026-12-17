<?php

namespace Tests\Feature;

use App\Livewire\Admin\Centers;
use App\Livewire\Admin\CourseReviewQueue;
use App\Livewire\Admin\Enrolments;
use App\Livewire\Admin\Finance\BankAccounts;
use App\Livewire\Admin\Finance\Coupons;
use App\Livewire\Admin\Finance\Invoices;
use App\Livewire\Admin\Finance\Transactions;
use App\Livewire\Center\Members;
use App\Livewire\Checkout\Show;
use App\Livewire\Dashboard;
use App\Livewire\Lecturer\CourseForm;
use App\Models\BankAccount;
use App\Models\Center;
use App\Models\Certificate;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\AccountOpened;
use App\Services\Centers\CenterService;
use App\Services\Finance\CommissionService;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * One center must never see, or act on, another center's data. These tests were
 * checked by switching the CenterScope off: the isolation ones then fail.
 */
class CenterIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Center $a;

    private Center $b;

    private User $adminA;

    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        CenterContext::flush();

        Notification::fake();
        $service = app(CenterService::class);
        $this->a = $service->createCenter('Center A', 'Admin A', 'admin-a@example.com');
        $this->b = $service->createCenter('Center B', 'Admin B', 'admin-b@example.com');
        $this->adminA = User::where('email', 'admin-a@example.com')->first();
        $this->adminB = User::where('email', 'admin-b@example.com')->first();
    }

    private function user(string $role, string $name = 'Person'): User
    {
        $user = User::factory()->create(['name' => $name.' '.uniqid()]);
        $user->assignRole($role);

        return $user;
    }

    /** A published course of the given center, with a paying student, an invoice and a certificate. */
    private function world(Center $center, string $tag): array
    {
        $teacher = $this->user('lecturer');
        $course = Course::create([
            'center_id' => $center->id, 'title' => "Course {$tag}", 'slug' => "course-{$tag}", 'created_by' => $teacher->id,
            'status' => Course::STATUS_UNDER_REVIEW, 'monthly_price' => 10, 'currency' => 'SDG',
        ]);
        $student = $this->user('student', "Student{$tag}");
        $enrolment = Enrolment::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'source' => 'admin', 'enrolled_at' => now()]);
        $subscription = Subscription::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'monthly_price' => 10, 'currency' => 'SDG', 'gateway' => 'bank_transfer']);
        $transaction = Transaction::create(['user_id' => $student->id, 'course_id' => $course->id, 'subscription_id' => $subscription->id, 'amount' => 10, 'currency' => 'SDG', 'status' => 'succeeded', 'gateway' => 'bank_transfer']);
        $invoice = Invoice::create(['invoice_number' => "INV-{$tag}", 'user_id' => $student->id, 'transaction_id' => $transaction->id, 'subtotal' => 10, 'total' => 10, 'currency' => 'SDG', 'issued_at' => now()]);
        $certificate = Certificate::create(['certificate_number' => "CERT-{$tag}", 'user_id' => $student->id, 'course_id' => $course->id, 'student_name_snapshot' => $student->name, 'course_title_snapshot' => $course->title, 'completion_date' => now(), 'issued_at' => now()]);
        $account = BankAccount::create(['center_id' => $center->id, 'bank_name' => "Bank {$tag}", 'account_name' => 'Holder', 'account_number' => "ACC-{$tag}", 'currency' => 'SDG']);
        $coupon = Coupon::create(['center_id' => $center->id, 'code' => "CODE{$tag}", 'type' => 'percentage', 'value' => 10, 'is_active' => true]);

        return compact('course', 'student', 'enrolment', 'subscription', 'transaction', 'invoice', 'certificate', 'account', 'coupon');
    }

    public function test_a_center_admin_sees_only_their_own_courses_enrolments_and_payments(): void
    {
        $x = $this->world($this->a, 'xa');
        $y = $this->world($this->b, 'yb');

        Livewire::actingAs($this->adminA)->test(CourseReviewQueue::class)
            ->assertSee('Course xa')->assertDontSee('Course yb');

        Livewire::actingAs($this->adminA)->test(Enrolments::class)
            ->assertSee($x['student']->email)->assertDontSee($y['student']->email);

        Livewire::actingAs($this->adminA)->test(Transactions::class)
            ->assertSee($x['student']->email)->assertDontSee($y['student']->email);

        Livewire::actingAs($this->adminA)->test(Invoices::class)
            ->assertSee('INV-xa')->assertDontSee('INV-yb');

        Livewire::actingAs($this->adminA)->test(BankAccounts::class)
            ->assertSee('Bank xa')->assertDontSee('Bank yb');

        Livewire::actingAs($this->adminA)->test(Coupons::class)
            ->assertSee('CODExa')->assertDontSee('CODEyb');
    }

    public function test_a_center_admin_cannot_act_on_another_centers_records_by_id(): void
    {
        $y = $this->world($this->b, 'yb');

        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs($this->adminA)->test(Transactions::class)
            ->call('approveBankTransfer', $y['transaction']->id);
    }

    public function test_bank_accounts_and_coupons_cannot_be_edited_across_centers(): void
    {
        $y = $this->world($this->b, 'yb');

        foreach ([[BankAccounts::class, 'toggleActive', $y['account']->id], [Coupons::class, 'toggleActive', $y['coupon']->id]] as [$component, $method, $id]) {
            try {
                Livewire::actingAs($this->adminA)->test($component)->call($method, $id);
                $this->fail("{$component}::{$method} reached another center's record");
            } catch (ModelNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertTrue($y['account']->fresh()->is_active);
    }

    public function test_new_bank_accounts_and_coupons_belong_to_the_center_that_made_them(): void
    {
        $this->actingAs($this->adminA);
        $account = BankAccount::create(['bank_name' => 'New', 'account_name' => 'H', 'account_number' => '1', 'currency' => 'SDG']);
        $coupon = Coupon::create(['code' => 'NEWONE', 'type' => 'percentage', 'value' => 5, 'is_active' => true]);

        $this->assertSame($this->a->id, (int) $account->center_id);
        $this->assertSame($this->a->id, (int) $coupon->center_id);
    }

    public function test_a_coupon_only_discounts_courses_of_its_own_center(): void
    {
        $x = $this->world($this->a, 'xa');
        $y = $this->world($this->b, 'yb');

        $this->assertNull($x['coupon']->validationErrorFor($x['student'], $x['course']));
        $this->assertNotNull($x['coupon']->validationErrorFor($x['student'], $y['course']));
    }

    public function test_the_dashboard_counts_only_the_centers_people(): void
    {
        $this->world($this->a, 'xa');
        $this->world($this->b, 'yb');
        Center::find($this->a->id)->members()->attach($this->user('student')->id, ['joined_via' => 'admin']);

        // Platform-wide there are many people; the center admin sees admin + one student.
        $platform = Livewire::actingAs($this->user('super_administrator'))->test(Dashboard::class)->viewData('operational');
        $center = Livewire::actingAs($this->adminA)->test(Dashboard::class)->viewData('operational');

        $this->assertGreaterThan(4, $platform['total_users']);
        // admin + the student enrolled in the center + the one added by hand
        $this->assertSame(3, $center['total_users']);
    }

    public function test_platform_staff_see_every_center(): void
    {
        $this->world($this->a, 'xa');
        $this->world($this->b, 'yb');

        Livewire::actingAs($this->user('administrator'))->test(Enrolments::class)
            ->assertSee('Studentxa')->assertSee('Studentyb');
    }

    public function test_entering_a_center_limits_a_super_admin_and_leaving_restores_everything(): void
    {
        $this->world($this->a, 'xa');
        $this->world($this->b, 'yb');
        $super = $this->user('super_administrator');

        Livewire::actingAs($super)->test(Centers::class)->call('enter', $this->a->id);
        CenterContext::flush();
        $this->assertSame($this->a->id, CenterContext::restrictedId());
        $this->assertSame(1, Course::count());

        $this->actingAs($super)->post(route('center.leave'))->assertRedirect(route('admin.centers'));
        CenterContext::flush();
        $this->assertNull(CenterContext::restrictedId());
        $this->assertSame(2, Course::count());
    }

    public function test_the_public_site_shows_every_centers_courses_even_to_a_center_admin(): void
    {
        $this->world($this->a, 'xa');
        $y = $this->world($this->b, 'yb');
        $y['course']->update(['status' => Course::STATUS_PUBLISHED, 'published_at' => now()]);

        $this->actingAs($this->adminA)->get('/courses')->assertOk()->assertSee('Course yb');
        // A center's course opens inside that center.
        $this->actingAs($this->adminA)->get('/courses/course-yb')->assertRedirect(route('centers.courses.show', [$this->b, 'course-yb']));
        $this->actingAs($this->adminA)->get(route('centers.courses.show', [$this->b, 'course-yb']))->assertOk()->assertSee('Center B');
    }

    public function test_a_student_pays_the_account_of_the_center_that_owns_the_course(): void
    {
        $x = $this->world($this->a, 'xa');
        $y = $this->world($this->b, 'yb');
        $x['course']->update(['status' => Course::STATUS_PUBLISHED]);
        $x['account']->delete();
        $student = $this->user('student');

        // Center A has no account of its own: another center's account must not be offered.
        Livewire::actingAs($student)->test(Show::class, ['course' => $x['course']])
            ->assertSet('bankTransferAvailable', false);

        BankAccount::withoutGlobalScopes()->create(['center_id' => $this->a->id, 'bank_name' => 'A own', 'account_name' => 'H', 'account_number' => '9', 'currency' => 'SDG']);
        Livewire::actingAs($student)->test(Show::class, ['course' => $x['course']])
            ->assertSet('bankTransferAvailable', true);
    }

    public function test_lecturer_shares_are_not_recorded_for_a_centers_course(): void
    {
        $x = $this->world($this->a, 'xa');
        $x['course']->lecturers()->attach($x['course']->created_by, ['is_primary' => true]);

        $this->assertNull(app(CommissionService::class)->recordEarning($x['transaction']));
    }

    public function test_a_course_created_without_a_center_belongs_to_the_mother_center(): void
    {
        $course = Course::create(['title' => 'Legacy', 'slug' => 'legacy', 'created_by' => $this->user('lecturer')->id, 'status' => 'draft']);

        $this->assertSame(Center::MOTHER_ID, (int) $course->center_id);
    }

    public function test_a_center_admin_creates_courses_only_in_their_center(): void
    {
        $category = \App\Models\Category::create(['name' => 'Medicine']);

        Livewire::actingAs($this->adminA)->test(CourseForm::class)
            ->set('title', 'Anatomy')->set('short_description', 's')->set('full_description', 'f')
            ->set('category_id', $category->id)->set('center_id', $this->b->id)
            ->call('save')->assertHasErrors('center_id');

        Livewire::actingAs($this->adminA)->test(CourseForm::class)
            ->set('title', 'Anatomy')->set('short_description', 's')->set('full_description', 'f')
            ->set('category_id', $category->id)
            ->call('save')->assertHasNoErrors();

        $this->assertSame($this->a->id, (int) Course::withoutGlobalScopes()->where('title', 'Anatomy')->value('center_id'));
    }

    public function test_a_center_admin_manages_only_their_own_members(): void
    {
        $inA = $this->user('student', 'InA');
        $inB = $this->user('student', 'InB');
        $this->a->members()->attach($inA->id, ['joined_via' => 'admin']);
        $this->b->members()->attach($inB->id, ['joined_via' => 'admin']);

        Livewire::actingAs($this->adminA)->test(Members::class)
            ->assertSee($inA->email)->assertDontSee($inB->email)
            ->call('toggleLecturer', $inA->id);
        $this->assertTrue((bool) $this->a->members()->where('users.id', $inA->id)->first()->pivot->is_lecturer);

        try {
            Livewire::actingAs($this->adminA)->test(Members::class)->call('remove', $inB->id);
            $this->fail('removed a member of another center');
        } catch (\Illuminate\Database\RecordNotFoundException) {
            $this->addToAssertionCount(1);
        }

        $this->assertTrue($this->b->members()->where('users.id', $inB->id)->exists());
    }

    public function test_adding_a_member_never_changes_the_account_and_admins_cannot_be_removed(): void
    {
        $existing = $this->user('student', 'Existing');
        $originalName = $existing->name;

        Livewire::actingAs($this->adminA)->test(Members::class)
            ->set('name', 'Changed Name')->set('email', $existing->email)->call('add')->assertHasNoErrors();

        $this->assertSame($originalName, $existing->fresh()->name);
        $this->assertTrue($this->a->members()->where('users.id', $existing->id)->exists());

        Livewire::actingAs($this->adminA)->test(Members::class)->call('remove', $this->adminA->id)->assertForbidden();
        $this->assertTrue($this->a->members()->where('users.id', $this->adminA->id)->exists());
    }

    public function test_only_the_platform_can_open_centers_and_the_admin_gets_a_set_password_email(): void
    {
        Livewire::actingAs($this->user('super_administrator'))->test(Centers::class)
            ->set('name', 'Center C')->set('adminName', 'Admin C')->set('adminEmail', 'admin-c@example.com')
            ->call('create')->assertHasNoErrors();

        $admin = User::where('email', 'admin-c@example.com')->first();
        $this->assertTrue($admin->hasRole('center_administrator'));
        Notification::assertSentTo($admin, AccountOpened::class, fn ($n) => $n->setPasswordToken !== null);

        $this->actingAs($this->adminA)->get(route('admin.centers'))->assertForbidden();
    }

    public function test_a_platform_administrator_cannot_be_made_a_center_administrator(): void
    {
        $staff = $this->user('administrator');

        Livewire::actingAs($this->user('super_administrator'))->test(Centers::class)
            ->set('name', 'Center D')->set('adminName', 'X')->set('adminEmail', $staff->email)
            ->call('create')->assertHasErrors('adminEmail');
    }
}
