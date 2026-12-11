<?php

namespace App\Mail;

use App\Models\Car;
use App\Models\VehicleRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VehicleMatchFound extends Mailable
{
    public function __construct(public VehicleRequest $request, public Car $car) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "We've found a {$this->car->make} {$this->car->model} for you");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.vehicle-match');
    }
}
