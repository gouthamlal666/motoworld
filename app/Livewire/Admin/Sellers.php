<?php

namespace App\Livewire\Admin;

use App\Models\PurchaseInvoice;
use App\Models\SellerSubmission;
use App\Services\SellerPipeline;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Seller enquiries')]
class Sellers extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $status = '';
    #[Url(except: '')] public string $search = '';
    #[Url(as: 'id')] public ?int $selectedId = null;

    public string $notes = '';

    // Offer
    public string $offer = '';
    public string $offerValidUntil = '';
    public string $offerMessage = '';
    public bool $offerEmail = true;

    // Purchase
    public bool $showPurchase = false;
    public array $purchase = [];

    public function mount(): void
    {
        if ($this->selectedId) {
            $this->select($this->selectedId);
        }
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }

    public function select(int $id): void
    {
        $s = SellerSubmission::findOrFail($id);
        $this->selectedId = $id;
        $this->notes = (string) $s->admin_notes;
        $this->offer = (string) $s->offer_amount;
        $this->offerValidUntil = ($s->offer_valid_until ?? today()->addDays(config('motoworld.seller.offer_valid_days')))->toDateString();
        $this->offerMessage = '';
        $this->resetValidation();
    }

    public function setStatus(string $status): void
    {
        validator(compact('status'), ['status' => Rule::in(array_diff(array_keys(SellerSubmission::STATUSES), ['purchased']))])->validate();
        SellerSubmission::findOrFail($this->selectedId)->update(['status' => $status]);
        cache()->forget('admin.nav.badges');
        $this->dispatch('toast', message: 'Marked as '.SellerSubmission::STATUSES[$status].'.');
    }

    public function markReviewed(SellerPipeline $pipeline): void
    {
        $pipeline->markReviewed(SellerSubmission::findOrFail($this->selectedId));
        cache()->forget('admin.nav.badges');
        $this->dispatch('toast', message: 'Marked as reviewed.');
    }

    public function saveNotes(): void
    {
        $this->validate(['notes' => 'nullable|string|max:5000']);
        SellerSubmission::findOrFail($this->selectedId)->update(['admin_notes' => $this->notes ?: null]);
        $this->dispatch('toast', message: 'Notes saved.');
    }

    public function sendOffer(SellerPipeline $pipeline): void
    {
        $this->validate([
            'offer' => 'required|integer|min:1|max:1000000',
            'offerValidUntil' => 'required|date|after_or_equal:today',
            'offerMessage' => 'nullable|string|max:1500',
        ], [], ['offer' => 'offer', 'offerValidUntil' => 'valid until date']);

        $s = SellerSubmission::findOrFail($this->selectedId);
        $sent = $pipeline->makeOffer($s, (int) $this->offer, $this->offerValidUntil, $this->offerMessage ?: null, $this->offerEmail);
        cache()->forget('admin.nav.badges');
        $this->offerMessage = '';
        $this->dispatch('toast',
            message: ! $this->offerEmail ? 'Offer saved.' : ($sent ? "Offer of £".number_format((int) $this->offer)." e-mailed to {$s->email}." : 'Offer saved, but the e-mail failed — see the log below.'),
            type: $this->offerEmail && ! $sent ? 'error' : 'success');
    }

    public function openPurchase(): void
    {
        $s = SellerSubmission::findOrFail($this->selectedId);
        $this->resetValidation();
        $this->purchase = [
            'amount' => (string) ($s->offer_amount ?? $s->asking_price ?? ''),
            'purchase_date' => today()->toDateString(),
            'finance_settlement' => '0',
            'payment_method' => 'bank_transfer',
            'amount_paid' => '0',
            'payment_reference' => '',
            'vin' => (string) $s->vin,
            'mileage' => (string) $s->mileage,
            'notes' => '',
            'add_to_stock' => true,
            'email_seller' => true,
        ];
        $this->showPurchase = true;
    }

    public function confirmPurchase(SellerPipeline $pipeline): void
    {
        $s = SellerSubmission::findOrFail($this->selectedId);
        $data = $this->validate([
            'purchase.amount' => 'required|numeric|gt:0|max:1000000',
            'purchase.purchase_date' => 'required|date|before_or_equal:today',
            'purchase.finance_settlement' => 'nullable|numeric|min:0|lte:purchase.amount',
            'purchase.payment_method' => ['required', Rule::in(array_keys(PurchaseInvoice::PAYMENT_METHODS))],
            'purchase.amount_paid' => 'nullable|numeric|min:0|lte:purchase.amount',
            'purchase.payment_reference' => 'nullable|string|max:80',
            'purchase.vin' => ['nullable', 'string', 'size:17', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/i'],
            'purchase.mileage' => 'required|integer|min:0|max:999999',
            'purchase.notes' => 'nullable|string|max:2000',
            'purchase.add_to_stock' => 'boolean',
            'purchase.email_seller' => 'boolean',
        ], ['purchase.vin.regex' => 'A VIN is 17 letters/numbers (no I, O or Q).'], [
            'purchase.amount' => 'agreed price', 'purchase.mileage' => 'mileage', 'purchase.amount_paid' => 'amount paid', 'purchase.finance_settlement' => 'finance settlement',
        ])['purchase'];

        $payload = collect($data)->except(['add_to_stock', 'email_seller'])->map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v)->all();
        $payload['vin'] = $payload['vin'] ? strtoupper($payload['vin']) : null;
        $payload['mileage'] = (int) $payload['mileage'];
        $payload['amount_paid'] = (float) ($payload['amount_paid'] ?? 0);

        $invoice = $pipeline->purchase($s, $payload, (bool) $data['add_to_stock'], (bool) $data['email_seller']);
        cache()->forget('admin.nav.badges');
        $this->showPurchase = false;

        $emailed = $data['email_seller'] && $invoice->fresh()->seller_notified_at;
        $this->dispatch('toast', message: "Purchased on {$invoice->reference}".($emailed ? " — invoice e-mailed to {$s->email}." : '.').($data['add_to_stock'] ? ' Draft stock record created.' : ''));
    }

    public function resendInvoice(SellerPipeline $pipeline): void
    {
        $invoice = SellerSubmission::findOrFail($this->selectedId)->purchaseInvoice;
        $sent = $invoice && $pipeline->sendPurchaseInvoice($invoice);
        $this->dispatch('toast', message: $sent ? 'Purchase invoice re-sent.' : 'Could not send the invoice.', type: $sent ? 'success' : 'error');
    }

    public function resendAcknowledgement(SellerPipeline $pipeline): void
    {
        $s = SellerSubmission::findOrFail($this->selectedId);
        $ok = app(\App\Services\LoggedMailer::class)->send($s, 'seller_acknowledgement', $s->email, new \App\Mail\SellerSubmissionReceived($s));
        $this->dispatch('toast', message: $ok ? 'Confirmation re-sent.' : 'Could not send the e-mail.', type: $ok ? 'success' : 'error');
    }

    public function delete(): void
    {
        $s = SellerSubmission::with('purchaseInvoice')->findOrFail($this->selectedId);
        if ($s->purchaseInvoice) {
            $this->dispatch('toast', message: "This car was bought on {$s->purchaseInvoice->reference} — keep the record for your accounts.", type: 'error');

            return;
        }
        Storage::disk('public')->delete($s->photos ?? []);
        $s->delete();
        $this->selectedId = null;
        cache()->forget('admin.nav.badges');
        $this->dispatch('toast', message: 'Seller enquiry deleted.');
    }

    public function render()
    {
        $term = trim($this->search);
        $all = SellerSubmission::all(['status', 'reviewed_at']);

        return view('livewire.admin.sellers', [
            'items' => SellerSubmission::with('purchaseInvoice')
                ->when($this->status === 'pending', fn ($q) => $q->whereNotIn('status', ['purchased', 'declined']))
                ->when($this->status && $this->status !== 'pending', fn ($q) => $q->where('status', $this->status))
                ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('registration', 'like', "%{$term}%")->orWhere('make', 'like', "%{$term}%")->orWhere('model', 'like', "%{$term}%")->orWhere('year', $term)))
                ->latest()->paginate(20),
            'selected' => $this->selectedId ? SellerSubmission::with(['purchaseInvoice.car', 'reviewer', 'emails.sender'])->find($this->selectedId) : null,
            'counts' => $all->countBy('status')->put('pending', $all->whereNotIn('status', ['purchased', 'declined'])->count()),
            'stats' => [
                'total' => $all->count(),
                'reviewed' => $all->whereNotNull('reviewed_at')->count(),
                'confirmed' => $all->where('status', 'purchased')->count(),
                'pending' => $all->whereNotIn('status', ['purchased', 'declined'])->count(),
            ],
        ]);
    }
}
