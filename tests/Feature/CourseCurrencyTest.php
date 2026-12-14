<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\Lecturer\CourseForm;
use App\Livewire\Lecturer\Earnings;
use App\Models\Category;
use App\Models\CommissionEarning;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Finance\PayoutService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CourseCurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Setting::set('branding.default_currency', 'SDG', 'branding');
    }

    private function actor(string $role = 'super_administrator'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function course(User $owner, string $currency): Course
    {
        return Course::create([
            'title' => "Course {$currency}", 'slug' => 'course-'.strtolower($currency), 'created_by' => $owner->id,
            'status' => Course::STATUS_PUBLISHED, 'monthly_price' => 20, 'currency' => $currency,
        ]);
    }

    private function earning(User $lecturer, Course $course, float $amount): void
    {
        $subscription = Subscription::create([
            'user_id' => $lecturer->id, 'course_id' => $course->id, 'gateway' => 'test', 'status' => 'active',
            'monthly_price' => 20, 'currency' => $course->currency,
        ]);
        $transaction = Transaction::create([
            'user_id' => $lecturer->id, 'course_id' => $course->id, 'subscription_id' => $subscription->id,
            'gateway' => 'test', 'type' => 'charge', 'amount' => $amount * 2, 'currency' => $course->currency, 'status' => 'succeeded',
        ]);
        CommissionEarning::create([
            'user_id' => $lecturer->id, 'course_id' => $course->id, 'transaction_id' => $transaction->id,
            'gross_amount' => $amount * 2, 'rate_type' => 'percentage', 'rate_value' => 50,
            'amount' => $amount, 'currency' => $course->currency,
        ]);
    }

    public function test_a_course_can_be_priced_in_usd(): void
    {
        $category = Category::create(['name' => 'Medicine']);

        Livewire::actingAs($this->actor())
            ->test(CourseForm::class)
            ->assertSet('currency', 'SDG')
            ->set('title', 'Anatomy')
            ->set('short_description', 's')
            ->set('full_description', 'f')
            ->set('category_id', $category->id)
            ->set('monthly_price', '20')
            ->set('currency', 'USD')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('USD', Course::where('title', 'Anatomy')->value('currency'));
    }

    public function test_balances_and_payouts_never_mix_currencies(): void
    {
        Setting::set('commission.payout_threshold', 50, 'commission');
        $lecturer = $this->actor('lecturer');
        $this->earning($lecturer, $this->course($lecturer, 'SDG'), 30);
        $this->earning($lecturer, $this->course($lecturer, 'USD'), 60);

        $this->assertEquals(['SDG' => 30.0, 'USD' => 60.0], app(PayoutService::class)->availableBalances($lecturer));

        Livewire::actingAs($lecturer)->test(Earnings::class)->assertSee('30.00 SDG · 60.00 USD');

        $request = app(PayoutService::class)->requestPayout($lecturer);
        $this->assertSame('USD', $request->currency);
        $this->assertEquals(60, $request->amount);
    }

    public function test_dashboard_totals_are_shown_per_currency(): void
    {
        $admin = $this->actor();
        $this->earning($admin, $this->course($admin, 'SDG'), 30);
        $this->earning($admin, $this->course($admin, 'USD'), 60);

        Livewire::actingAs($admin)->test(Dashboard::class)->assertSee('60.00 SDG · 120.00 USD');
    }

    public function test_a_fixed_coupon_does_not_apply_to_another_currency(): void
    {
        $owner = $this->actor();
        $coupon = Coupon::create(['code' => 'FIXED', 'type' => Coupon::TYPE_FIXED, 'value' => 500, 'is_active' => true]);

        $this->assertNotNull($coupon->validationErrorFor($owner, $this->course($owner, 'USD')));
        $this->assertNull($coupon->validationErrorFor($owner, $this->course($owner, 'SDG')));
    }
}