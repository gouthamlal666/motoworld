<?php

namespace App\Livewire\Admin\Purchasing;

use App\Models\Car;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Services\SellerPipeline;
use App\Support\DocumentNumber;
use App\Support\UkFormat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Purchase invoices')]
class Invoices extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $search = '';
    #[Url(except: '')] public string $status = '';
    #[Url(as: 'id')] public ?int $selectedId = null;

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public string $payAmount = '';
    public string $payReference = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }

    private function blank(): array
    {
        return [
            'supplier_id' => '', 'car_id' => '', 'supplier_reference' => '',
            'seller_name' => '', 'seller_email' => '', 'seller_phone' => '', 'seller_address' => '',
            'vehicle_description' => '', 'registration' => '', 'vin' => '', 'mileage' => '',
            'purchase_date' => today()->toDateString(), 'due_on' => '', 'amount' => '', 'vat_amount' => '0',
            'finance_settlement' => '0', 'amount_paid' => '0', 'payment_method' => 'bank_transfer', 'payment_reference' => '', 'notes' => '',
        ];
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
        $inv = PurchaseInvoice::findOrFail($id);
        $this->editingId = $id;
        $this->form = collect($this->blank())->mapWithKeys(fn ($v, $k) => [$k => $inv->{$k} instanceof \DateTimeInterface ? $inv->{$k}->format('Y-m-d') : (string) ($inv->{$k} ?? $v)])->all();
        $this->showForm = true;
    }

    public function updatedFormSupplierId(): void
    {
        if ($s = Supplier::find($this->form['supplier_id'])) {
            $this->form['seller_name'] = $s->name;
            $this->form['seller_email'] = (string) $s->email;
            $this->form['seller_phone'] = (string) $s->phone;
            $this->form['seller_address'] = (string) $s->address;
        }
    }

    public function updatedFormCarId(): void
    {
        if ($car = Car::find($this->form['car_id'])) {
            $this->form['vehicle_description'] = $car->full_title;
            $this->form['registration'] = (string) $car->registration;
            $this->form['vin'] = (string) $car->vin;
            $this->form['mileage'] = (string) $car->mileage;
        }
    }

    public function save(): void
    {
        $money = 'numeric|min:0|max:1000000';
        $data = $this->validate([
            'form.supplier_id' => ['nullable', Rule::exists('suppliers', 'id')],
            'form.car_id' => ['nullable', Rule::exists('cars', 'id')],
            'form.supplier_reference' => 'nullable|string|max:60',
            'form.seller_name' => 'required|string|max:120',
            'form.seller_email' => 'nullable|email:rfc|max:150',
            'form.seller_phone' => 'nullable|string|max:30',
            'form.seller_address' => 'nullable|string|max:255',
            'form.vehicle_description' => 'required|string|max:200',
            'form.registration' => 'nullable|string|max:12',
            'form.vin' => ['nullable', 'string', 'size:17'],
            'form.mileage' => 'nullable|integer|min:0|max:999999',
            'form.purchase_date' => 'required|date|before_or_equal:today',
            'form.due_on' => 'nullable|date',
            'form.amount' => "required|{$money}|gt:0",
            'form.vat_amount' => "nullable|{$money}|lte:form.amount",
            'form.finance_settlement' => "nullable|{$money}|lte:form.amount",
            'form.amount_paid' => "nullable|{$money}|lte:form.amount",
            'form.payment_method' => ['required', Rule::in(array_keys(PurchaseInvoice::PAYMENT_METHODS))],
            'form.payment_reference' => 'nullable|string|max:80',
            'form.notes' => 'nullable|string|max:2000',
        ], [], ['form.seller_name' => 'seller / supplier', 'form.vehicle_description' => 'vehicle', 'form.amount' => 'amount', 'form.amount_paid' => 'amount paid'])['form'];

        $data = collect($data)->map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v)->all();
        foreach (['vat_amount', 'finance_settlement', 'amount_paid'] as $k) {
            $data[$k] = (float) ($data[$k] ?? 0);
        }
        $data['registration'] = $data['registration'] ? UkFormat::registration($data['registration']) : null;
        $data['vin'] = $data['vin'] ? strtoupper($data['vin']) : null;

        if ($this->editingId) {
            PurchaseInvoice::findOrFail($this->editingId)->update($data);
            $id = $this->editingId;
        } else {
            $id = PurchaseInvoice::create($data + ['reference' => DocumentNumber::next('purchase'), 'created_by' => Auth::id()])->id;
        }
        cache()->forget('admin.nav.badges');
        $this->showForm = false;
        $this->selectedId = $id;
        $this->dispatch('toast', message: 'Purchase invoice saved.');
    }

    public function recordPayment(): void
    {
        $inv = PurchaseInvoice::findOrFail($this->selectedId);
        $this->validate(['payAmount' => "required|numeric|gt:0|max:{$inv->balance}", 'payReference' => 'nullable|string|max:80'],
            ['payAmount.max' => 'Only £'.number_format($inv->balance, 2).' is outstanding.']);
        $inv->update([
            'amount_paid' => round((float) $inv->amount_paid + (float) $this->payAmount, 2),
            'payment_reference' => $this->payReference ?: $inv->payment_reference,
        ]);
        cache()->forget('admin.nav.badges');
        $this->reset('payAmount', 'payReference');
        $this->dispatch('toast', message: $inv->payment_status === 'paid' ? 'Invoice marked as paid.' : 'Part payment recorded.');
    }

    public function emailSeller(SellerPipeline $pipeline): void
    {
        $inv = PurchaseInvoice::findOrFail($this->selectedId);
        $sent = $pipeline->sendPurchaseInvoice($inv);
        $this->dispatch('toast', message: $sent ? "Invoice e-mailed to {$inv->seller_email}." : 'Could not send — check the seller’s e-mail address.', type: $sent ? 'success' : 'error');
    }

    public function delete(): void
    {
        PurchaseInvoice::findOrFail($this->selectedId)->delete();
        $this->selectedId = null;
        cache()->forget('admin.nav.badges');
        $this->dispatch('toast', message: 'Purchase invoice deleted.');
    }

    public function render()
    {
        $term = trim($this->search);
        $all = PurchaseInvoice::all(['amount', 'amount_paid', 'payment_status', 'purchase_date', 'due_on']);
        $selected = $this->selectedId ? PurchaseInvoice::with(['supplier', 'car.primaryImage', 'sellerSubmission', 'creator'])->find($this->selectedId) : null;

        return view('livewire.admin.purchasing.invoices', [
            'invoices' => PurchaseInvoice::with(['supplier', 'car.primaryImage'])
                ->when($this->status === 'overdue', fn ($q) => $q->where('payment_status', '!=', 'paid')->whereDate('due_on', '<', today()))
                ->when($this->status && $this->status !== 'overdue', fn ($q) => $q->where('payment_status', $this->status))
                ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', "%{$term}%")->orWhere('supplier_reference', 'like', "%{$term}%")
                    ->orWhere('seller_name', 'like', "%{$term}%")->orWhere('registration', 'like', "%{$term}%")->orWhere('vehicle_description', 'like', "%{$term}%")))
                ->orderByDesc('purchase_date')->orderByDesc('id')->paginate(15),
            'selected' => $selected,
            'emails' => $selected ? ($selected->sellerSubmission?->emails ?? $selected->emails)->where('type', 'seller_purchase')->values() : collect(),
            'stats' => [
                'count' => $all->count(),
                'value' => $all->sum('amount'),
                'month' => $all->filter(fn ($i) => $i->purchase_date->isCurrentMonth())->sum('amount'),
                'outstanding' => $all->sum(fn ($i) => max(0, $i->amount - $i->amount_paid)),
                'unpaid' => $all->where('payment_status', '!=', 'paid')->count(),
            ],
            'counts' => $all->countBy('payment_status')->put('overdue', $all->filter(fn ($i) => $i->payment_status !== 'paid' && $i->due_on?->isPast() && ! $i->due_on->isToday())->count()),
            'suppliers' => Supplier::where('is_active', true)->orWhere('id', $this->form['supplier_id'] ?? 0)->orderBy('name')->get(['id', 'name']),
            'cars' => Car::orderByDesc('created_at')->limit(200)->get(['id', 'make', 'model', 'year', 'registration', 'status']),
        ]);
    }
}
