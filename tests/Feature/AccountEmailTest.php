<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Users;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AccountOpened;
use App\Support\MailSettings;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AccountEmailTest extends TestCase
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

    public function test_a_self_registered_user_receives_the_account_confirmation(): void
    {
        Notification::fake();

        Volt::test('pages.auth.register')
            ->set('name', 'Sara Student')
            ->set('email', 'sara@example.com')
            ->set('mobile_number', '0912345678')
            ->set('country', 'Sudan')
            ->set('preferred_language', 'en')
            ->set('password', 'Str0ng-Passw0rd!x')
            ->set('password_confirmation', 'Str0ng-Passw0rd!x')
            ->set('terms_accepted', true)
            ->call('register')
            ->assertHasNoErrors();

        $user = User::where('email', 'sara@example.com')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user) {
            $mail = $notification->toMail($user);

            return str_contains($mail->subject, 'account') && str_contains($mail->actionUrl, 'verify-email');
        });
    }

    public function test_an_admin_created_user_without_a_password_gets_a_link_to_choose_one(): void
    {
        Notification::fake();

        Livewire::actingAs($this->actor())
            ->test(Users::class)
            ->set('name', 'New Person')
            ->set('email', 'new@example.com')
            ->set('role', 'student')
            ->call('create')
            ->assertHasNoErrors();

        $user = User::where('email', 'new@example.com')->firstOrFail();

        Notification::assertSentTo($user, AccountOpened::class, fn (AccountOpened $n) => str_contains($n->toMail($user)->actionUrl, 'reset-password'));
    }

    public function test_saved_mail_settings_are_encrypted_and_used_for_sending(): void
    {
        Livewire::actingAs($this->actor())
            ->test(Settings::class)
            ->set('mail_from_address', 'info@example.com')
            ->set('mail_from_name', 'Dr. Nada Center')
            ->set('mail_host', 'smtp.gmail.com')
            ->set('mail_port', 587)
            ->set('mail_username', 'info@example.com')
            ->set('mail_password', 'abcd efgh ijkl mnop')
            ->call('saveMail')
            ->assertHasNoErrors()
            ->assertSet('mail_password', '');

        $this->assertStringNotContainsString('abcdefgh', Setting::get('mail.password'));

        config(['mail.default' => 'array']);
        MailSettings::apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('abcdefghijklmnop', config('mail.mailers.smtp.password'));
        $this->assertSame('info@example.com', config('mail.from.address'));
    }

    public function test_changing_the_server_requires_the_password_again(): void
    {
        Setting::set('mail.host', 'smtp.gmail.com', 'mail');
        Setting::set('mail.username', 'info@example.com', 'mail');

        Livewire::actingAs($this->actor())
            ->test(Settings::class)
            ->set('mail_from_address', 'info@example.com')
            ->set('mail_host', 'smtp.elsewhere.test')
            ->call('saveMail')
            ->assertHasErrors(['mail_password']);

        $this->assertSame('smtp.gmail.com', Setting::get('mail.host'));
    }

    public function test_only_a_super_admin_can_change_the_mail_server(): void
    {
        $admin = $this->actor('administrator');

        Livewire::actingAs($admin)->test(Settings::class)->call('saveMail')->assertForbidden();
        Livewire::actingAs($admin)->test(Settings::class)->call('sendTestEmail')->assertForbidden();
    }
}
