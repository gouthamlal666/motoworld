<?php

namespace App\Livewire;

use App\Models\Car;
use Livewire\Component;

class CarShow extends Component
{
    public Car $car;

    public function mount(Car $car): void
    {
        abort_if($car->status === 'draft', 404);
        $this->car = $car->load('images');

        $key = "viewed_car_{$car->id}";
        if (! session()->has($key)) {
            $car->increment('views');
            session()->put($key, true);
        }
    }

    public function render()
    {
        $car = $this->car;
        $similar = Car::forSale()->whereKeyNot($car->id)
            ->with('primaryImage')->withCount('images')
            ->orderByRaw('(make = ?) desc, (body_type = ?) desc, abs(cast(price as signed) - ?) asc', [$car->make, $car->body_type, $car->price])
            ->limit(3)->get();

        return view('livewire.car-show', compact('similar'))
            ->layout('components.layouts.app', [
                'title' => "{$car->full_title} for sale – {$car->price_formatted}",
                'description' => "{$car->year} {$car->make} {$car->model} {$car->variant}: {$car->mileage_formatted}, {$car->fuel_type}, {$car->transmission}. {$car->price_formatted} at Motoworld, Chelmsford. HPI checked with a ".config('motoworld.warranty_days').'-day warranty.',
                'image' => $car->cover_url,
            ]);
    }
}
