<?php

namespace App\Console\Commands;

use App\Models\CarImage;
use App\Support\ImageProcessor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('images:optimize')]
#[Description('Convert car photos uploaded before optimisation into a 1600px WebP + 720px thumbnail')]
class OptimizeCarImages extends Command
{
    public function handle(): int
    {
        $disk = Storage::disk('public');
        $images = CarImage::whereNull('thumb_path')
            ->where('path', 'not like', 'http%')
            ->get();

        if ($images->isEmpty()) {
            $this->info('All uploaded car photos are already optimised.');

            return self::SUCCESS;
        }

        $saved = 0;
        foreach ($images as $image) {
            if (! $disk->exists($image->path)) {
                $this->warn("Missing file, skipped: {$image->path}");

                continue;
            }
            try {
                $before = $disk->size($image->path);
                $new = ImageProcessor::storeFromPath($disk->path($image->path), 'cars/'.$image->car_id, 1600, 720);
                $old = $image->path;
                $image->update(['path' => $new['path'], 'thumb_path' => $new['thumb_path']]);
                $disk->delete($old);
                $saved += $before - $disk->size($new['path']);
                $this->line("Optimised {$old}");
            } catch (Throwable $e) {
                $this->warn("Could not optimise {$image->path}: {$e->getMessage()}");
            }
        }

        $this->info(sprintf('Done. %d photo(s), %.1f MB saved.', $images->count(), $saved / 1048576));

        return self::SUCCESS;
    }
}
