<?php

namespace App\Livewire\Admin;

use App\Models\FinanceProvider;
use App\Models\Sale;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Finance providers')]
class FinanceProviders extends Component
{
    #[Url(except: '')] public string $search = '';

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    private function blank(): array
    {
        return ['name' => '', 'contact_name' => '', 'phone' => '', 'email' => '', 'website' => '', 'commission_rate' => '', 'notes' => '', 'is_active' => true];
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = $this->blank();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $p = FinanceProvider::findOrFail($id);
        $this->editingId = $id;
        $this->form = collect($this->blank())->mapWithKeys(fn ($v, $k) => [$k => is_bool($v) ? (bool) $p->{$k} : (string) $p->{$k}])->all();
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => 'required|string|max:120',
            'form.contact_name' => 'nullable|string|max:100',
            'form.phone' => 'nullable|string|max:30',
            'form.email' => 'nullable|email:rfc|max:150',
            'form.website' => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/)?[\w.-]+\.[a-z]{2,}(\/\S*)?$/i'],
            'form.commission_rate' => 'nullable|numeric|min:0|max:100',
            'form.notes' => 'nullable|string|max:2000',
            'form.is_active' => 'boolean',
        ], ['form.website.regex' => 'Enter a valid website, e.g. zuto.com'], ['form.name' => 'name'])['form'];
        $data = collect($data)->map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v)->all();

        $this->editingId ? FinanceProvider::findOrFail($this->editingId)->update($data) : FinanceProvider::create($data);
        $this->showForm = false;
        $this->dispatch('toast', message: 'Finance provider saved.');
    }

    public function delete(int $id): void
    {
        $p = FinanceProvider::withCount('sales')->findOrFail($id);
        if ($p->sales_count) {
            $p->update(['is_active' => false]);
            $this->dispatch('toast', message: 'Provider is linked to sales, so it was archived instead of deleted.');

            return;
        }
        $p->delete();
        $this->dispatch('toast', message: 'Finance provider deleted.');
    }

    public function render()
    {
        $term = trim($this->search);
        $providers = FinanceProvider::withCount(['sales' => fn ($q) => $q->booked()])->withSum(['sales' => fn ($q) => $q->booked()], 'finance_amount')
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('website', 'like', "%{$term}%")))
            ->orderByDesc('is_active')->orderBy('name')->get();

        $all = FinanceProvider::all();

        return view('livewire.admin.finance-providers', [
            'providers' => $providers,
            'stats' => [
                'total' => $all->count(),
                'email' => $all->whereNotNull('email')->count(),
                'website' => $all->whereNotNull('website')->count(),
                'financed' => Sale::booked()->where('payment_method', 'finance')->count(),
                'financed_value' => Sale::booked()->where('payment_method', 'finance')->sum('finance_amount'),
            ],
        ]);
    }
}
