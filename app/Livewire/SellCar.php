<?php

namespace App\Livewire;

use App\Models\Car;
use App\Models\SellerSubmission;
use App\Support\UkFormat;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class SellCar extends Component
{
    use WithFileUploads;

    public int $step = 1;
    public bool $sent = false;

    // Car
    public string $registration = '';
    public string $make = '';
    public string $model = '';
    public string $year = '';
    public string $mileage = '';
    public string $fuel_type = '';
    public string $transmission = '';
    public bool $outstanding_finance = false;
    public string $asking_price = '';
    public string $known_issues = '';
    public array $photos = [];

    // You
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $contact_preference = 'phone';
    public string $address_line1 = '';
    public string $address_line2 = '';
    public string $town = '';
    public string $county = '';
    public string $postcode = '';

    public bool $terms = false;
    public string $website = '';

    protected function stepRules(int $step): array
    {
        return match ($step) {
            1 => [
                'registration' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9 ]{2,8}$/i'],
                'make' => 'required|string|max:60',
                'model' => 'required|string|max:80',
                'year' => 'required|integer|min:1980|max:'.(date('Y') + 1),
                'mileage' => 'required|integer|min:0|max:500000',
                'fuel_type' => ['required', Rule::in(Car::FUELS)],
                'transmission' => ['required', Rule::in(Car::TRANSMISSIONS)],
                'outstanding_finance' => 'boolean',
                'asking_price' => 'nullable|integer|min:0|max:500000',
                'known_issues' => 'nullable|string|max:2000',
                'photos' => 'array|max:6',
                'photos.*' => 'image|max:8192',
            ],
            2 => [
                'name' => 'required|string|max:100',
                'email' => 'required|email:rfc|max:150',
                'phone' => ['required', function ($a, $v, $fail) {
                    if (! UkFormat::isPhone($v)) {
                        $fail('Please enter a valid UK phone number.');
                    }
                }],
                'contact_preference' => ['required', Rule::in(array_keys(SellerSubmission::CONTACT_PREFERENCES))],
                'address_line1' => 'required|string|max:150',
                'address_line2' => 'nullable|string|max:150',
                'town' => 'required|string|max:80',
                'county' => 'nullable|string|max:80',
                'postcode' => ['required', function ($a, $v, $fail) {
                    if (! UkFormat::isPostcode($v)) {
                        $fail('Please enter a valid UK postcode.');
                    }
                }],
            ],
            3 => ['terms' => 'accepted'],
        };
    }

    protected $messages = [
        'registration.regex' => 'That doesn’t look like a UK registration.',
        'terms.accepted' => 'Please accept the terms to continue.',
        'photos.max' => 'You can upload up to 6 photos.',
        'photos.*.image' => 'Photos must be images (JPG, PNG, WEBP).',
        'photos.*.max' => 'Each photo must be under 8MB.',
    ];

    public function updatedRegistration(): void { $this->registration = UkFormat::registration($this->registration); }
    public function updatedPostcode(): void { $this->postcode = UkFormat::postcode($this->postcode); }
    public function updatedPhotos(): void { $this->validateOnly('photos'); $this->validateOnly('photos.*'); }

    public function removePhoto(int $index): void
    {
        array_splice($this->photos, $index, 1);
    }

    public function next(): void
    {
        $this->validate($this->stepRules($this->step));
        $this->step = min(3, $this->step + 1);
        $this->dispatch('step-changed');
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
        $this->dispatch('step-changed');
    }

    public function goTo(int $step): void
    {
        if ($step < $this->step) {
            $this->step = $step;
        }
    }

    public function submit(): void
    {
        if ($this->website !== '') {
            $this->sent = true;

            return;
        }
        $key = 'seller:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->dispatch('toast', message: 'Too many submissions — please call us instead.', type: 'error');

            return;
        }

        foreach ([1, 2] as $s) {
            try {
                $this->validate($this->stepRules($s));
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->step = $s;
                throw $e;
            }
        }
        $this->validate($this->stepRules(3));
        RateLimiter::hit($key, 900);

        $paths = collect($this->photos)->map(fn ($p) => $p->store('seller-photos', 'public'))->all();

        $submission = SellerSubmission::create([
            'name' => $this->name, 'email' => $this->email, 'phone' => UkFormat::phone($this->phone),
            'contact_preference' => $this->contact_preference,
            'address_line1' => $this->address_line1, 'address_line2' => $this->address_line2 ?: null,
            'town' => $this->town, 'county' => $this->county ?: null, 'postcode' => UkFormat::postcode($this->postcode),
            'make' => $this->make, 'model' => $this->model, 'year' => (int) $this->year,
            'registration' => UkFormat::registration($this->registration), 'mileage' => (int) $this->mileage,
            'fuel_type' => $this->fuel_type, 'transmission' => $this->transmission,
            'outstanding_finance' => $this->outstanding_finance,
            'asking_price' => $this->asking_price !== '' ? (int) $this->asking_price : null,
            'known_issues' => $this->known_issues ?: null,
            'photos' => $paths,
            'terms_version' => config('motoworld.terms_version'),
            'terms_accepted_at' => now(),
        ]);

        // Confirmation to the seller + alert to the dealership (failures are logged, never shown).
        app(\App\Services\SellerPipeline::class)->received($submission);

        $this->sent = true;
        $this->dispatch('toast', message: 'Thanks! We’ve received your car details.');
    }

    public function render()
    {
        return view('livewire.sell-car', [
            'popularMakes' => ['Audi', 'BMW', 'Citroën', 'Fiat', 'Ford', 'Honda', 'Hyundai', 'Jaguar', 'Kia', 'Land Rover', 'Mazda', 'Mercedes-Benz', 'MINI', 'Nissan', 'Peugeot', 'Renault', 'SEAT', 'Skoda', 'Tesla', 'Toyota', 'Vauxhall', 'Volkswagen', 'Volvo'],
        ])->layout('components.layouts.app', [
            'title' => 'Sell Your Car',
            'description' => 'Sell your car to Motoworld in Chelmsford, Essex. Get a fair, no-obligation offer quickly and get paid fast — no fees, no hassle.',
        ]);
    }
}
