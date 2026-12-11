<?php

namespace App\Mail;

use App\Models\Enquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EnquiryReceived extends Mailable
{
    public function __construct(public Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Thanks for your enquiry'.($this->enquiry->car ? ' – '.$this->enquiry->car->full_title : ''));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.enquiry-received');
    }
}
