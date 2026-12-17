<?php

namespace App\Notifications;

use App\Models\Center;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A courteous reminder about a center's agreement with the main center (license ending, or an amount still open). */
class CenterAgreementReminder extends Notification
{
    /** @param  list<string>  $lines */
    public function __construct(public Center $center, public array $lines) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__('Reminder about the agreement with :center', ['center' => $this->center->name]))
            ->line(__('Hello :name,', ['name' => $notifiable->name]));

        foreach ($this->lines as $line) {
            $mail->line($line);
        }

        return $mail->action(__('Sign In'), route('login'));
    }
}