<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class BusinessCost extends Model
{
    /** Categories marked `true` are vehicle reconditioning costs (counted against a car's margin). */
    public const CATEGORIES = [
        'preparation' => ['Preparation & valet', true],
        'repairs' => ['Mechanical repairs', true],
        'bodywork' => ['Bodywork & paint', true],
        'mot_service' => ['MOT & servicing', true],
        'tyres' => ['Tyres', true],
        'transport' => ['Transport & delivery', true],
        'auction_fees' => ['Auction & buyer fees', true],
        'vehicle_checks' => ['HPI / history checks', true],
        'advertising' => ['Advertising & marketing', false],
        'warranty' => ['Warranty premiums', false],
        'rent' => ['Rent & premises', false],
        'utilities' => ['Utilities', false],
        'insurance' => ['Trade insurance', false],
        'wages' => ['Wages', false],
        'software' => ['Software & subscriptions', false],
        'fuel' => ['Fuel', false],
        'other' => ['Other', false],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['incurred_on' => 'date', 'amount' => 'decimal:2', 'vat_amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::deleted(function (BusinessCost $cost) {
            if ($cost->receipt_path) {
                Storage::disk('local')->delete($cost->receipt_path);
            }
        });
    }

    public static function categoryOptions(): array
    {
        return collect(self::CATEGORIES)->map(fn ($c) => $c[0])->all();
    }

    public function car(): BelongsTo { return $this->belongsTo(Car::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category][0] ?? ucfirst($this->category);
    }

    public function getGrossAttribute(): float
    {
        return round((float) $this->amount + (float) $this->vat_amount, 2);
    }
}
