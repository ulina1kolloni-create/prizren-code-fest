<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactFormSubmission extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [$this->contactMessage->email],
            subject: __('app.contact.email_subject', ['subject' => $this->contactMessage->subject]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contact-form-submission',
            with: ['contactMessage' => $this->contactMessage],
        );
    }
}
