<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Enquiry extends Model
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'converted' => 'Sold', 'closed' => 'Closed'];
    public const CALL_TIMES = ['Any time', 'Morning (9–12)', 'Afternoon (12–5)', 'Evening (5–8)'];
    public const FINANCE_OPTIONS = ['Not interested', 'Interested in finance', 'Need more information', 'Paying cash'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class)->latestOfMany();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function emails(): MorphMany
    {
        return $this->morphMany(EmailLog::class, 'emailable')->latest();
    }

    public function getAddressAttribute(): string
    {
        return collect([$this->address_line1, $this->address_line2, $this->town, $this->county, $this->postcode])->filter()->join(', ');
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }
}
