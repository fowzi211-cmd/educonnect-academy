<?php

namespace Tests\Feature;

use App\Livewire\Center\LecturerPayouts;
use App\Livewire\Lecturer\Earnings;
use App\Models\Center;
use App\Models\CenterLecturerPayment;
use App\Models\Course;
use App\Models\Refund;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Centers\CenterLecturerStatement;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CenterPayoutsTest extends TestCase
{
    use RefreshDatabase;

    private Center $a;

    private Center $b;

    private User $adminA;

    private User $lecturer;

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
        $this->lecturer = $service->addMember($this->a, 'Teacher', 'teacher@example.com', true);
    }

    private function sale(Center $center, User $lecturer, float $amount, string $slug, string $currency = 'SDG'): Course
    {
        $course = Course::create([
            'center_id' => $center->id, 'title' => "Course {$slug}", 'slug' => $slug, 'created_by' => $lecturer->id,
            'status' => Course::STATUS_PUBLISHED, 'monthly_price' => 10, 'currency' => $currency,
        ]);
        $course->lecturers()->attach($lecturer->id, ['is_primary' => true]);

        $student = User::factory()->create();
        Transaction::create([
            'user_id' => $student->id, 'course_id' => $course->id, 'amount' => $amount, 'currency' => $currency,
            'status' => 'succeeded', 'gateway' => 'bank_transfer', 'paid_at' => now(), 'type' => Transaction::TYPE_SUBSCRIPTION_PAYMENT,
        ]);

        return $course;
    }

    public function test_the_lecturers_share_is_a_percentage_of_net_revenue_per_currency(): void
    {
        $this->a->update(['lecturer_share_percent' => 40]);
        $course = $this->sale($this->a, $this->lecturer, 100, 'pay-1');
        $this->sale($this->a, $this->lecturer, 50, 'pay-2');
        $this->sale($this->a, $this->lecturer, 10, 'pay-3', 'USD');
        $this->sale($this->b, $this->lecturer, 999, 'other-center'); // another center's course never counts here
        $tx = Transaction::where('course_id', $course->id)->first();
        Refund::create(['transaction_id' => $tx->id, 'amount' => 30, 'reason' => 'x', 'processed_by' => $this->adminA->id, 'status' => 'processed', 'processed_at' => now()]);

        CenterLecturerPayment::create(['center_id' => $this->a->id, 'user_id' => $this->lecturer->id, 'amount' => 20, 'currency' => 'SDG', 'paid_on' => now()]);

        $row = app(CenterLecturerStatement::class)->forCenter($this->a->fresh())[$this->lecturer->id];

        $this->assertSame(120.0, $row['net']['SDG']); // 100 + 50 - 30
        $this->assertSame(48.0, $row['due']['SDG']);
        $this->assertSame(4.0, $row['due']['USD']);
        $this->assertSame(28.0, $row['balance']['SDG']); // 48 - 20
    }

    public function test_the_center_admin_sets_the_share_and_records_payments_for_their_own_lecturers_only(): void
    {
        $other = app(CenterService::class)->addMember($this->b, 'Other', 'other@example.com', true);

        Livewire::actingAs($this->adminA)->test(LecturerPayouts::class)
            ->set('sharePercent', '150')->call('saveShare')->assertHasErrors('sharePercent')
            ->set('sharePercent', '35')->call('saveShare')->assertHasNoErrors()
            ->set('userId', $this->lecturer->id)->set('amount', '10')->call('recordPayment')->assertHasNoErrors();

        $this->assertSame('35.00', (string) $this->a->fresh()->lecturer_share_percent);
        $this->assertSame(1, CenterLecturerPayment::where('center_id', $this->a->id)->count());

        // A lecturer of another center cannot be paid from here.
        Livewire::actingAs($this->adminA)->test(LecturerPayouts::class)
            ->set('userId', $other->id)->set('amount', '10')->call('recordPayment')->assertStatus(404);
        $this->assertSame(0, CenterLecturerPayment::where('user_id', $other->id)->count());
    }

    public function test_a_center_admin_cannot_delete_another_centers_payment(): void
    {
        $other = app(CenterService::class)->addMember($this->b, 'Other', 'other@example.com', true);
        $payment = CenterLecturerPayment::create(['center_id' => $this->b->id, 'user_id' => $other->id, 'amount' => 5, 'currency' => 'SDG', 'paid_on' => now()]);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::actingAs($this->adminA)->test(LecturerPayouts::class)->call('deletePayment', $payment->id);
    }

    public function test_only_center_administrators_can_open_the_page(): void
    {
        $this->actingAs($this->lecturer)->get(route('center.payouts'))->assertForbidden();
        $this->actingAs($this->adminA)->get(route('center.payouts'))->assertOk();
    }

    public function test_a_lecturer_sees_what_each_center_owes_them_and_nothing_when_no_share_is_set(): void
    {
        $this->sale($this->a, $this->lecturer, 200, 'earn-1');

        // No percentage set: the center settles outside the platform, so nothing is listed.
        $this->assertSame([], app(CenterLecturerStatement::class)->forLecturer($this->lecturer));

        $this->a->update(['lecturer_share_percent' => 50]);
        $shares = app(CenterLecturerStatement::class)->forLecturer($this->lecturer->fresh());

        $this->assertCount(1, $shares);
        $this->assertSame(100.0, $shares[0]['row']['due']['SDG']);

        $this->actingAs($this->lecturer)->get(route('lecturer.earnings'))->assertOk()->assertSee('Center A');
    }
}
