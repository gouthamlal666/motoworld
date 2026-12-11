<?php

namespace App\Livewire;

use App\Models\Enquiry;
use App\Support\UkFormat;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class Contact extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $message = '';
    public string $website = '';
    public bool $sent = false;

    public function submit(): void
    {
        if ($this->website !== '') {
            $this->sent = true;

            return;
        }
        $key = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->dispatch('toast', message: 'Too many messages — please call us instead.', type: 'error');

            return;
        }
        $data = $this->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email:rfc|max:150',
            'phone' => ['required', fn ($a, $v, $fail) => UkFormat::isPhone($v) ?: $fail('Please enter a valid UK phone number.')],
            'message' => 'required|string|min:10|max:2000',
        ]);
        RateLimiter::hit($key, 600);
        Enquiry::create($data + ['preferred_call_time' => 'Any time', 'finance_interest' => null]);
        $this->sent = true;
        $this->dispatch('toast', message: 'Message sent — we’ll be in touch soon.');
    }

    public function render()
    {
        return view('livewire.contact')->layout('components.layouts.app', [
            'title' => 'Contact Us',
            'description' => 'Contact Motoworld in Chelmsford, Essex. Call '.config('motoworld.phone_display').' or send us a message about any of our used cars.',
        ]);
    }
}
