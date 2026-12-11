<?php

namespace App\Livewire\Admin\Sales;

use App\Models\Car;
use App\Models\Enquiry;
use App\Models\FinanceProvider;
use App\Models\Sale;
use App\Services\SaleService;
use App\Support\UkFormat;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Form extends Component
{
    public ?Sale $sale = null;

    #[Url(as: 'enquiry')] public ?int $fromEnquiry = null;
    #[Url(as: 'car')] public ?int $fromCar = null;

    public array $form = [];
    /** @var array<int,array{description:string,amount:string}> */
    public array $items = [];

    // New payment
    public string $payAmount = '';
    public string $payMethod = 'bank_transfer';
    public string $payDate = '';
    public string $payReference = '';

    public function mount(?Sale $sale = null): void
    {
        $service = app(SaleService::class);
        $this->sale = $sale?->exists ? $sale->load('items', 'payments') : null;
        $this->payDate = today()->toDateString();

        $defaults = [
            'car_id' => null, 'enquiry_id' => null, 'finance_provider_id' => null,
            'customer_name' => '', 'customer_email' => '', 'customer_phone' => '',
            'address_line1' => '', 'address_line2' => '', 'town' => '', 'county' => '', 'postcode' => '',
            'vehicle_description' => '', 'registration' => '', 'vin' => '', 'mileage' => '',
            'sale_date' => today()->toDateString(), 'sale_price' => '', 'discount' => '0',
            'part_exchange_allowance' => '0', 'part_exchange_registration' => '', 'part_exchange_description' => '',
            'finance_amount' => '0', 'payment_method' => 'full_amount',
            'warranty_months' => (string) intdiv((int) config('motoworld.warranty_days'), 30), 'warranty_provider' => config('motoworld.warranty_provider'),
            'handover' => 'collection', 'notes' => '', 'internal_notes' => '',
        ];

        if ($this->sale) {
            $this->form = collect($defaults)->mapWithKeys(fn ($v, $k) => [$k => $this->sale->{$k} instanceof \DateTimeInterface ? $this->sale->{$k}->format('Y-m-d') : ($this->sale->{$k} ?? $v)])->all();
            $this->items = $this->sale->items->map(fn ($i) => ['description' => $i->description, 'amount' => (string) $i->amount])->all();
            $this->payAmount = $this->sale->balance_due > 0 ? (string) $this->sale->balance_due : '';
        } else {
            $this->form = $defaults;
            if ($this->fromEnquiry && ($enquiry = Enquiry::with('car')->find($this->fromEnquiry))) {
                $this->form = array_merge($this->form, array_map(fn ($v) => $v ?? '', $service->draftFromEnquiry($enquiry)));
            }
            if ($this->fromCar) {
                $this->form['car_id'] = $this->fromCar;
            }
            if ($this->form['car_id']) {
                $this->fillFromCar();
            }
        }
    }

    public function updatedFormCarId(): void
    {
        $this->fillFromCar(force: true);
    }

    public function updatedFormRegistration(): void
    {
        $this->form['registration'] = UkFormat::registration($this->form['registration']);
    }

    public function updatedFormPostcode(): void
    {
        $this->form['postcode'] = UkFormat::postcode($this->form['postcode']);
    }

    private function fillFromCar(bool $force = false): void
    {
        $car = $this->form['car_id'] ? Car::find($this->form['car_id']) : null;
        if (! $car) {
            return;
        }
        foreach (['vehicle_description' => $car->full_title, 'registration' => $car->registration, 'vin' => $car->vin, 'mileage' => $car->mileage, 'sale_price' => $car->price] as $k => $v) {
            if ($force || blank($this->form[$k])) {
                $this->form[$k] = (string) $v;
            }
        }
    }

    public function addItem(string $description = '', string $amount = ''): void
    {
        $this->items[] = ['description' => $description, 'amount' => $amount];
    }

    public function removeItem(int $i): void
    {
        array_splice($this->items, $i, 1);
    }

    protected function rules(): array
    {
        $money = 'numeric|min:0|max:1000000';

        return [
            'form.car_id' => ['nullable', 'integer', Rule::exists('cars', 'id')],
            'form.enquiry_id' => ['nullable', 'integer', Rule::exists('enquiries', 'id')],
            'form.finance_provider_id' => ['nullable', 'required_if:form.payment_method,finance', Rule::exists('finance_providers', 'id')],
            'form.customer_name' => 'required|string|max:120',
            'form.customer_email' => 'nullable|email:rfc|max:150',
            'form.customer_phone' => 'nullable|string|max:30',
            'form.address_line1' => 'nullable|string|max:150',
            'form.address_line2' => 'nullable|string|max:150',
            'form.town' => 'nullable|string|max:80',
            'form.county' => 'nullable|string|max:80',
            'form.postcode' => 'nullable|string|max:10',
            'form.vehicle_description' => 'required_without:form.car_id|nullable|string|max:200',
            'form.registration' => 'nullable|string|max:12',
            'form.vin' => ['nullable', 'string', 'size:17', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/i'],
            'form.mileage' => 'nullable|integer|min:0|max:999999',
            'form.sale_date' => 'required|date|before_or_equal:'.today()->addDays(30)->toDateString(),
            'form.sale_price' => "required|{$money}|gt:0",
            'form.discount' => "nullable|{$money}",
            'form.part_exchange_allowance' => "nullable|{$money}",
            'form.part_exchange_registration' => 'nullable|string|max:12',
            'form.part_exchange_description' => 'nullable|string|max:200',
            'form.finance_amount' => "nullable|{$money}",
            'form.payment_method' => ['required', Rule::in(array_keys(Sale::PAYMENT_METHODS))],
            'form.warranty_months' => 'nullable|integer|min:0|max:60',
            'form.warranty_provider' => 'nullable|string|max:80',
            'form.handover' => ['required', Rule::in(array_keys(Sale::HANDOVER))],
            'form.notes' => 'nullable|string|max:2000',
            'form.internal_notes' => 'nullable|string|max:5000',
            'items' => 'array|max:20',
            'items.*.description' => 'required_with:items.*.amount|nullable|string|max:150',
            'items.*.amount' => 'required_with:items.*.description|nullable|numeric|min:-100000|max:100000',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'form.finance_provider_id' => 'finance provider', 'form.customer_name' => 'customer name', 'form.sale_price' => 'sale price',
            'form.vehicle_description' => 'vehicle', 'form.vin' => 'VIN', 'form.sale_date' => 'sale date',
            'items.*.description' => 'item description', 'items.*.amount' => 'item amount',
        ];
    }

    public function save(SaleService $service, bool $confirm = false)
    {
        $this->validate();
        $data = collect($this->form)->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)->all();
        foreach (['discount', 'part_exchange_allowance', 'finance_amount'] as $k) {
            $data[$k] = (float) ($data[$k] ?? 0);
        }
        $data['registration'] = $data['registration'] ? UkFormat::registration($data['registration']) : null;
        $data['vin'] = $data['vin'] ? strtoupper($data['vin']) : null;
        $data['postcode'] = $data['postcode'] ? UkFormat::postcode($data['postcode']) : null;

        $this->guardBalance($data);

        $isNew = ! $this->sale;
        $sale = $service->save($data, $this->items, $this->sale);
        if ($confirm && $sale->status === 'draft') {
            $service->confirm($sale);
        }
        cache()->forget('admin.nav.badges');

        session()->flash('toast', ['message' => $isNew ? "Sale {$sale->invoice_number} created." : 'Sale saved.']);

        return $this->redirectRoute('admin.sales.edit', $sale, navigate: true);
    }

    public function saveAndConfirm(SaleService $service)
    {
        return $this->save($service, confirm: true);
    }

    public function confirm(SaleService $service): void
    {
        $service->confirm($this->sale);
        $this->afterStatusChange('Sale confirmed — the car is now marked as sold.');
    }

    public function complete(SaleService $service): void
    {
        $service->complete($this->sale->load('items', 'payments'));
        $this->afterStatusChange('Sale completed.');
    }

    public function cancel(SaleService $service): void
    {
        $service->cancel($this->sale);
        $this->afterStatusChange('Sale cancelled — the car is back in stock.');
    }

    public function delete()
    {
        abort_unless($this->sale?->status === 'draft', 403, 'Only draft sales can be deleted. Cancel a confirmed sale instead.');
        $this->sale->delete();
        cache()->forget('admin.nav.badges');
        session()->flash('toast', ['message' => 'Draft sale deleted.']);

        return $this->redirectRoute('admin.sales.index', navigate: true);
    }

    public function addPayment(SaleService $service): void
    {
        $max = $this->sale->load('items', 'payments')->balance_due;
        $this->validate([
            'payAmount' => "required|numeric|gt:0|max:{$max}",
            'payMethod' => ['required', Rule::in(array_keys(Sale::PAYMENT_TYPES))],
            'payDate' => 'required|date|before_or_equal:today',
            'payReference' => 'nullable|string|max:80',
        ], ['payAmount.max' => 'That is more than the £'.number_format($max, 2).' balance due.']);

        $service->addPayment($this->sale, (float) $this->payAmount, $this->payMethod, $this->payDate, $this->payReference);
        $this->sale->refresh()->load('items', 'payments');
        $this->reset('payReference');
        $this->payAmount = $this->sale->balance_due > 0 ? (string) $this->sale->balance_due : '';
        $this->dispatch('toast', message: 'Payment recorded.');
    }

    public function removePayment(int $id): void
    {
        $this->sale->payments()->whereKey($id)->delete();
        $this->sale->refresh()->load('items', 'payments');
        $this->dispatch('toast', message: 'Payment removed.');
    }

    public function sendInvoice(SaleService $service): void
    {
        if (! $this->sale->customer_email) {
            $this->dispatch('toast', message: 'Add the customer’s e-mail address first.', type: 'error');

            return;
        }
        $sent = $service->sendInvoice($this->sale);
        $this->dispatch('toast', message: $sent ? "Invoice e-mailed to {$this->sale->customer_email}." : 'The e-mail could not be sent — check the mail settings.', type: $sent ? 'success' : 'error');
    }

    private function afterStatusChange(string $message): void
    {
        $this->sale->refresh()->load('items', 'payments');
        cache()->forget('admin.nav.badges');
        $this->dispatch('toast', message: $message);
    }

    /** Finance + part exchange can never exceed the invoice total. */
    private function guardBalance(array $data): void
    {
        $extras = collect($this->items)->sum(fn ($i) => is_numeric($i['amount'] ?? null) ? (float) $i['amount'] : 0);
        $total = (float) $data['sale_price'] - $data['discount'] + $extras;
        if ($data['part_exchange_allowance'] + ($data['payment_method'] === 'finance' ? $data['finance_amount'] : 0) > $total + 0.001) {
            throw \Illuminate\Validation\ValidationException::withMessages(['form.finance_amount' => 'Part exchange plus finance cannot be more than the invoice total.']);
        }
    }

    public function render()
    {
        $extras = collect($this->items)->sum(fn ($i) => is_numeric($i['amount'] ?? null) ? (float) $i['amount'] : 0);
        $total = (float) ($this->form['sale_price'] ?: 0) - (float) ($this->form['discount'] ?: 0) + $extras;
        $finance = $this->form['payment_method'] === 'finance' ? (float) ($this->form['finance_amount'] ?: 0) : 0;
        $customer = $total - (float) ($this->form['part_exchange_allowance'] ?: 0) - $finance;
        $paid = $this->sale ? $this->sale->paid_total : 0;

        $cars = Car::query()
            ->where(fn ($q) => $q->forSale()->orWhere('status', 'draft')->when($this->form['car_id'], fn ($w) => $w->orWhere('id', $this->form['car_id'])))
            ->orderBy('make')->orderBy('model')->get(['id', 'make', 'model', 'year', 'variant', 'registration', 'price', 'status']);

        $profit = null;
        if ($this->form['car_id']) {
            $bought = \App\Models\PurchaseInvoice::where('car_id', $this->form['car_id'])->sum('amount');
            $costs = \App\Models\BusinessCost::where('car_id', $this->form['car_id'])->sum('amount');
            $profit = $bought > 0 ? ['bought' => $bought, 'costs' => $costs, 'profit' => $total - $bought - $costs] : null;
        }

        return view('livewire.admin.sales.form', [
            'cars' => $cars,
            'providers' => FinanceProvider::where('is_active', true)->orWhere('id', $this->form['finance_provider_id'])->orderBy('name')->get(),
            'totals' => ['extras' => $extras, 'total' => $total, 'finance' => $finance, 'customer' => max(0, $customer), 'paid' => $paid, 'balance' => max(0, $customer - $paid)],
            'profit' => $profit,
            'enquiry' => $this->form['enquiry_id'] ? Enquiry::find($this->form['enquiry_id']) : null,
            'emails' => $this->sale?->emails()->with('sender')->get() ?? collect(),
        ])->title($this->sale ? 'Sale '.$this->sale->invoice_number : 'New sale');
    }
}
