<?php

namespace App\Services;

use App\Mail\SaleInvoice;
use App\Models\Car;
use App\Models\Enquiry;
use App\Models\Sale;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Owns the sale lifecycle so stock, enquiries and invoices never drift apart:
 *   draft → confirmed (car sold, enquiry converted) → completed (paid & handed over)
 *   any   → cancelled (car released back to stock if nothing else sold it)
 */
class SaleService
{
    public function __construct(private LoggedMailer $mailer) {}

    /**
     * @param  array<string,mixed>  $data   validated sale attributes
     * @param  array<int,array{description:string,amount:float|string}>  $items  invoice extras
     */
    public function save(array $data, array $items = [], ?Sale $sale = null): Sale
    {
        return DB::transaction(function () use ($data, $items, $sale) {
            if (! empty($data['car_id'])) {
                $car = Car::lockForUpdate()->findOrFail($data['car_id']);
                $this->guardCarNotSoldElsewhere($car, $sale);
                // Snapshot the vehicle unless staff typed their own description.
                $data['vehicle_description'] = ($data['vehicle_description'] ?? '') ?: $car->full_title;
                $data['registration'] = ($data['registration'] ?? '') ?: $car->registration;
                $data['vin'] = ($data['vin'] ?? '') ?: $car->vin;
                $data['mileage'] = ($data['mileage'] ?? null) ?: $car->mileage;
            }

            if ($data['payment_method'] !== 'finance') {
                $data['finance_provider_id'] = null;
                $data['finance_amount'] = 0;
            }

            if ($sale) {
                $sale->update($data);
            } else {
                $sale = Sale::create($data + [
                    'invoice_number' => DocumentNumber::next('sale'),
                    'created_by' => Auth::id(),
                ]);
            }

            $sale->items()->delete();
            foreach ($items as $item) {
                if (trim((string) ($item['description'] ?? '')) !== '' && is_numeric($item['amount'] ?? null)) {
                    $sale->items()->create(['description' => trim($item['description']), 'amount' => round((float) $item['amount'], 2)]);
                }
            }

            // A confirmed sale must keep the stock record in step if the car was swapped.
            if (in_array($sale->status, Sale::BOOKED, true)) {
                $this->markStockSold($sale);
            }

            return $sale->fresh(['items', 'payments', 'car', 'financeProvider']);
        });
    }

    public function confirm(Sale $sale): Sale
    {
        if ($sale->status === 'cancelled') {
            throw ValidationException::withMessages(['status' => 'A cancelled sale cannot be confirmed. Create a new sale instead.']);
        }

        return DB::transaction(function () use ($sale) {
            $sale->update(['status' => 'confirmed', 'confirmed_at' => $sale->confirmed_at ?? now()]);
            $this->markStockSold($sale);

            return $sale;
        });
    }

    /** Paid in full and the car has left the forecourt. */
    public function complete(Sale $sale): Sale
    {
        if (! $sale->is_paid) {
            throw ValidationException::withMessages(['status' => 'Record the outstanding balance of £'.number_format($sale->balance_due, 2).' before completing this sale.']);
        }

        return DB::transaction(function () use ($sale) {
            $sale->update([
                'status' => 'completed',
                'confirmed_at' => $sale->confirmed_at ?? now(),
                'handed_over_at' => $sale->handed_over_at ?? now(),
            ]);
            $this->markStockSold($sale);

            return $sale;
        });
    }

    public function cancel(Sale $sale): Sale
    {
        return DB::transaction(function () use ($sale) {
            $sale->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            $car = $sale->car;
            $stillSold = $car && Sale::booked()->where('car_id', $car->id)->whereKeyNot($sale->id)->exists();
            if ($car && $car->status === 'sold' && ! $stillSold) {
                $car->update(['status' => 'available']);
            }
            if ($sale->enquiry && $sale->enquiry->status === 'converted') {
                $sale->enquiry->update(['status' => 'contacted']);
            }

            return $sale;
        });
    }

    public function addPayment(Sale $sale, float $amount, string $method, string $paidOn, ?string $reference = null): void
    {
        $sale->payments()->create(['amount' => round($amount, 2), 'method' => $method, 'paid_on' => $paidOn, 'reference' => $reference ?: null]);
    }

    public function sendInvoice(Sale $sale): bool
    {
        $sale->loadMissing('items', 'payments', 'financeProvider');
        $sent = $this->mailer->send($sale, 'sale_invoice', $sale->customer_email, new SaleInvoice($sale));
        if ($sent) {
            $sale->update(['invoice_sent_at' => now()]);
        }

        return $sent;
    }

    /** Pre-fill a new sale from a buyer enquiry ("Convert to sale"). */
    public function draftFromEnquiry(Enquiry $enquiry): array
    {
        $car = $enquiry->car;

        return [
            'car_id' => $car?->id,
            'enquiry_id' => $enquiry->id,
            'customer_name' => $enquiry->name,
            'customer_email' => $enquiry->email,
            'customer_phone' => $enquiry->phone,
            'address_line1' => $enquiry->address_line1,
            'address_line2' => $enquiry->address_line2,
            'town' => $enquiry->town,
            'county' => $enquiry->county,
            'postcode' => $enquiry->postcode,
            'sale_price' => $car?->price,
            'payment_method' => $enquiry->finance_interest === 'Interested in finance' ? 'finance' : 'full_amount',
        ];
    }

    private function markStockSold(Sale $sale): void
    {
        if ($sale->car && $sale->car->status !== 'sold') {
            $sale->car->update(['status' => 'sold']);
        }
        if ($sale->enquiry && ! in_array($sale->enquiry->status, ['converted'], true)) {
            $sale->enquiry->update(['status' => 'converted', 'reviewed_at' => $sale->enquiry->reviewed_at ?? now()]);
        }
    }

    private function guardCarNotSoldElsewhere(Car $car, ?Sale $sale): void
    {
        $other = Sale::booked()->where('car_id', $car->id)->when($sale, fn ($q) => $q->whereKeyNot($sale->id))->first();
        if ($other) {
            throw ValidationException::withMessages(['car_id' => "This car is already on sale {$other->invoice_number}. Cancel that sale first."]);
        }
    }
}
