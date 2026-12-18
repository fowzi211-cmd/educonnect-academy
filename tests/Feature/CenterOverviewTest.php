<?php

namespace Tests\Feature;

use App\Livewire\Admin\CenterOverview;
use App\Models\Center;
use App\Models\Course;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CenterOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_overview_compares_centers_and_is_for_the_platform_only(): void
    {
        $this->seed(RoleSeeder::class);
        CenterContext::flush();
        Notification::fake();

        $a = app(CenterService::class)->createCenter('Center A', 'Admin A', 'a@example.com');
        $b = app(CenterService::class)->createCenter('Center B', 'Admin B', 'b@example.com');
        $a->update(['finance_model' => Center::FINANCE_PERCENTAGE, 'share_percent' => 10]);
        $teacher = User::factory()->create();

        foreach ([[$a, 300, 'ov-a'], [$b, 100, 'ov-b']] as [$center, $amount, $slug]) {
            $course = Course::create(['center_id' => $center->id, 'title' => $slug, 'slug' => $slug, 'created_by' => $teacher->id, 'status' => Course::STATUS_PUBLISHED, 'monthly_price' => 1, 'currency' => 'SDG']);
            Transaction::create(['user_id' => User::factory()->create()->id, 'course_id' => $course->id, 'amount' => $amount, 'currency' => 'SDG', 'status' => 'succeeded', 'gateway' => 'bank_transfer', 'paid_at' => now(), 'type' => Transaction::TYPE_SUBSCRIPTION_PAYMENT]);
        }

        $super = User::factory()->create();
        $super->assignRole('super_administrator');

        $component = Livewire::actingAs($super)->test(CenterOverview::class)->assertSee('Center A')->assertSee('Center B');
        $rows = collect($component->viewData('rows'))->keyBy(fn ($r) => $r['center']->name);

        $this->assertSame(300.0, $rows['Center A']['net']['SDG']);
        $this->assertSame(30.0, $rows['Center A']['due']['SDG']);
        $this->assertSame(['SDG' => 400.0], $component->viewData('totals'));

        $this->actingAs(User::where('email', 'a@example.com')->first())->get(route('admin.centers.overview'))->assertForbidden();
        $this->actingAs($super)->get(route('admin.centers.overview'))->assertOk();
    }
}
