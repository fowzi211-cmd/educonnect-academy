<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\PaymentService;
use App\Support\MailSettings;
use App\Support\PayPalSettings;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayManager::class);
        $this->app->singleton(PaymentService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        MailSettings::apply();
        PayPalSettings::apply();

        // Self-registration: one message that confirms the account and verifies the email.
        VerifyEmail::toMailUsing(function (object $user, string $url) {
            $platform = Setting::get('branding.platform_name', config('app.name'));

            return (new MailMessage)
                ->subject(__('Your account at :platform is open', ['platform' => $platform]))
                ->line(__('Hello :name, your account at :platform has been opened.', ['name' => $user->name, 'platform' => $platform]))
                ->line(__('Confirm your email address to start using your account.'))
                ->action(__('Confirm My Email'), $url);
        });
    }
}
