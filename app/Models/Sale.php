<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\URL;

class Sale extends Model
{
    public const STATUSES = ['draft' => 'Draft', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    public const PAYMENT_METHODS = ['full_amount' => 'Full amount', 'finance' => 'Finance', 'deposit_balance' => 'Deposit + balance'];
    /** Money received from the customer (part exchange and finance are deducted on the invoice itself). */
    public const PAYMENT_TYPES = ['bank_transfer' => 'Bank transfer', 'card' => 'Debit / credit card', 'cash' => 'Cash'];
    public const HANDOVER = ['collection' => 'Collection', 'delivery' => 'Delivery'];

    /** Statuses that count as revenue. */
    public const BOOKED = ['confirmed', 'completed'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'sale_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'part_exchange_allowance' => 'decimal:2',
            'finance_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'invoice_sent_at' => 'datetime',
            'handed_over_at' => 'datetime',
        ];
    }

    public function car(): BelongsTo { return $this->belongsTo(Car::class); }
    public function enquiry(): BelongsTo { return $this->belongsTo(Enquiry::class); }
    public function financeProvider(): BelongsTo { return $this->belongsTo(FinanceProvider::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function items(): HasMany { return $this->hasMany(SaleItem::class)->orderBy('id'); }
    public function payments(): HasMany { return $this->hasMany(SalePayment::class)->orderBy('paid_on')->orderBy('id'); }
    public function emails(): MorphMany { return $this->morphMany(EmailLog::class, 'emailable')->latest(); }

    public function scopeBooked(Builder $q): Builder
    {
        return $q->whereIn('status', self::BOOKED);
    }

    /* ---------- Invoice maths (all VAT-margin-scheme: no VAT shown separately) ---------- */

    public function getExtrasTotalAttribute(): float
    {
        return Money::round($this->relationLoaded('items') ? $this->items->sum('amount') : $this->items()->sum('amount'));
    }

    /** Vehicle price less discount, plus extras. */
    public function getTotalAttribute(): float
    {
        return Money::round((float) $this->sale_price - (float) $this->discount + $this->extras_total);
    }

    /** Total less part-exchange allowance and finance advance: what the customer pays us directly. */
    public function getCustomerPayableAttribute(): float
    {
        return max(0, Money::round($this->total - (float) $this->part_exchange_allowance - (float) $this->finance_amount));
    }

    public function getPaidTotalAttribute(): float
    {
        return Money::round($this->relationLoaded('payments') ? $this->payments->sum('amount') : $this->payments()->sum('amount'));
    }

    /** What the customer still owes after part-exchange, finance and payments received. */
    public function getBalanceDueAttribute(): float
    {
        return max(0, Money::round($this->customer_payable - $this->paid_total));
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->balance_due <= 0.009;
    }

    public function getCustomerAddressAttribute(): string
    {
        return collect([$this->address_line1, $this->address_line2, $this->town, $this->county, $this->postcode])->filter()->join(', ');
    }

    /** Link the customer can open from their e-mail without logging in. */
    public function publicInvoiceUrl(): string
    {
        return URL::temporarySignedRoute('documents.sale', now()->addDays(90), ['sale' => $this->id]);
    }

    /**
     * Gross profit on the vehicle: sale total less what we paid for it and
     * any reconditioning costs booked against that car.
     */
    public function getGrossProfitAttribute(): ?float
    {
        if (! $this->car_id) {
            return null;
        }
        $bought = PurchaseInvoice::where('car_id', $this->car_id)->sum('amount');
        $costs = BusinessCost::where('car_id', $this->car_id)->sum('amount');

        return $bought > 0 ? Money::round($this->total - $bought - $costs) : null;
    }
}
