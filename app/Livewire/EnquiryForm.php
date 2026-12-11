<?php

namespace App\Livewire;

use App\Models\Car;
use App\Models\Enquiry;
use App\Support\UkFormat;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;

class EnquiryForm extends Component
{
    public Car $car;

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $preferred_call_time = 'Any time';
    public string $finance_interest = '';
    public string $address_line1 = '';
    public string $address_line2 = '';
    public string $town = '';
    public string $county = '';
    public string $postcode = '';
    public string $message = '';
    public string $website = ''; // honeypot

    public bool $sent = false;

    public function mount(Car $car): void
    {
        abort_if(in_array($car->status, ['draft', 'sold']), 404);
        $this->car = $car;
        $this->message = "Hi, I'm interested in the {$car->full_title} ({$car->price_formatted}). Is it still available?";
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'email' => 'required|email:rfc|max:150',
            'phone' => ['required', 'string', function ($attr, $value, $fail) {
                if (! UkFormat::isPhone($value)) {
                    $fail('Please enter a valid UK phone number.');
                }
            }],
            'preferred_call_time' => ['required', Rule::in(Enquiry::CALL_TIMES)],
            'finance_interest' => ['required', Rule::in(Enquiry::FINANCE_OPTIONS)],
            'address_line1' => 'nullable|string|max:150',
            'address_line2' => 'nullable|string|max:150',
            'town' => 'nullable|string|max:80',
            'county' => 'nullable|string|max:80',
            'postcode' => ['nullable', function ($attr, $value, $fail) {
                if ($value && ! UkFormat::isPostcode($value)) {
                    $fail('Please enter a valid UK postcode.');
                }
            }],
            'message' => 'nullable|string|max:2000',
        ];
    }

    protected $messages = [
        'finance_interest.required' => 'Please let us know if you’re interested in finance.',
    ];

    public function updatedPostcode(): void
    {
        $this->postcode = UkFormat::postcode($this->postcode);
    }

    public function updated($field): void
    {
        $this->validateOnly($field);
    }

    public function submit(): void
    {
        if ($this->website !== '') {
            $this->sent = true;

            return;
        }

        $key = 'enquiry:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->dispatch('toast', message: 'Too many enquiries — please try again in a few minutes or give us a call.', type: 'error');

            return;
        }

        $data = $this->validate();
        RateLimiter::hit($key, 600);

        $enquiry = Enquiry::create(array_merge($data, [
            'car_id' => $this->car->id,
            'phone' => UkFormat::phone($data['phone']),
            'postcode' => $data['postcode'] ? UkFormat::postcode($data['postcode']) : null,
        ]));

        $mailer = app(\App\Services\LoggedMailer::class);
        $mailer->send($enquiry, 'enquiry_acknowledgement', $enquiry->email, new \App\Mail\EnquiryReceived($enquiry->load('car.primaryImage')));
        $mailer->notifyDealer(new \App\Mail\DealerLeadAlert($enquiry));

        $this->sent = true;
        $this->dispatch('toast', message: 'Thanks! Your enquiry has been sent.');
    }

    public function render()
    {
        return view('livewire.enquiry-form')->layout('components.layouts.app', [
            'title' => 'Enquire about the '.$this->car->full_title,
            'description' => 'Send an enquiry to Motoworld about the '.$this->car->full_title.'. We usually reply within a few hours.',
        ]);
    }
}
