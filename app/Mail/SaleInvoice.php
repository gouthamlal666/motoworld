<?php

namespace App\Mail;

use App\Models\Sale;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SaleInvoice extends Mailable
{
    public function __construct(public Sale $sale) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your invoice {$this->sale->invoice_number} – {$this->sale->vehicle_description}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.sale-invoice');
    }
}
