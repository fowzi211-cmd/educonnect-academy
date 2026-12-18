<?php

namespace Tests\Feature;

use App\Livewire\Center\Members;
use App\Models\LecturerProfile;
use App\Models\User;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CenterAdminTeachingTest extends TestCase
{
    use RefreshDatabase;

    private $center;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        CenterContext::flush();
        Notification::fake();

        $this->center = app(CenterService::class)->createCenter('Karar', 'Manager', 'manager@example.com');
        $this->admin = User::where('email', 'manager@example.com')->first();
    }

    private function isLecturerHere(User $user): bool
    {
        return (bool) DB::table('center_user')->where('center_id', $this->center->id)->where('user_id', $user->id)->value('is_lecturer');
    }

    public function test_the_administrator_can_make_themselves_a_lecturer_and_still_administers(): void
    {
        Livewire::actingAs($this->admin)->test(Members::class)->call('toggleLecturer', $this->admin->id);

        $this->assertTrue($this->isLecturerHere($this->admin));
        $this->assertTrue($this->admin->fresh()->hasRole('lecturer'));
        $this->assertTrue($this->admin->fresh()->hasRole('center_administrator'));
        $this->assertTrue((bool) DB::table('center_user')->where('user_id', $this->admin->id)->value('is_admin'));

        // They appear on the center's public page.
        $this->get(route('centers.show', $this->center))->assertSee('Manager');
        $this->get(route('centers.lecturers.show', [$this->center, $this->admin]))->assertOk();

        // And they can stop again.
        Livewire::actingAs($this->admin)->test(Members::class)->call('toggleLecturer', $this->admin->id);
        $this->assertFalse($this->isLecturerHere($this->admin));
        $this->assertTrue($this->admin->fresh()->hasRole('center_administrator'));
    }

    public function test_an_administrator_cannot_change_the_teaching_role_of_another_administrator(): void
    {
        $second = app(CenterService::class)->addMember($this->center, 'Second', 'second@example.com', false);
        DB::table('center_user')->where('user_id', $second->id)->update(['is_admin' => true]);

        Livewire::actingAs($this->admin)->test(Members::class)->call('toggleLecturer', $second->id)->assertStatus(403);
        $this->assertFalse($this->isLecturerHere($second));
    }

    public function test_withdrawing_the_centers_grant_keeps_the_role_of_an_approved_platform_lecturer(): void
    {
        $teacher = app(CenterService::class)->addMember($this->center, 'Teacher', 'teacher@example.com', true);
        LecturerProfile::create(['user_id' => $teacher->id, 'headline' => 'x', 'biography' => 'x', 'status' => LecturerProfile::STATUS_APPROVED]);

        Livewire::actingAs($this->admin)->test(Members::class)->call('toggleLecturer', $teacher->id);

        $this->assertFalse($this->isLecturerHere($teacher));
        $this->assertTrue($teacher->fresh()->hasRole('lecturer'), 'earned by application, not by the center');
    }
}
