<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A message a lecturer writes to a student of their course. Replies go to the lecturer. */
class CourseMessage extends Mailable
{
    public function __construct(
        public string $messageSubject,
        public string $body,
        public string $courseTitle,
        public string $senderName,
        public string $senderEmail,
        public string $studentName,
        public ?string $centerName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->centerName ? new Address(config('mail.from.address'), $this->centerName) : null,
            subject: $this->messageSubject,
            replyTo: [new Address($this->senderEmail, $this->senderName)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.course-message');
    }
}