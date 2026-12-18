<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users;
use App\Models\User;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CenterAdminRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    private User $centerAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        CenterContext::flush();
        Notification::fake();

        app(CenterService::class)->createCenter('Karar', 'Manager', 'manager@example.com');
        $this->centerAdmin = User::where('email', 'manager@example.com')->first();

        $this->super = User::factory()->create();
        $this->super->assignRole('super_administrator');
    }

    public function test_changing_student_to_lecturer_keeps_the_person_a_center_administrator(): void
    {
        // The account was opened as student + center administrator.
        $this->assertEqualsCanonicalizing(['student', 'center_administrator'], $this->centerAdmin->getRoleNames()->all());

        Livewire::actingAs($this->super)->test(Users::class)
            ->call('startChangeRole', $this->centerAdmin->id)
            ->assertSet('newRole', 'student')
            ->set('newRole', 'lecturer')->call('confirmChangeRole')->assertHasNoErrors();

        $roles = $this->centerAdmin->fresh()->getRoleNames()->all();
        $this->assertEqualsCanonicalizing(['lecturer', 'center_administrator'], $roles);
    }

    public function test_changing_the_role_of_an_ordinary_user_still_replaces_it(): void
    {
        $student = User::factory()->create();
        $student->assignRole('student');

        Livewire::actingAs($this->super)->test(Users::class)
            ->call('startChangeRole', $student->id)->set('newRole', 'lecturer')->call('confirmChangeRole');

        $this->assertSame(['lecturer'], $student->fresh()->getRoleNames()->all());
    }

    public function test_the_repair_gives_the_role_back_to_a_center_admin_who_lost_it_and_touches_nobody_else(): void
    {
        $this->centerAdmin->syncRoles(['lecturer']); // what the old role change did
        $bystander = User::factory()->create();
        $bystander->assignRole('student');

        (require database_path('migrations/2026_12_19_000004_restore_center_administrator_roles.php'))->up();

        $this->assertEqualsCanonicalizing(['lecturer', 'center_administrator'], $this->centerAdmin->fresh()->getRoleNames()->all());
        $this->assertSame(['student'], $bystander->fresh()->getRoleNames()->all());
        $this->assertFalse($this->super->fresh()->hasRole('center_administrator'));

        // Running it again changes nothing.
        (require database_path('migrations/2026_12_19_000004_restore_center_administrator_roles.php'))->up();
        $this->assertCount(2, $this->centerAdmin->fresh()->getRoleNames());
    }
}
