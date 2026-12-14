<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    public function test_the_home_page_offers_log_in_at_the_top_and_browsing_in_the_banner(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('login'), false)
            ->assertDontSee('Get Started Free');
    }

    public function test_guests_are_invited_to_register_after_the_course_list(): void
    {
        $this->get('/courses')
            ->assertOk()
            ->assertSee("Don't have an account?")
            ->assertSee(route('register'), false);
    }
}