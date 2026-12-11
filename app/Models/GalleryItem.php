<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GalleryItem extends Model
{
    public const TYPES = ['image' => 'Photo', 'video' => 'Video'];

    /** Suggested categories (admins can type their own). */
    public const SUGGESTED_CATEGORIES = ['Showroom', 'Happy customers', 'Handovers', 'Workshop', 'Events'];

    protected $fillable = ['type', 'title', 'caption', 'category', 'path', 'thumb_path', 'poster_path', 'video_url',
        'width', 'height', 'car_id', 'sort_order', 'is_published', 'is_featured', 'created_by'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'is_featured' => 'boolean', 'width' => 'integer', 'height' => 'integer'];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderByDesc('id');
    }

    /* ---------------------------------------------------------------- URLs */

    private static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : Storage::disk('public')->url($path);
    }

    /** Full-size image, or the uploaded video file. */
    public function getUrlAttribute(): ?string
    {
        return self::url($this->path);
    }

    /** Small image for grids: thumbnail → full image → video poster. */
    public function getThumbUrlAttribute(): ?string
    {
        return $this->type === 'image' ? (self::url($this->thumb_path) ?? $this->url) : $this->poster_url;
    }

    public function getPosterUrlAttribute(): ?string
    {
        if ($this->poster_path) {
            return self::url($this->poster_path);
        }
        if (($v = $this->video) && $v['provider'] === 'youtube') {
            return "https://i.ytimg.com/vi/{$v['id']}/hqdefault.jpg";
        }

        return null;
    }

    /** Parsed YouTube / Vimeo link, or null for uploaded videos. */
    public function getVideoAttribute(): ?array
    {
        return self::parseVideoUrl($this->video_url);
    }

    public function getEmbedUrlAttribute(): ?string
    {
        $v = $this->video;

        return match ($v['provider'] ?? null) {
            'youtube' => "https://www.youtube-nocookie.com/embed/{$v['id']}?autoplay=1&rel=0&modestbranding=1&playsinline=1",
            'vimeo' => "https://player.vimeo.com/video/{$v['id']}?autoplay=1&dnt=1",
            default => null,
        };
    }

    public function getIsPortraitAttribute(): bool
    {
        return $this->width && $this->height && $this->height > $this->width;
    }

    /** @return array{provider:string,id:string}|null */
    public static function parseVideoUrl(?string $url): ?array
    {
        if (! $url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return ['provider' => 'youtube', 'id' => $m[1]];
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d{6,12})~', $url, $m)) {
            return ['provider' => 'vimeo', 'id' => $m[1]];
        }

        return null;
    }

    /** Payload for the public lightbox. */
    public function toLightbox(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'caption' => $this->caption,
            'category' => $this->category,
            'src' => $this->url,
            'thumb' => $this->thumb_url,
            'poster' => $this->poster_url,
            'embed' => $this->embed_url,
            'car' => $this->car && $this->car->status !== 'draft' ? ['title' => $this->car->full_title, 'url' => route('cars.show', $this->car)] : null,
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (GalleryItem $item) {
            $local = array_filter([$item->path, $item->thumb_path, $item->poster_path], fn ($p) => $p && ! Str::startsWith($p, ['http://', 'https://']));
            if ($local) {
                Storage::disk('public')->delete($local);
            }
        });
    }
}
