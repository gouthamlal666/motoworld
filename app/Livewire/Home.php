<?php

namespace App\Livewire;

use App\Models\Car;
use App\Models\CarImage;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Home extends Component
{
    use WithPagination;

    public const PRICE_CEILING = 50000;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $make = '';

    #[Url(except: '')]
    public string $fuel = '';

    #[Url(except: '')]
    public string $transmission = '';

    #[Url(except: '')]
    public string $body = '';

    #[Url(as: 'year_from', except: '')]
    public string $yearFrom = '';

    #[Url(as: 'year_to', except: '')]
    public string $yearTo = '';

    #[Url(as: 'price_min', except: 0)]
    public int $priceMin = 0;

    #[Url(as: 'price_max', except: self::PRICE_CEILING)]
    public int $priceMax = self::PRICE_CEILING;

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    public function updated($property): void
    {
        if ($property !== 'paginators') {
            $this->resetPage();
        }
    }

    public function setPrice(int $min, int $max): void
    {
        $this->priceMin = max(0, min($min, $max));
        $this->priceMax = min(self::PRICE_CEILING, max($min, $max));
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('q', 'make', 'fuel', 'transmission', 'body', 'yearFrom', 'yearTo', 'priceMin', 'priceMax', 'sort');
        $this->resetPage();
    }

    #[Computed]
    public function activeFilterCount(): int
    {
        return collect([$this->q, $this->make, $this->fuel, $this->transmission, $this->body, $this->yearFrom, $this->yearTo])->filter()->count()
            + (($this->priceMin > 0 || $this->priceMax < self::PRICE_CEILING) ? 1 : 0);
    }

    #[Computed]
    public function facets(): array
    {
        // Cached (cleared automatically whenever a car changes) — saves 3 grouped queries per request.
        // Only plain arrays go into the cache: Laravel refuses to unserialize objects
        // (config cache.serializable_classes = false).
        $facets = Cache::remember('home:facets', 600, function () {
            $stock = Car::forSale();

            return [
                'makes' => (clone $stock)->selectRaw('make, count(*) as total')->groupBy('make')->orderBy('make')->pluck('total', 'make')->all(),
                'fuels' => (clone $stock)->selectRaw('fuel_type, count(*) as total')->groupBy('fuel_type')->orderBy('fuel_type')->pluck('total', 'fuel_type')->all(),
                'bodies' => (clone $stock)->whereNotNull('body_type')->selectRaw('body_type, count(*) as total')->groupBy('body_type')->orderBy('body_type')->pluck('total', 'body_type')->all(),
            ];
        });

        return array_map(collect(...), $facets) + ['years' => range((int) date('Y'), 2004)];
    }

    public function render()
    {
        $cars = Car::forSale()
            ->with('primaryImage')->withCount('images')
            ->when($this->q, function ($query) {
                foreach (preg_split('/\s+/', trim($this->q)) as $term) {
                    $query->where(fn ($w) => $w->where('make', 'like', "%{$term}%")
                        ->orWhere('model', 'like', "%{$term}%")
                        ->orWhere('variant', 'like', "%{$term}%")
                        ->orWhere('colour', 'like', "%{$term}%"));
                }
            })
            ->when($this->make, fn ($q) => $q->where('make', $this->make))
            ->when($this->fuel, fn ($q) => $q->where('fuel_type', $this->fuel))
            ->when($this->transmission, fn ($q) => $q->where('transmission', $this->transmission))
            ->when($this->body, fn ($q) => $q->where('body_type', $this->body))
            ->when($this->yearFrom, fn ($q) => $q->where('year', '>=', (int) $this->yearFrom))
            ->when($this->yearTo, fn ($q) => $q->where('year', '<=', (int) $this->yearTo))
            ->when($this->priceMin > 0, fn ($q) => $q->where('price', '>=', $this->priceMin))
            ->when($this->priceMax < self::PRICE_CEILING, fn ($q) => $q->where('price', '<=', $this->priceMax))
            ->orderByRaw("CASE status WHEN 'available' THEN 0 WHEN 'reserved' THEN 1 WHEN 'sold' THEN 2 ELSE 3 END")
            ->when($this->sort === 'price_asc', fn ($q) => $q->orderBy('price'))
            ->when($this->sort === 'price_desc', fn ($q) => $q->orderByDesc('price'))
            ->when($this->sort === 'mileage', fn ($q) => $q->orderBy('mileage'))
            ->when($this->sort === 'year', fn ($q) => $q->orderByDesc('year'))
            ->when($this->sort === 'newest', fn ($q) => $q->orderByDesc('is_featured')->latest())
            ->paginate(12);

        // Hero slides, stock count and reviews rarely change: one cache read instead of 5 queries.
        // Cleared automatically when a car, photo or testimonial is saved or deleted.
        // Stored as raw rows (objects can't be unserialized from the cache) and turned back into models here.
        $showcase = Cache::remember('home:showcase', 600, fn () => [
            'inStock' => Car::forSale()->count(),
            'heroCars' => Car::forSale()->has('images')->with('primaryImage')->orderByDesc('is_featured')->latest()->limit(5)->get()
                ->map(fn (Car $car) => ['car' => $car->getAttributes(), 'image' => $car->primaryImage?->getAttributes()])->all(),
            'testimonials' => Testimonial::where('is_published', true)->orderBy('sort_order')->get()->map->getAttributes()->all(),
        ]);

        $heroCars = Car::hydrate(array_column($showcase['heroCars'], 'car'))->each(function (Car $car, int $i) use ($showcase) {
            $image = $showcase['heroCars'][$i]['image'];
            $car->setRelation('primaryImage', $image ? (new CarImage)->newFromBuilder($image) : null);
        });

        return view('livewire.home', [
            'cars' => $cars,
            'inStock' => $showcase['inStock'],
            'heroCars' => $heroCars,
            'testimonials' => Testimonial::hydrate($showcase['testimonials']),
        ])->layout('components.layouts.app', [
            'title' => null,
        ]);
    }
}
