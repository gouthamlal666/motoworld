<?php

namespace App\Mail;

use App\Models\SellerSubmission;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SellerOffer extends Mailable
{
    public function __construct(public SellerSubmission $submission, public ?string $personalMessage = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Our offer for your {$this->submission->make} {$this->submission->model} – £".number_format($this->submission->offer_amount));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.seller-offer');
    }
}
