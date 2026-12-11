<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\URL;

class PurchaseInvoice extends Model
{
    public const PAYMENT_STATUSES = ['unpaid' => 'Unpaid', 'part_paid' => 'Part paid', 'paid' => 'Paid'];
    public const PAYMENT_METHODS = ['bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'card' => 'Card', 'cheque' => 'Cheque', 'part_exchange' => 'Part exchange'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'paid_on' => 'date',
            'due_on' => 'date',
            'amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'finance_settlement' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'seller_notified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Keep payment status in step with what has actually been paid.
        static::saving(function (PurchaseInvoice $invoice) {
            $payable = (float) $invoice->amount;
            $paid = (float) $invoice->amount_paid;
            $invoice->payment_status = match (true) {
                $paid <= 0 => 'unpaid',
                $paid + 0.009 < $payable => 'part_paid',
                default => 'paid',
            };
            if ($invoice->payment_status === 'paid' && ! $invoice->paid_on) {
                $invoice->paid_on = now();
            }
            if ($invoice->payment_status !== 'paid') {
                $invoice->paid_on = null;
            }
        });
    }

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function sellerSubmission(): BelongsTo { return $this->belongsTo(SellerSubmission::class); }
    public function car(): BelongsTo { return $this->belongsTo(Car::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function emails(): MorphMany { return $this->morphMany(EmailLog::class, 'emailable')->latest(); }

    /** Amount that goes to the seller after settling any outstanding finance. */
    public function getNetToSellerAttribute(): float
    {
        return max(0, Money::round((float) $this->amount - (float) $this->finance_settlement));
    }

    public function getBalanceAttribute(): float
    {
        return max(0, Money::round((float) $this->amount - (float) $this->amount_paid));
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->payment_status !== 'paid' && $this->due_on && $this->due_on->isPast();
    }

    public function publicUrl(): string
    {
        return URL::temporarySignedRoute('documents.purchase', now()->addDays(90), ['purchaseInvoice' => $this->id]);
    }
}
