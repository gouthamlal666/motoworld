<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Car extends Model
{
    public const FUELS = ['Diesel', 'Hybrid', 'Petrol', 'Plug-in Hybrid', 'Electric'];

    public const TRANSMISSIONS = ['Manual', 'Automatic'];

    public const BODY_TYPES = ['Hatchback', 'Saloon', 'Estate', 'SUV', 'Coupe', 'Convertible', 'MPV', 'Pickup'];

    public const STATUSES = ['available' => 'Available', 'reserved' => 'Reserved', 'sold' => 'Sold', 'draft' => 'Draft'];

    public const SERVICE_HISTORY = ['Full', 'Partial', 'None'];

    public const FEATURES = [
        'Comfort' => ['Air Conditioning', 'Climate Control', 'Heated Seats', 'Leather Seats', 'Electric Seats', 'Cruise Control', 'Adaptive Cruise Control', 'Keyless Entry', 'Push Button Start', 'Panoramic Roof', 'Sunroof', 'Electric Windows', 'Heated Steering Wheel'],
        'Tech' => ['Sat Nav', 'Bluetooth', 'Apple CarPlay', 'Android Auto', 'DAB Radio', 'USB Ports', 'Wireless Charging', 'Premium Sound System', 'Digital Dashboard', 'Head-up Display'],
        'Safety & Driving' => ['Parking Sensors', 'Reversing Camera', '360 Camera', 'Lane Assist', 'Blind Spot Monitor', 'Isofix', 'Auto Headlights', 'Auto Wipers', 'LED Headlights', 'Hill Start Assist', 'Start/Stop'],
        'Exterior' => ['Alloy Wheels', 'Tow Bar', 'Privacy Glass', 'Roof Rails', 'Electric Mirrors'],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'mot_expiry' => 'date',
            'sold_at' => 'datetime',
            'ulez_compliant' => 'boolean',
            'imported' => 'boolean',
            'hpi_clear' => 'boolean',
            'logbook' => 'boolean',
            'is_featured' => 'boolean',
            'engine_size' => 'decimal:1',
            'mpg' => 'decimal:1',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flushShowcaseCache());
        static::deleted(fn () => static::flushShowcaseCache());
        static::saving(function (Car $car) {
            if (! $car->slug || $car->isDirty(['make', 'model', 'year'])) {
                $base = Str::slug("{$car->year} {$car->make} {$car->model}");
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $car->id ?? 0)->exists()) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }
                $car->slug = $slug;
            }
            if ($car->isDirty('status')) {
                $car->sold_at = $car->status === 'sold' ? ($car->sold_at ?? now()) : null;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function images(): HasMany
    {
        return $this->hasMany(CarImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(CarImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function costs(): HasMany
    {
        return $this->hasMany(BusinessCost::class);
    }

    public function getDaysInStockAttribute(): int
    {
        return (int) $this->created_at->diffInDays($this->sold_at ?? now());
    }

    public function scopeForSale(Builder $q): Builder
    {
        return $q->whereIn('status', ['available', 'reserved']);
    }

    public function getTitleAttribute(): string
    {
        return trim("{$this->make} {$this->model}");
    }

    public function getFullTitleAttribute(): string
    {
        return trim("{$this->year} {$this->make} {$this->model} {$this->variant}");
    }

    public function getPriceFormattedAttribute(): string
    {
        return '£'.number_format($this->price);
    }

    public function getMileageFormattedAttribute(): string
    {
        return number_format($this->mileage).' mi';
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->primaryImage?->url;
    }

    /** Small cover for cards and lists. */
    public function getCoverThumbUrlAttribute(): ?string
    {
        return $this->primaryImage?->thumb_url;
    }

    /** Homepage stock showcase + filter facets are cached; clear them whenever stock changes. */
    public static function flushShowcaseCache(): void
    {
        Cache::forget('home:showcase');
        Cache::forget('home:facets');
    }

    public function getVideoEmbedUrlAttribute(): ?string
    {
        if (! $this->video_url) {
            return null;
        }
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $this->video_url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }

        return null;
    }
}
