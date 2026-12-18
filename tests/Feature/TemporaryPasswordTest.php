<?php

namespace Tests\Feature;

use App\Livewire\Admin\Centers;
use App\Livewire\Auth\ChangeTemporaryPassword;
use App\Models\Center;
use App\Models\User;
use App\Notifications\AccountOpened;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class TemporaryPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        CenterContext::flush();
        Notification::fake();

        $this->super = User::factory()->create();
        $this->super->assignRole('super_administrator');
    }

    public function test_a_center_can_be_opened_with_a_temporary_password_instead_of_an_email(): void
    {
        $component = Livewire::actingAs($this->super)->test(Centers::class)
            ->set('name', 'Karar')->set('adminName', 'Hosham')->set('adminEmail', 'h@example.com')
            ->set('temporaryPassword', true)->call('create')->assertHasNoErrors();

        $credentials = $component->get('credentials');
        $admin = User::where('email', 'h@example.com')->first();

        $this->assertNotNull($credentials);
        $this->assertTrue(Hash::check($credentials['password'], $admin->password));
        $this->assertTrue((bool) $admin->must_change_password);
        $this->assertTrue($admin->hasRole('center_administrator'));
        Notification::assertNothingSentTo($admin);

        $component->call('clearCredentials')->assertSet('credentials', null);
    }

    public function test_without_the_option_the_administrator_is_emailed_and_must_not_change_anything(): void
    {
        Livewire::actingAs($this->super)->test(Centers::class)
            ->set('name', 'Karar')->set('adminName', 'Hosham')->set('adminEmail', 'h@example.com')
            ->call('create')->assertSet('credentials', null);

        $admin = User::where('email', 'h@example.com')->first();
        Notification::assertSentTo($admin, AccountOpened::class);
        $this->assertFalse((bool) $admin->must_change_password);
    }

    public function test_an_existing_account_keeps_its_password_when_a_center_is_opened_for_it(): void
    {
        $existing = User::factory()->create(['password' => 'MyOwnPassword1!']);

        Livewire::actingAs($this->super)->test(Centers::class)
            ->set('name', 'Karar')->set('adminName', 'X')->set('adminEmail', $existing->email)
            ->set('temporaryPassword', true)->call('create')->assertSet('credentials', null);

        $this->assertTrue(Hash::check('MyOwnPassword1!', $existing->fresh()->password));
        $this->assertFalse((bool) $existing->fresh()->must_change_password);
    }

    public function test_a_new_temporary_password_can_be_issued_to_an_existing_center_admin(): void
    {
        $center = app(CenterService::class)->createCenter('Karar', 'Hosham', 'h@example.com');
        $admin = User::where('email', 'h@example.com')->first();
        $old = $admin->password;

        $component = Livewire::actingAs($this->super)->test(Centers::class)->call('temporaryPasswordFor', $center->id);

        $this->assertNotSame($old, $admin->fresh()->password);
        $this->assertTrue(Hash::check($component->get('credentials')['password'], $admin->fresh()->password));
        $this->assertTrue((bool) $admin->fresh()->must_change_password);
    }

    public function test_only_platform_staff_can_issue_one_and_never_for_the_main_center_or_platform_admins(): void
    {
        $center = app(CenterService::class)->createCenter('Karar', 'Hosham', 'h@example.com');
        $admin = User::where('email', 'h@example.com')->first();

        $this->actingAs($admin)->get(route('admin.centers'))->assertForbidden();

        Livewire::actingAs($this->super)->test(Centers::class)->call('temporaryPasswordFor', Center::MOTHER_ID)->assertForbidden();

        // A center whose administrator is also platform staff cannot be given a temporary password.
        $admin->assignRole('administrator');
        $before = $admin->fresh()->password;

        Livewire::actingAs($this->super)->test(Centers::class)->call('temporaryPasswordFor', $center->id)->assertHasErrors('adminEmail');
        $this->assertSame($before, $admin->fresh()->password);
    }

    public function test_someone_with_a_temporary_password_is_held_at_the_change_page_until_they_choose_their_own(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('password.change'));
        $this->actingAs($user)->get(route('my-courses.index'))->assertRedirect(route('password.change'));
        $this->actingAs($user)->get(route('password.change'))->assertOk();
    }

    public function test_choosing_a_new_password_frees_the_account(): void
    {
        $user = User::factory()->create(['password' => 'Temp-Pass-1234', 'must_change_password' => true]);

        Livewire::actingAs($user)->test(ChangeTemporaryPassword::class)
            ->set('current_password', 'wrong')->set('password', 'Brand-New-Pass-99')->set('password_confirmation', 'Brand-New-Pass-99')
            ->call('save')->assertHasErrors('current_password');

        Livewire::actingAs($user)->test(ChangeTemporaryPassword::class)
            ->set('current_password', 'Temp-Pass-1234')->set('password', 'Temp-Pass-1234')->set('password_confirmation', 'Temp-Pass-1234')
            ->call('save')->assertHasErrors('password');

        Livewire::actingAs($user)->test(ChangeTemporaryPassword::class)
            ->set('current_password', 'Temp-Pass-1234')->set('password', 'Brand-New-Pass-99')->set('password_confirmation', 'Brand-New-Pass-99')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertFalse((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('Brand-New-Pass-99', $user->password));
        $this->actingAs($user)->get(route('my-courses.index'))->assertOk();
    }

    public function test_the_change_page_is_not_shown_to_people_who_do_not_need_it(): void
    {
        $this->actingAs(User::factory()->create())->get(route('password.change'))->assertRedirect(route('dashboard'));
    }

    public function test_a_temporary_password_lasts_a_week_and_then_stops_working(): void
    {
        app(CenterService::class)->createCenter('Karar', 'Hosham', 'h@example.com');
        $admin = User::where('email', 'h@example.com')->first();
        $password = app(CenterService::class)->issueTemporaryPassword($admin);

        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, $admin->fresh()->temp_password_expires_at->timestamp, 5);

        // Within the week it signs in.
        \Livewire\Volt\Volt::test('pages.auth.login')->set('form.email', $admin->email)->set('form.password', $password)->call('login')->assertHasNoErrors();
        auth()->logout();

        // After the week it is refused, even though the password is right.
        $this->travel(8)->days();
        \Livewire\Volt\Volt::test('pages.auth.login')->set('form.email', $admin->email)->set('form.password', $password)->call('login')->assertHasErrors('form.email');
        $this->assertGuest();
    }

    public function test_a_session_that_outlives_the_temporary_password_is_ended(): void
    {
        $user = User::factory()->create(['must_change_password' => true, 'temp_password_expires_at' => now()->subMinute()]);

        $this->actingAs($user)->get(route('password.change'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_choosing_a_new_password_clears_the_expiry(): void
    {
        $user = User::factory()->create(['password' => 'Temp-Pass-1234', 'must_change_password' => true, 'temp_password_expires_at' => now()->addDay()]);

        Livewire::actingAs($user)->test(ChangeTemporaryPassword::class)
            ->set('current_password', 'Temp-Pass-1234')->set('password', 'Brand-New-Pass-99')->set('password_confirmation', 'Brand-New-Pass-99')->call('save');

        $this->assertNull($user->fresh()->temp_password_expires_at);
    }
}
