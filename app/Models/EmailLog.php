<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class EmailLog extends Model
{
    public const TYPES = [
        'seller_acknowledgement' => 'Submission received',
        'seller_offer' => 'Offer',
        'seller_purchase' => 'Purchase invoice',
        'sale_invoice' => 'Sales invoice',
        'enquiry_acknowledgement' => 'Enquiry received',
        'vehicle_match' => 'Vehicle match',
    ];

    protected $guarded = ['id'];

    public function emailable(): MorphTo { return $this->morphTo(); }
    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sent_by'); }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
