<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    public const TYPES = [
        'trade' => 'Trade / dealer',
        'auction' => 'Auction house',
        'garage' => 'Garage / repairs',
        'services' => 'Services (valet, transport…)',
        'private' => 'Private seller',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function costs(): HasMany
    {
        return $this->hasMany(BusinessCost::class);
    }
}
