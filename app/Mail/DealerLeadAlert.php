<?php

namespace App\Mail;

use App\Models\Enquiry;
use App\Models\SellerSubmission;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Internal "new lead" alert to the dealership inbox. Reply goes straight to the customer. */
class DealerLeadAlert extends Mailable
{
    public function __construct(public Enquiry|SellerSubmission $lead) {}

    public function envelope(): Envelope
    {
        $subject = $this->lead instanceof SellerSubmission
            ? "New sell request: {$this->lead->vehicle_title} ({$this->lead->registration})"
            : 'New buyer enquiry: '.($this->lead->car?->full_title ?? 'general');

        return new Envelope(subject: $subject, replyTo: [new Address($this->lead->email, $this->lead->name)]);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.dealer-lead-alert');
    }
}
