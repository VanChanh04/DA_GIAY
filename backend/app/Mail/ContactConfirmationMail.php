<?php
// app/Mail/ContactConfirmationMail.php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ContactMessage $contactMessage
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new \Illuminate\Mail\Mailables\Address('noreply.tpitsend@gmail.com', 'F4 Shoe Store - Hệ thống tự động'),
            subject: 'Xác nhận đã nhận tin nhắn - F4 Shoe Store'
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.contact-confirmation',
            text: 'emails.contact-confirmation-text'
        );
    }
}