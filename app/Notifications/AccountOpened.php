<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Confirmation sent when an administrator opens an account for someone.
 * (Self-registered users get the same message as their email verification.)
 */
class AccountOpened extends Notification
{
    /** @param  string|null  $setPasswordToken  Set when the user still has to choose a password. */
    public function __construct(public ?string $setPasswordToken = null, public ?string $centerName = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $platform = $this->centerName ?? Setting::get('branding.platform_name', config('app.name'));

        $mail = (new MailMessage)
            ->from(config('mail.from.address'), $platform)
            ->subject(__('Your account at :platform is open', ['platform' => $platform]))
            ->line(__('Hello :name, your account at :platform has been opened.', ['name' => $notifiable->name, 'platform' => $platform]))
            ->line(__('Your sign-in email is :email.', ['email' => $notifiable->email]));

        if ($this->setPasswordToken) {
            return $mail
                ->line(__('Choose your password to start using your account.'))
                ->action(__('Set My Password'), route('password.reset', [
                    'token' => $this->setPasswordToken,
                    'email' => $notifiable->email,
                ]));
        }

        return $mail
            ->line(__('Your administrator will give you your password.'))
            ->action(__('Sign In'), route('login'));
    }
}
