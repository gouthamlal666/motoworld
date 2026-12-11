<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'is_featured' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Car::flushShowcaseCache());
        static::deleted(fn () => Car::flushShowcaseCache());
    }
}
