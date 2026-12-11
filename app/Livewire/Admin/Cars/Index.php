<?php

namespace App\Livewire\Admin\Cars;

use App\Models\Car;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Cars')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $search = '';
    #[Url(except: '')] public string $status = '';
    #[Url(except: 'newest')] public string $sort = 'newest';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function setStatus(int $id, string $status): void
    {
        validator(['status' => $status], ['status' => Rule::in(array_keys(Car::STATUSES))])->validate();
        Car::findOrFail($id)->update(['status' => $status]);
        $this->dispatch('toast', message: 'Status updated to '.Car::STATUSES[$status].'.');
    }

    public function toggleFeatured(int $id): void
    {
        $car = Car::findOrFail($id);
        $car->update(['is_featured' => ! $car->is_featured]);
    }

    public function delete(int $id): void
    {
        $car = Car::with('images')->findOrFail($id);
        $car->images->each->delete();
        $car->delete();
        $this->dispatch('toast', message: 'Car deleted.');
    }

    public function render()
    {
        $cars = Car::with('primaryImage')->withCount(['images', 'enquiries'])
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('make', 'like', "%{$this->search}%")->orWhere('model', 'like', "%{$this->search}%")->orWhere('registration', 'like', "%{$this->search}%")->orWhere('variant', 'like', "%{$this->search}%")))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->sort === 'newest', fn ($q) => $q->latest())
            ->when($this->sort === 'oldest', fn ($q) => $q->oldest())
            ->when($this->sort === 'price_desc', fn ($q) => $q->orderByDesc('price'))
            ->when($this->sort === 'price_asc', fn ($q) => $q->orderBy('price'))
            ->when($this->sort === 'views', fn ($q) => $q->orderByDesc('views'))
            ->paginate(15);

        $counts = Car::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

        return view('livewire.admin.cars.index', compact('cars', 'counts'));
    }
}
