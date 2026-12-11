<?php

namespace App\Livewire\Admin;

use App\Mail\VehicleMatchFound;
use App\Models\Car;
use App\Models\User;
use App\Models\VehicleRequest;
use App\Services\LoggedMailer;
use App\Support\DocumentNumber;
use App\Support\UkFormat;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Vehicle requests')]
class VehicleRequests extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $search = '';
    #[Url(except: 'open')] public string $status = 'open';
    #[Url(except: '')] public string $priority = '';
    #[Url(as: 'id')] public ?int $selectedId = null;

    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function updated($name): void
    {
        if (in_array($name, ['search', 'status', 'priority'])) {
            $this->resetPage();
        }
    }

    private function blank(): array
    {
        return [
            'customer_name' => '', 'customer_email' => '', 'customer_phone' => '',
            'make' => '', 'model' => '', 'year_from' => '', 'year_to' => '', 'max_mileage' => '', 'budget_min' => '', 'budget_max' => '',
            'fuel_type' => '', 'transmission' => '', 'body_type' => '', 'colour' => '', 'notes' => '',
            'status' => 'new', 'priority' => 'normal', 'assigned_to' => '', 'follow_up_on' => today()->addDays(3)->toDateString(),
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
        $r = VehicleRequest::findOrFail($id);
        $this->editingId = $id;
        $this->form = collect($this->blank())->mapWithKeys(fn ($v, $k) => [$k => $r->{$k} instanceof \DateTimeInterface ? $r->{$k}->format('Y-m-d') : (string) ($r->{$k} ?? '')])->all();
        $this->showForm = true;
    }

    public function save(): void
    {
        $year = (int) date('Y') + 1;
        $data = $this->validate([
            'form.customer_name' => 'required|string|max:120',
            'form.customer_email' => 'nullable|required_without:form.customer_phone|email:rfc|max:150',
            'form.customer_phone' => ['nullable', 'required_without:form.customer_email', 'string', 'max:30', fn ($a, $v, $fail) => $v && ! UkFormat::isPhone($v) ? $fail('Enter a valid UK phone number.') : null],
            'form.make' => 'required|string|max:60',
            'form.model' => 'nullable|string|max:80',
            'form.year_from' => "nullable|integer|min:1980|max:{$year}",
            'form.year_to' => "nullable|integer|min:1980|max:{$year}|gte:form.year_from",
            'form.max_mileage' => 'nullable|integer|min:0|max:500000',
            'form.budget_min' => 'nullable|integer|min:0|max:1000000',
            'form.budget_max' => 'nullable|integer|min:0|max:1000000|gte:form.budget_min',
            'form.fuel_type' => ['nullable', Rule::in(Car::FUELS)],
            'form.transmission' => ['nullable', Rule::in(Car::TRANSMISSIONS)],
            'form.body_type' => ['nullable', Rule::in(Car::BODY_TYPES)],
            'form.colour' => 'nullable|string|max:40',
            'form.notes' => 'nullable|string|max:3000',
            'form.status' => ['required', Rule::in(array_keys(VehicleRequest::STATUSES))],
            'form.priority' => ['required', Rule::in(array_keys(VehicleRequest::PRIORITIES))],
            'form.assigned_to' => ['nullable', Rule::exists('users', 'id')],
            'form.follow_up_on' => 'nullable|date',
        ], [
            'form.customer_email.required_without' => 'Add an e-mail or phone number.',
            'form.customer_phone.required_without' => 'Add a phone number or e-mail.',
        ], ['form.customer_name' => 'customer name', 'form.make' => 'make', 'form.year_to' => 'year to', 'form.budget_max' => 'maximum budget'])['form'];
        $data = collect($data)->map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v)->all();
        $data['make'] = ucwords(trim($data['make']));

        if ($this->editingId) {
            VehicleRequest::findOrFail($this->editingId)->update($data);
            $id = $this->editingId;
        } else {
            $id = VehicleRequest::create($data + ['reference' => DocumentNumber::next('vehicle_request')])->id;
        }
        cache()->forget('admin.nav.badges');
        $this->showForm = false;
        $this->selectedId = $id;
        $this->dispatch('toast', message: 'Vehicle request saved.');
    }

    public function setStatus(string $status): void
    {
        validator(compact('status'), ['status' => Rule::in(array_keys(VehicleRequest::STATUSES))])->validate();
        VehicleRequest::findOrFail($this->selectedId)->update(['status' => $status]);
        cache()->forget('admin.nav.badges');
        $this->dispatch('toast', message: 'Marked as '.VehicleRequest::STATUSES[$status].'.');
    }

    public function assign(?string $userId): void
    {
        VehicleRequest::findOrFail($this->selectedId)->update(['assigned_to' => $userId ?: null]);
        $this->dispatch('toast', message: 'Assignment updated.');
    }

    public function snooze(int $days): void
    {
        VehicleRequest::findOrFail($this->selectedId)->update(['follow_up_on' => today()->addDays($days)]);
        cache()->forget('admin.nav.badges');
        $this->dispatch('toast', message: 'Follow-up set for '.today()->addDays($days)->format('D j M').'.');
    }

    public function linkCar(int $carId, bool $email = false): void
    {
        $request = VehicleRequest::findOrFail($this->selectedId);
        $car = Car::forSale()->findOrFail($carId);
        $request->update(['matched_car_id' => $car->id, 'status' => 'matched']);

        if ($email) {
            $sent = app(LoggedMailer::class)->send($request, 'vehicle_match', $request->customer_email, new VehicleMatchFound($request, $car->load('primaryImage')));
            $this->dispatch('toast', message: $sent ? "Matched and e-mailed {$request->customer_email}." : 'Matched, but the e-mail could not be sent.', type: $sent ? 'success' : 'error');

            return;
        }
        $this->dispatch('toast', message: 'Matched to '.$car->full_title.'.');
    }

    public function unlinkCar(): void
    {
        VehicleRequest::findOrFail($this->selectedId)->update(['matched_car_id' => null, 'status' => 'searching']);
    }

    public function delete(): void
    {
        VehicleRequest::findOrFail($this->selectedId)->delete();
        $this->selectedId = null;
        cache()->forget('admin.nav.badges');
        $this->dispatch('toast', message: 'Request deleted.');
    }

    public function render()
    {
        $term = trim($this->search);
        $all = VehicleRequest::all(['status', 'priority', 'follow_up_on']);
        $selected = $this->selectedId ? VehicleRequest::with(['assignee', 'matchedCar.primaryImage'])->find($this->selectedId) : null;

        return view('livewire.admin.vehicle-requests', [
            'requests' => VehicleRequest::with(['assignee', 'matchedCar'])
                ->when($this->status === 'open', fn ($q) => $q->open())
                ->when($this->status === 'overdue', fn ($q) => $q->overdue())
                ->when(! in_array($this->status, ['open', 'overdue', 'all']), fn ($q) => $q->where('status', $this->status))
                ->when($this->priority, fn ($q) => $q->where('priority', $this->priority))
                ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', "%{$term}%")->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%")->orWhere('customer_email', 'like', "%{$term}%")
                    ->orWhere('make', 'like', "%{$term}%")->orWhere('model', 'like', "%{$term}%")->orWhere('status', 'like', "%{$term}%")
                    ->orWhereHas('assignee', fn ($u) => $u->where('name', 'like', "%{$term}%"))))
                ->orderByRaw("case priority when 'urgent' then 0 when 'high' then 1 else 2 end")
                ->orderByDesc('created_at')->paginate(15),
            'selected' => $selected,
            'matches' => $selected && in_array($selected->status, VehicleRequest::OPEN) ? $selected->matchingCars() : collect(),
            'emails' => $selected?->emails ?? collect(),
            'stats' => [
                'total' => $all->count(),
                'active' => $all->whereIn('status', VehicleRequest::OPEN)->count(),
                'urgent' => $all->whereIn('status', VehicleRequest::OPEN)->whereIn('priority', ['urgent', 'high'])->count(),
                'completed' => $all->where('status', 'completed')->count(),
                'overdue' => $all->filter(fn ($r) => in_array($r->status, VehicleRequest::OPEN) && $r->follow_up_on?->isBefore(today()))->count(),
            ],
            'staff' => User::staff()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
