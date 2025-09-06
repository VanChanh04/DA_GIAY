<?php
// app/Mail/ContactNotificationMail.php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ContactMessage $contactMessage
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new \Illuminate\Mail\Mailables\Address('noreply.tpitsend@gmail.com', 'F4 Shoe Store - Hệ thống tự động'),
            subject: '[F4 Shoe Store] Tin nhắn liên hệ mới từ ' . $this->contactMessage->name,
            replyTo: [$this->contactMessage->email]
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.contact-notification',
            text: 'emails.contact-notification-text'
        );
    }
}



