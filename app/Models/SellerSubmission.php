<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

class SellerSubmission extends Model
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'offer_made' => 'Offer made', 'purchased' => 'Purchased', 'declined' => 'Declined'];
    public const CONTACT_PREFERENCES = ['phone' => 'Phone call', 'email' => 'Email', 'text' => 'Text message'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'outstanding_finance' => 'boolean',
            'terms_accepted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'offer_valid_until' => 'date',
            'offer_sent_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function purchaseInvoice(): HasOne
    {
        return $this->hasOne(PurchaseInvoice::class)->latestOfMany();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function emails(): MorphMany
    {
        return $this->morphMany(EmailLog::class, 'emailable')->latest();
    }

    public function getVehicleTitleAttribute(): string
    {
        return trim("{$this->year} {$this->make} {$this->model}");
    }

    public function getAddressAttribute(): string
    {
        return collect([$this->address_line1, $this->address_line2, $this->town, $this->county, $this->postcode])->filter()->join(', ');
    }

    /** Confirmed = we have agreed to buy (live site's "Confirmed" column). */
    public function getIsConfirmedAttribute(): bool
    {
        return $this->status === 'purchased';
    }

    public function getPhotoUrlsAttribute(): array
    {
        return collect($this->photos ?? [])->map(fn ($p) => Storage::disk('public')->url($p))->all();
    }
}
