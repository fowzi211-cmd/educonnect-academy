<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * The official sending address configured from Admin > Settings. When a mail
 * server is saved there it overrides the MAIL_* values in .env; otherwise .env
 * stays in charge.
 */
class MailSettings
{
    public static function apply(): void
    {
        try {
            $host = Setting::get('mail.host');

            if (! $host) {
                return;
            }

            $port = (int) Setting::get('mail.port', 587);

            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.url' => null,
                'mail.mailers.smtp.host' => $host,
                'mail.mailers.smtp.port' => $port,
                'mail.mailers.smtp.scheme' => $port === 465 ? 'smtps' : 'smtp',
                'mail.mailers.smtp.username' => Setting::get('mail.username'),
                'mail.mailers.smtp.password' => Crypt::decryptString((string) Setting::get('mail.password')),
                'mail.from.address' => Setting::get('mail.from_address'),
                'mail.from.name' => Setting::get('mail.from_name'),
            ]);
        } catch (Throwable $e) {
            // No database yet (install/migrate), or the app key changed: keep .env.
            report($e);
        }
    }
}
