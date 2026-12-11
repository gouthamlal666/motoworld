<?php

namespace App\Livewire\Admin;

use App\Models\Enquiry;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Buyer enquiries')]
class Enquiries extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $status = '';
    #[Url(except: '')] public string $search = '';
    #[Url(as: 'id')] public ?int $selectedId = null;
    public string $notes = '';

    public function mount(): void
    {
        if ($this->selectedId) {
            $this->notes = (string) Enquiry::find($this->selectedId)?->admin_notes;
        }
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }

    public function select(int $id): void
    {
        $this->selectedId = $id;
        $this->notes = (string) Enquiry::findOrFail($id)->admin_notes;
    }

    public function setStatus(string $status): void
    {
        validator(compact('status'), ['status' => Rule::in(array_keys(Enquiry::STATUSES))])->validate();
        $e = Enquiry::findOrFail($this->selectedId);
        $e->update(['status' => $status, 'reviewed_at' => $e->reviewed_at ?? now(), 'reviewed_by' => $e->reviewed_by ?? auth()->id()]);
        cache()->forget('admin.nav.badges');
        $this->dispatch('toast', message: 'Marked as '.Enquiry::STATUSES[$status].'.');
    }

    public function markReviewed(): void
    {
        Enquiry::findOrFail($this->selectedId)->update(['reviewed_at' => now(), 'reviewed_by' => auth()->id()]);
        $this->dispatch('toast', message: 'Marked as reviewed.');
    }

    public function saveNotes(): void
    {
        $this->validate(['notes' => 'nullable|string|max:5000']);
        Enquiry::findOrFail($this->selectedId)->update(['admin_notes' => $this->notes ?: null]);
        $this->dispatch('toast', message: 'Notes saved.');
    }

    public function delete(): void
    {
        Enquiry::findOrFail($this->selectedId)->delete();
        $this->selectedId = null;
        $this->dispatch('toast', message: 'Enquiry deleted.');
    }

    public function render()
    {
        $term = trim($this->search);
        $enquiries = Enquiry::with(['car.primaryImage', 'sale'])
            ->when($this->status === 'pending', fn ($q) => $q->whereIn('status', ['new', 'contacted']))
            ->when($this->status && $this->status !== 'pending', fn ($q) => $q->where('status', $this->status))
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")
                ->orWhereHas('car', fn ($c) => $c->where('make', 'like', "%{$term}%")->orWhere('model', 'like', "%{$term}%"))))
            ->latest()->paginate(20);

        $selected = $this->selectedId ? Enquiry::with(['car.primaryImage', 'sale', 'reviewer', 'emails'])->find($this->selectedId) : null;
        $all = Enquiry::all(['status', 'reviewed_at']);

        return view('livewire.admin.enquiries', [
            'enquiries' => $enquiries,
            'selected' => $selected,
            'counts' => $all->countBy('status')->put('pending', $all->whereIn('status', ['new', 'contacted'])->count())->put('', $all->count()),
            'stats' => [
                'total' => $all->count(),
                'reviewed' => $all->whereNotNull('reviewed_at')->count(),
                'converted' => $all->where('status', 'converted')->count(),
                'pending' => $all->whereIn('status', ['new', 'contacted'])->count(),
            ],
        ]);
    }
}
