<?php

namespace App\Services;

use App\Mail\DealerLeadAlert;
use App\Mail\SellerOffer;
use App\Mail\SellerPurchaseInvoice;
use App\Mail\SellerSubmissionReceived;
use App\Models\Car;
use App\Models\PurchaseInvoice;
use App\Models\SellerSubmission;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * "Sell your car" journey: received → reviewed → offer e-mailed → purchased
 * (purchase invoice raised, seller e-mailed their invoice, car added to stock).
 */
class SellerPipeline
{
    public function __construct(private LoggedMailer $mailer) {}

    /** Called right after the public form is submitted. */
    public function received(SellerSubmission $submission): void
    {
        if ($this->mailer->send($submission, 'seller_acknowledgement', $submission->email, new SellerSubmissionReceived($submission))) {
            $submission->forceFill(['acknowledged_at' => now()])->save();
        }
        $this->mailer->notifyDealer(new DealerLeadAlert($submission));
    }

    public function markReviewed(SellerSubmission $submission): void
    {
        $submission->update([
            'reviewed_at' => $submission->reviewed_at ?? now(),
            'reviewed_by' => $submission->reviewed_by ?? Auth::id(),
            'status' => $submission->status === 'new' ? 'contacted' : $submission->status,
        ]);
    }

    public function makeOffer(SellerSubmission $submission, int $amount, string $validUntil, ?string $message = null, bool $email = true): bool
    {
        if ($submission->status === 'purchased') {
            throw ValidationException::withMessages(['offer' => 'This car has already been purchased.']);
        }

        $submission->update([
            'offer_amount' => $amount,
            'offer_valid_until' => $validUntil,
            'status' => 'offer_made',
            'reviewed_at' => $submission->reviewed_at ?? now(),
            'reviewed_by' => $submission->reviewed_by ?? Auth::id(),
        ]);

        if (! $email) {
            return false;
        }
        $sent = $this->mailer->send($submission, 'seller_offer', $submission->email, new SellerOffer($submission, $message));
        if ($sent) {
            $submission->update(['offer_sent_at' => now()]);
        }

        return $sent;
    }

    /**
     * Agree the purchase: raise purchase invoice, optionally create a draft stock
     * record (with the seller's photos) and e-mail the seller their invoice.
     *
     * @param  array{amount:float,purchase_date:string,finance_settlement?:float,payment_method:string,amount_paid?:float,payment_reference?:?string,vin?:?string,mileage?:?int,notes?:?string}  $data
     */
    public function purchase(SellerSubmission $submission, array $data, bool $addToStock = true, bool $emailSeller = true): PurchaseInvoice
    {
        if ($submission->purchaseInvoice) {
            throw ValidationException::withMessages(['amount' => "Already purchased on {$submission->purchaseInvoice->reference}."]);
        }

        $invoice = DB::transaction(function () use ($submission, $data, $addToStock) {
            $mileage = $data['mileage'] ?? $submission->mileage;
            $vin = ($data['vin'] ?? null) ?: $submission->vin;

            $car = $addToStock ? $this->createStockRecord($submission, $mileage, $vin) : null;

            $invoice = PurchaseInvoice::create([
                'reference' => DocumentNumber::next('purchase'),
                'seller_submission_id' => $submission->id,
                'car_id' => $car?->id,
                'seller_name' => $submission->name,
                'seller_email' => $submission->email,
                'seller_phone' => $submission->phone,
                'seller_address' => $submission->address,
                'vehicle_description' => $submission->vehicle_title,
                'registration' => $submission->registration,
                'vin' => $vin,
                'mileage' => $mileage,
                'purchase_date' => $data['purchase_date'],
                'amount' => $data['amount'],
                'finance_settlement' => $submission->outstanding_finance ? ($data['finance_settlement'] ?? 0) : 0,
                'amount_paid' => $data['amount_paid'] ?? 0,
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'] ?? null,
                'due_on' => $data['purchase_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $submission->update([
                'status' => 'purchased',
                'vin' => $vin,
                'offer_amount' => $submission->offer_amount ?? (int) round($data['amount']),
                'reviewed_at' => $submission->reviewed_at ?? now(),
                'reviewed_by' => $submission->reviewed_by ?? Auth::id(),
            ]);

            return $invoice;
        });

        if ($emailSeller) {
            $this->sendPurchaseInvoice($invoice);
        }

        return $invoice;
    }

    public function sendPurchaseInvoice(PurchaseInvoice $invoice): bool
    {
        $about = $invoice->sellerSubmission ?? $invoice;
        $sent = $this->mailer->send($about, 'seller_purchase', $invoice->seller_email, new SellerPurchaseInvoice($invoice));
        if ($sent) {
            $invoice->update(['seller_notified_at' => now()]);
        }

        return $sent;
    }

    private function createStockRecord(SellerSubmission $s, int $mileage, ?string $vin): Car
    {
        $car = Car::create([
            'make' => $s->make, 'model' => $s->model, 'year' => $s->year,
            'price' => 0, // set the retail price once the car has been prepared
            'mileage' => $mileage, 'fuel_type' => $s->fuel_type, 'transmission' => $s->transmission,
            'registration' => $s->registration, 'vin' => $vin,
            'status' => 'draft',
            'inspection_notes' => $s->known_issues ? "Seller reported: {$s->known_issues}" : null,
        ]);

        // Copy (not move) the seller's photos so deleting either record never orphans the other.
        foreach (array_values($s->photos ?? []) as $i => $path) {
            if (Storage::disk('public')->exists($path)) {
                $copy = "cars/{$car->id}/".Str::uuid().'.'.pathinfo($path, PATHINFO_EXTENSION);
                Storage::disk('public')->copy($path, $copy);
                $car->images()->create(['path' => $copy, 'sort_order' => $i]);
            }
        }

        return $car;
    }
}
