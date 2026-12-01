<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $inquiry)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('app.contact_mail_subject', [
                'topic' => $this->topicLabel(),
            ]),
            replyTo: [new Address($this->inquiry['email'], $this->inquiry['nama'])],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-inquiry',
            with: [
                'inquiry' => $this->inquiry,
                'topicLabel' => $this->topicLabel(),
            ],
        );
    }

    private function topicLabel(): string
    {
        $topic = $this->inquiry['subjek'] ?? 'general';

        return __('app.contact_subject_' . $topic);
    }
}
