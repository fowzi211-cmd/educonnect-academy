<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * PayPal keys saved from Admin > Settings override the PAYPAL_* values in .env.
 */
class PayPalSettings
{
    public static function apply(): void
    {
        try {
            $clientId = Setting::get('paypal.client_id');

            if (! $clientId) {
                return;
            }

            config([
                'services.paypal.mode' => Setting::get('paypal.mode', 'sandbox'),
                'services.paypal.client_id' => $clientId,
                'services.paypal.client_secret' => Crypt::decryptString((string) Setting::get('paypal.client_secret')),
                'services.paypal.webhook_id' => Setting::get('paypal.webhook_id') ?: null,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}