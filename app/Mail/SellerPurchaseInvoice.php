<?php

namespace App\Mail;

use App\Models\PurchaseInvoice;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Purchase invoice / bill of sale sent to a private seller once we agree to buy. */
class SellerPurchaseInvoice extends Mailable
{
    public function __construct(public PurchaseInvoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Purchase invoice {$this->invoice->reference} – {$this->invoice->vehicle_description}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.seller-purchase');
    }
}
