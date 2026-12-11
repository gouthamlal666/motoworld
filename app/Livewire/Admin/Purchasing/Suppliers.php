<?php

namespace App\Livewire\Admin\Purchasing;

use App\Models\Supplier;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Suppliers')]
class Suppliers extends Component
{
    #[Url(except: '')] public string $search = '';
    #[Url(except: '')] public string $type = '';

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    private function blank(): array
    {
        return ['name' => '', 'type' => 'trade', 'contact_name' => '', 'email' => '', 'phone' => '', 'address' => '', 'vat_number' => '', 'notes' => '', 'is_active' => true];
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
        $s = Supplier::findOrFail($id);
        $this->editingId = $id;
        $this->form = collect($this->blank())->mapWithKeys(fn ($v, $k) => [$k => is_bool($v) ? (bool) $s->{$k} : (string) $s->{$k}])->all();
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => 'required|string|max:120',
            'form.type' => ['required', Rule::in(array_keys(Supplier::TYPES))],
            'form.contact_name' => 'nullable|string|max:100',
            'form.email' => 'nullable|email:rfc|max:150',
            'form.phone' => 'nullable|string|max:30',
            'form.address' => 'nullable|string|max:255',
            'form.vat_number' => ['nullable', 'string', 'max:20', 'regex:/^(GB)?\s?\d{3}\s?\d{4}\s?\d{2}(\s?\d{3})?$/i'],
            'form.notes' => 'nullable|string|max:2000',
            'form.is_active' => 'boolean',
        ], ['form.vat_number.regex' => 'Enter a UK VAT number, e.g. GB 123 4567 89.'], ['form.name' => 'name'])['form'];
        $data = collect($data)->map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v)->all();

        $this->editingId ? Supplier::findOrFail($this->editingId)->update($data) : Supplier::create($data);
        $this->showForm = false;
        $this->dispatch('toast', message: 'Supplier saved.');
    }

    public function delete(int $id): void
    {
        $s = Supplier::withCount(['purchaseInvoices', 'costs'])->findOrFail($id);
        if ($s->purchase_invoices_count + $s->costs_count > 0) {
            $s->update(['is_active' => false]);
            $this->dispatch('toast', message: 'Supplier has invoices or costs, so it was archived instead of deleted.');

            return;
        }
        $s->delete();
        $this->dispatch('toast', message: 'Supplier deleted.');
    }

    public function render()
    {
        $term = trim($this->search);
        $suppliers = Supplier::withCount('purchaseInvoices')->withSum('purchaseInvoices', 'amount')->withSum('costs', 'amount')
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('contact_name', 'like', "%{$term}%")))
            ->orderByDesc('is_active')->orderBy('name')->get();

        return view('livewire.admin.purchasing.suppliers', [
            'suppliers' => $suppliers,
            'counts' => Supplier::selectRaw('type, count(*) c')->groupBy('type')->pluck('c', 'type'),
            'stats' => [
                'total' => Supplier::count(),
                'active' => Supplier::where('is_active', true)->count(),
                'spend' => $suppliers->sum('purchase_invoices_sum_amount') + $suppliers->sum('costs_sum_amount'),
            ],
        ]);
    }
}
