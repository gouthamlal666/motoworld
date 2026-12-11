<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class VehicleRequest extends Model
{
    public const STATUSES = ['new' => 'New', 'searching' => 'Searching', 'matched' => 'Matched', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    public const PRIORITIES = ['normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'];
    public const OPEN = ['new', 'searching', 'matched'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['follow_up_on' => 'date', 'completed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (VehicleRequest $r) {
            if ($r->isDirty('status')) {
                $r->completed_at = $r->status === 'completed' ? ($r->completed_at ?? now()) : null;
                $r->cancelled_at = $r->status === 'cancelled' ? ($r->cancelled_at ?? now()) : null;
            }
        });
    }

    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function matchedCar(): BelongsTo { return $this->belongsTo(Car::class, 'matched_car_id'); }
    public function emails(): MorphMany { return $this->morphMany(EmailLog::class, 'emailable')->latest(); }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', self::OPEN);
    }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->open()->whereNotNull('follow_up_on')->whereDate('follow_up_on', '<', today());
    }

    public function getIsOverdueAttribute(): bool
    {
        return in_array($this->status, self::OPEN) && $this->follow_up_on?->isBefore(today());
    }

    public function getVehicleLabelAttribute(): string
    {
        return trim($this->make.' '.$this->model);
    }

    public function getBudgetLabelAttribute(): string
    {
        return match (true) {
            $this->budget_min && $this->budget_max => '£'.number_format($this->budget_min).' – £'.number_format($this->budget_max),
            (bool) $this->budget_max => 'Up to £'.number_format($this->budget_max),
            (bool) $this->budget_min => 'From £'.number_format($this->budget_min),
            default => 'Not specified',
        };
    }

    /** Stock cars that satisfy this request, best first. */
    public function matchingCars(int $limit = 6): Collection
    {
        return Car::forSale()->with('primaryImage')
            ->where('make', 'like', $this->make)
            ->when($this->model, fn ($q) => $q->where('model', 'like', "%{$this->model}%"))
            ->when($this->year_from, fn ($q) => $q->where('year', '>=', $this->year_from))
            ->when($this->year_to, fn ($q) => $q->where('year', '<=', $this->year_to))
            ->when($this->max_mileage, fn ($q) => $q->where('mileage', '<=', $this->max_mileage))
            // allow 10% headroom over budget — customers often stretch for the right car
            ->when($this->budget_max, fn ($q) => $q->where('price', '<=', $this->budget_max * 1.1))
            ->when($this->fuel_type, fn ($q) => $q->where('fuel_type', $this->fuel_type))
            ->when($this->transmission, fn ($q) => $q->where('transmission', $this->transmission))
            ->orderBy('price')->limit($limit)->get();
    }
}
