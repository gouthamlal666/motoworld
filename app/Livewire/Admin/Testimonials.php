<?php

namespace App\Livewire\Admin;

use App\Models\Testimonial;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Reviews')]
class Testimonials extends Component
{
    public ?int $editingId = null;
    public bool $showForm = false;
    public string $name = '';
    public string $location = '';
    public string $vehicle = '';
    public bool $is_featured = false;
    public string $search = '';
    public int $rating = 5;
    public string $body = '';
    public bool $is_published = true;

    public function create(): void
    {
        $this->reset('editingId', 'name', 'location', 'vehicle', 'rating', 'body', 'is_published', 'is_featured');
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $t = Testimonial::findOrFail($id);
        $this->fill($t->only('name', 'rating', 'body', 'is_published', 'is_featured'));
        $this->location = (string) $t->location;
        $this->vehicle = (string) $t->vehicle;
        $this->editingId = $id;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:80',
            'location' => 'nullable|string|max:80',
            'vehicle' => 'nullable|string|max:120',
            'rating' => 'required|integer|min:1|max:5',
            'body' => 'required|string|max:1000',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
        ]);
        $data['location'] = $data['location'] ?: null;
        $data['vehicle'] = $data['vehicle'] ?: null;
        if ($this->editingId) {
            Testimonial::findOrFail($this->editingId)->update($data);
        } else {
            Testimonial::create($data + ['sort_order' => (int) Testimonial::max('sort_order') + 1]);
        }
        $this->showForm = false;
        $this->dispatch('toast', message: 'Testimonial saved.');
    }

    public function togglePublished(int $id): void
    {
        $t = Testimonial::findOrFail($id);
        $t->update(['is_published' => ! $t->is_published]);
    }

    public function toggleFeatured(int $id): void
    {
        $t = Testimonial::findOrFail($id);
        $t->update(['is_featured' => ! $t->is_featured]);
    }

    public function delete(int $id): void
    {
        Testimonial::findOrFail($id)->delete();
        $this->dispatch('toast', message: 'Testimonial deleted.');
    }

    public function render()
    {
        $all = Testimonial::all(['rating', 'is_published', 'is_featured']);
        $term = trim($this->search);

        return view('livewire.admin.testimonials', [
            'items' => Testimonial::when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('vehicle', 'like', "%{$term}%")->orWhere('body', 'like', "%{$term}%")->orWhere('rating', $term)))
                ->orderByDesc('is_featured')->orderBy('sort_order')->get(),
            'stats' => [
                'total' => $all->count(),
                'approved' => $all->where('is_published', true)->count(),
                'featured' => $all->where('is_featured', true)->count(),
                'average' => $all->where('is_published', true)->avg('rating') ?? 0,
            ],
        ]);
    }
}
