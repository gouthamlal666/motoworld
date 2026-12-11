<div>
<x-page-banner title="Enquire" :subtitle="$car->full_title.' · '.$car->price_formatted" :image="$car->cover_url" :crumbs="['Cars for sale' => route('home').'#inventory', $car->title => route('cars.show', $car), 'Enquire' => null]"/>
<div class="container-x py-10">
    <a href="{{ route('cars.show', $car) }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-500 hover:text-ink-900"><x-icon name="arrow-left" class="size-4"/>Back to car</a>

    <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_360px]">
        <div class="card p-6 sm:p-10">
            @if ($sent)
                <div class="py-10 text-center">
                    <div class="mx-auto grid size-16 place-items-center rounded-full bg-neutral-100 text-ink-900"><x-icon name="check" class="size-8"/></div>
                    <h2 class="mt-6 font-display text-3xl font-extrabold text-ink-900">Enquiry sent!</h2>
                    <p class="mx-auto mt-3 max-w-md text-neutral-500">Thanks {{ Str::before($name, ' ') }}. We’ll be in touch {{ $preferred_call_time !== 'Any time' ? 'in the '.Str::lower(Str::before($preferred_call_time, ' ')) : 'shortly' }} about the {{ $car->title }}. Need us sooner? Call <a href="tel:{{ config('motoworld.phone_e164') }}" class="font-semibold text-brand-600">{{ config('motoworld.phone_display') }}</a>.</p>
                    <div class="mt-8 flex justify-center gap-2">
                        <a href="{{ route('home') }}#inventory" class="btn-primary">Browse more cars</a>
                        <a href="{{ route('cars.show', $car) }}" wire:navigate class="btn-ghost">Back to listing</a>
                    </div>
                </div>
            @else
                <p class="eyebrow">Enquiry</p>
                <h2 class="mt-1 font-display text-3xl font-extrabold text-ink-900">Ask about this car</h2>
                <p class="mt-2 text-neutral-500">Fill in your details and we’ll call you back — usually within a few hours.</p>

                <form wire:submit="submit" class="mt-8 space-y-8" novalidate>
                    <input type="text" wire:model="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

                    <fieldset class="space-y-5">
                        <legend class="mb-4 text-sm font-semibold text-ink-900">Your details</legend>
                        <x-field label="Full name" for="name"><input id="name" type="text" wire:model.blur="name" autocomplete="name" class="input @error('name') input-error @enderror"></x-field>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-field label="Phone" for="phone"><input id="phone" type="tel" wire:model.blur="phone" autocomplete="tel" inputmode="tel" placeholder="07…" class="input @error('phone') input-error @enderror"></x-field>
                            <x-field label="Email" for="email"><input id="email" type="email" wire:model.blur="email" autocomplete="email" class="input @error('email') input-error @enderror"></x-field>
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-field label="Best time to call" for="preferred_call_time">
                                <select id="preferred_call_time" wire:model="preferred_call_time" class="input">
                                    @foreach (\App\Models\Enquiry::CALL_TIMES as $t)<option>{{ $t }}</option>@endforeach
                                </select>
                            </x-field>
                            <x-field label="Interested in finance?" for="finance_interest">
                                <select id="finance_interest" wire:model.live="finance_interest" class="input @error('finance_interest') input-error @enderror">
                                    <option value="">Please choose…</option>
                                    @foreach (\App\Models\Enquiry::FINANCE_OPTIONS as $f)<option>{{ $f }}</option>@endforeach
                                </select>
                            </x-field>
                        </div>
                    </fieldset>

                    <fieldset x-data="{ open: {{ $address_line1 || $postcode ? 'true' : 'false' }} }" class="rounded-2xl border border-neutral-200 p-5">
                        <legend class="px-1 text-sm font-semibold text-ink-900">Address <span class="font-normal text-neutral-400">(optional — helps with delivery &amp; finance quotes)</span></legend>
                        <button type="button" x-show="!open" @click="open = true" class="text-sm font-semibold text-brand-600">+ Add address</button>
                        <div x-show="open" x-collapse class="space-y-5">
                            <x-field label="Address line 1" for="address_line1"><input id="address_line1" type="text" wire:model.blur="address_line1" autocomplete="address-line1" class="input"></x-field>
                            <x-field label="Address line 2" for="address_line2" optional><input id="address_line2" type="text" wire:model.blur="address_line2" autocomplete="address-line2" class="input"></x-field>
                            <div class="grid gap-5 sm:grid-cols-3">
                                <x-field label="Town / city" for="town"><input id="town" type="text" wire:model.blur="town" autocomplete="address-level2" class="input"></x-field>
                                <x-field label="County" for="county" optional><input id="county" type="text" wire:model.blur="county" class="input"></x-field>
                                <x-field label="Postcode" for="postcode"><input id="postcode" type="text" wire:model.blur="postcode" autocomplete="postal-code" class="input uppercase @error('postcode') input-error @enderror"></x-field>
                            </div>
                        </div>
                    </fieldset>

                    <x-field label="Message" for="message" optional><textarea id="message" rows="4" wire:model.blur="message" class="input"></textarea></x-field>

                    <div class="flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-neutral-400">By sending this enquiry you agree to our <a href="{{ route('privacy') }}" class="underline">privacy policy</a>.</p>
                        <button type="submit" class="btn-primary px-8" wire:loading.attr="disabled">
                            <svg wire:loading wire:target="submit" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M4 12a8 8 0 0 1 8-8" stroke="currentColor" stroke-width="3"/></svg>
                            Send enquiry
                        </button>
                    </div>
                </form>
            @endif
        </div>

        <aside class="lg:sticky lg:top-32 lg:self-start">
            <div class="card overflow-hidden">
                @if ($car->cover_url)<img src="{{ $car->cover_thumb_url }}" alt="" class="aspect-[16/10] w-full object-cover">@endif
                <div class="p-5">
                    <p class="text-xs font-semibold tracking-wider text-neutral-400 uppercase">You’re enquiring about</p>
                    <h2 class="mt-1 font-display text-lg font-bold text-ink-900">{{ $car->full_title }}</h2>
                    <div class="mt-3 flex flex-wrap gap-1.5 text-xs"><span class="chip">{{ $car->mileage_formatted }}</span><span class="chip">{{ $car->fuel_type }}</span><span class="chip">{{ $car->transmission }}</span></div>
                    <p class="mt-4 font-display text-2xl font-extrabold text-ink-900">{{ $car->price_formatted }}</p>
                </div>
            </div>
            <div class="mt-4 rounded-2xl bg-ink-900 p-5 text-sm text-neutral-300">
                <p class="font-semibold text-white">Prefer to talk?</p>
                <a href="tel:{{ config('motoworld.phone_e164') }}" class="mt-2 inline-flex items-center gap-2 text-lg font-bold text-white"><x-icon name="phone" class="size-5 text-brand-400"/>{{ config('motoworld.phone_display') }}</a>
            </div>
        </aside>
    </div>
</div>
</div>
