<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InsideCenterMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_inside_a_center_the_website_wide_pages_give_way_to_the_centers(): void
    {
        $this->seed(RoleSeeder::class);
        CenterContext::flush();
        Notification::fake();

        $center = app(CenterService::class)->createCenter('Center A', 'Admin A', 'a@example.com');
        $super = User::factory()->create();
        $super->assignRole('super_administrator');

        $this->actingAs($super)->get(route('admin.settings'))->assertOk();
        $this->get(route('profile'))->assertSee('href="'.route('admin.settings').'"', false);

        CenterContext::flush();
        $this->withSession([CenterContext::SESSION_KEY => $center->id]);

        $this->get(route('admin.settings'))->assertRedirect(route('center.settings'));
        $this->get(route('profile'))
            ->assertSee('href="'.route('center.settings').'"', false)
            ->assertDontSee('href="'.route('admin.settings').'"', false)
            ->assertDontSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSee('href="'.route('admin.centers').'"', false);
    }
}
