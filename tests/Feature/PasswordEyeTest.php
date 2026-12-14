<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordEyeTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_password_field_is_left_without_the_show_button(): void
    {
        foreach (glob(resource_path('views/{,*/,*/*/,*/*/*/}*.blade.php'), GLOB_BRACE) as $view) {
            if (str_ends_with($view, 'password-input.blade.php')) {
                continue;
            }

            $this->assertStringNotContainsString('type="password"', file_get_contents($view), $view);
        }
    }

    public function test_the_reset_password_page_has_the_show_button(): void
    {
        $this->get('/reset-password/some-token')->assertOk()->assertSee('Show password');
    }
}