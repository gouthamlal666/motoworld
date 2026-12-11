<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use Illuminate\Database\Seeder;

/** Demo gallery using hotlinked stock photos — replace via Admin → Gallery. Skips if the gallery has content. */
class GallerySeeder extends Seeder
{
    public function run(): void
    {
        if (GalleryItem::exists()) {
            return;
        }

        $photos = [
            ['1503376780353-7e6692767b70', 'On the forecourt', 'Showroom', true],
            ['1552519507-da3b142c6e3d', 'Freshly valeted', 'Showroom', false],
            ['1580273916550-e323be2ae537', 'Ready for collection', 'Handovers', false],
            ['1617531653332-bd46c24f2068', 'Detail check', 'Workshop', false],
            ['1606664515524-ed2f786a0bd6', 'Evening line-up', 'Showroom', false],
            ['1549317661-bd32c8ce0db2', 'Keys handed over', 'Happy customers', true],
            ['1541899481282-d53bffe3c35d', 'Road test', 'Workshop', false],
            ['1502877338535-766e1452684a', 'Weekend arrivals', 'Showroom', false],
            ['1533473359331-0135ef1b58bf', 'Interior prep', 'Workshop', false],
            ['1525609004556-c46c7d6cf023', 'Delivered to Kent', 'Happy customers', false],
            ['1542362567-b07e54358753', 'Classic in for sale', 'Showroom', false],
            ['1511919884226-fd3cad34687c', 'Spotless finish', 'Workshop', false],
        ];

        foreach ($photos as $i => [$id, $title, $cat, $featured]) {
            $base = "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&q=75";
            GalleryItem::create([
                'type' => 'image', 'title' => $title, 'category' => $cat, 'sort_order' => $i, 'is_featured' => $featured,
                'path' => $base.'&w=2000', 'thumb_path' => $base.'&w=720', 'width' => 2000, 'height' => 1333,
            ]);
        }
    }
}
