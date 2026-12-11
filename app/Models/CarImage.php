<?php

namespace App\Models;

use App\Support\Img;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CarImage extends Model
{
    protected $guarded = ['id'];

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function getUrlAttribute(): string
    {
        return Str::startsWith($this->path, ['http://', 'https://'])
            ? $this->path
            : Storage::disk('public')->url($this->path);
    }

    /** Small version for cards, thumbnails and admin lists (~720px). */
    public function getThumbUrlAttribute(): string
    {
        return $this->thumb_path
            ? Storage::disk('public')->url($this->thumb_path)
            : Img::url($this->url, 720);
    }

    protected static function booted(): void
    {
        static::saved(fn () => Car::flushShowcaseCache());
        static::deleted(function (CarImage $image) {
            if (! Str::startsWith($image->path, ['http://', 'https://'])) {
                Storage::disk('public')->delete(array_filter([$image->path, $image->thumb_path]));
            }
            Car::flushShowcaseCache();
        });
    }
}
