<?php

namespace App\Mail;

use App\Models\SellerSubmission;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SellerSubmissionReceived extends Mailable
{
    public function __construct(public SellerSubmission $submission) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "We've received your {$this->submission->make} {$this->submission->model} ({$this->submission->registration})");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.seller-received');
    }
}
