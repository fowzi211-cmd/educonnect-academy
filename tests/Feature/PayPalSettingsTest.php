<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Livewire\Checkout\Show;
use App\Models\BankAccount;
use App\Models\Course;
use App\Models\Setting;
use App\Models\User;
use App\Support\PayPalSettings;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PayPalSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function actor(string $role = 'super_administrator'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_keys_are_saved_with_the_secret_encrypted_and_applied(): void
    {
        Livewire::actingAs($this->actor())
            ->test(Settings::class)
            ->set('paypal_mode', 'live')
            ->set('paypal_client_id', 'client-123')
            ->set('paypal_client_secret', 'very-secret-value')
            ->set('paypal_webhook_id', 'WH-1')
            ->call('savePayPal')
            ->assertHasNoErrors()
            ->assertSet('paypal_client_secret', '');

        $this->assertStringNotContainsString('very-secret-value', Setting::get('paypal.client_secret'));

        config(['services.paypal.client_secret' => null]);
        PayPalSettings::apply();

        $this->assertSame('very-secret-value', config('services.paypal.client_secret'));
        $this->assertSame('live', config('services.paypal.mode'));
        $this->assertSame('WH-1', config('services.paypal.webhook_id'));
    }

    public function test_the_connection_test_reports_success_and_rejection(): void
    {
        config(['services.paypal.client_id' => 'id', 'services.paypal.client_secret' => 'secret', 'services.paypal.mode' => 'sandbox']);
        Http::fake(['*oauth2/token' => Http::sequence()->push(['access_token' => 't'])->push([], 401)]);

        Livewire::actingAs($this->actor())
            ->test(Settings::class)
            ->call('testPayPal')
            ->assertSet('paypalError', null)
            ->call('testPayPal')
            ->assertSet('paypalStatus', null)
            ->assertNotSet('paypalError', null);
    }

    public function test_only_a_super_admin_can_change_paypal_keys(): void
    {
        $admin = $this->actor('administrator');

        Livewire::actingAs($admin)->test(Settings::class)->call('savePayPal')->assertForbidden();
        Livewire::actingAs($admin)->test(Settings::class)->call('testPayPal')->assertForbidden();
    }

    public function test_paypal_is_not_offered_for_a_course_priced_in_sdg(): void
    {
        Setting::set('payment.default_gateway', 'paypal', 'payment');
        BankAccount::create(['bank_name' => 'Bank', 'account_name' => 'Center', 'account_number' => '1', 'currency' => 'SDG']);
        $owner = $this->actor();

        foreach (['SDG' => false, 'USD' => true] as $currency => $offered) {
            $course = Course::create([
                'title' => "Course {$currency}", 'slug' => 'course-'.strtolower($currency), 'created_by' => $owner->id,
                'status' => Course::STATUS_PUBLISHED, 'monthly_price' => 10, 'currency' => $currency,
            ]);

            Livewire::actingAs($owner)
                ->test(Show::class, ['course' => $course])
                ->assertSet('onlinePaymentAvailable', $offered);
        }
    }
}