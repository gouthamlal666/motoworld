<?php

namespace App\Livewire\Admin\Purchasing;

use App\Models\BusinessCost;
use App\Models\Car;
use App\Models\Supplier;
use App\Support\DateRange;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Business costs')]
class Costs extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(except: '')] public string $search = '';
    #[Url(except: '')] public string $category = '';
    #[Url(except: 'this_month')] public string $period = 'this_month';
    #[Url(except: '')] public string $car = '';

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];
    public $receipt = null;

    public function updated($name): void
    {
        if (in_array($name, ['search', 'category', 'period', 'car'])) {
            $this->resetPage();
        }
    }

    private function blank(): array
    {
        return ['category' => 'preparation', 'description' => '', 'car_id' => '', 'supplier_id' => '', 'amount' => '', 'vat_amount' => '0',
            'incurred_on' => today()->toDateString(), 'payment_method' => 'card', 'reference' => ''];
    }

    public function create(?int $carId = null): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'receipt');
        $this->form = $this->blank();
        if ($carId) {
            $this->form['car_id'] = (string) $carId;
        }
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $this->reset('receipt');
        $c = BusinessCost::findOrFail($id);
        $this->editingId = $id;
        $this->form = collect($this->blank())->mapWithKeys(fn ($v, $k) => [$k => $c->{$k} instanceof \DateTimeInterface ? $c->{$k}->format('Y-m-d') : (string) ($c->{$k} ?? $v)])->all();
        $this->showForm = true;
    }

    /** Split a VAT-inclusive figure into net + 20% VAT. */
    public function splitVat(): void
    {
        if (is_numeric($this->form['amount'])) {
            $gross = (float) $this->form['amount'];
            $this->form['amount'] = (string) round($gross / 1.2, 2);
            $this->form['vat_amount'] = (string) round($gross - $gross / 1.2, 2);
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.category' => ['required', Rule::in(array_keys(BusinessCost::CATEGORIES))],
            'form.description' => 'required|string|max:200',
            'form.car_id' => ['nullable', Rule::exists('cars', 'id')],
            'form.supplier_id' => ['nullable', Rule::exists('suppliers', 'id')],
            'form.amount' => 'required|numeric|gt:0|max:1000000',
            'form.vat_amount' => 'nullable|numeric|min:0|max:1000000',
            'form.incurred_on' => 'required|date|before_or_equal:today',
            'form.payment_method' => 'nullable|string|max:20',
            'form.reference' => 'nullable|string|max:80',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ], [], ['form.amount' => 'net amount', 'form.description' => 'description'])['form'];

        $data = collect($data)->map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v)->all();
        $data['vat_amount'] = (float) ($data['vat_amount'] ?? 0);

        $cost = $this->editingId ? BusinessCost::findOrFail($this->editingId) : new BusinessCost(['created_by' => Auth::id()]);
        if ($this->receipt) {
            if ($cost->receipt_path) {
                Storage::disk('local')->delete($cost->receipt_path);
            }
            // Receipts can hold personal/bank data: private disk, served only to admins.
            $data['receipt_path'] = $this->receipt->store('receipts/'.now()->format('Y/m'), 'local');
        }
        $cost->fill($data)->save();

        $this->showForm = false;
        $this->reset('receipt');
        $this->dispatch('toast', message: 'Cost saved.');
    }

    public function delete(int $id): void
    {
        BusinessCost::findOrFail($id)->delete();
        $this->dispatch('toast', message: 'Cost deleted.');
    }

    public function render()
    {
        $range = DateRange::preset($this->period);
        $term = trim($this->search);
        $base = BusinessCost::query()
            ->whereBetween('incurred_on', $range->dates())
            ->when($this->category, fn ($q) => $q->where('category', $this->category))
            ->when($this->car, fn ($q) => $q->where('car_id', $this->car))
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('description', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%")));

        $inPeriod = (clone $base)->get(['category', 'amount', 'vat_amount', 'car_id']);
        $recon = collect(BusinessCost::CATEGORIES)->filter(fn ($c) => $c[1])->keys();

        return view('livewire.admin.purchasing.costs', [
            'costs' => (clone $base)->with(['car', 'supplier'])->orderByDesc('incurred_on')->orderByDesc('id')->paginate(20),
            'range' => $range,
            'stats' => [
                'total' => $inPeriod->sum('amount'),
                'vat' => $inPeriod->sum('vat_amount'),
                'recon' => $inPeriod->whereIn('category', $recon)->sum('amount'),
                'overheads' => $inPeriod->whereNotIn('category', $recon)->sum('amount'),
                'count' => $inPeriod->count(),
            ],
            'byCategory' => $inPeriod->groupBy('category')->map->sum('amount')->sortDesc(),
            'cars' => Car::orderByDesc('created_at')->limit(200)->get(['id', 'make', 'model', 'year', 'registration', 'status']),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'filterCar' => $this->car ? Car::find($this->car) : null,
        ]);
    }
}
