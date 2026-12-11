<div>
<x-page-banner title="Contact Us" subtitle="Questions, viewings, finance or delivery — we’re happy to help." image="https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&w=2000&q=70" :crumbs="['Contact' => null]"/>
<div class="container-x py-14">
    <div class="grid gap-10 lg:grid-cols-[1fr_1.2fr]">
        <div>
            <p class="eyebrow" data-reveal="fade">Contact</p>
            <h2 class="mt-2 font-display text-4xl font-extrabold tracking-tight text-ink-900" data-split>Let’s talk cars</h2>
            <p class="mt-4 text-neutral-600" data-reveal data-reveal-delay="200">Looking for something specific, want to arrange a viewing, or have a question about finance or delivery? We’re happy to help.</p>
            <div class="mt-8 space-y-3" data-stagger="left">
                <a href="tel:{{ config('motoworld.phone_e164') }}" class="card flex items-center gap-4 p-5 transition hover:border-brand-200 hover:shadow-md"><span class="grid size-12 place-items-center rounded-xl bg-brand-500 text-white"><x-icon name="phone" class="size-6"/></span><span><span class="block text-sm text-neutral-500">Call us</span><span class="font-display text-lg font-bold text-ink-900">{{ config('motoworld.phone_display') }}</span></span></a>
                <a href="mailto:{{ config('motoworld.email') }}" class="card flex items-center gap-4 p-5 transition hover:border-brand-200 hover:shadow-md"><span class="grid size-12 place-items-center rounded-xl bg-ink-900 text-white"><x-icon name="mail" class="size-6"/></span><span class="min-w-0"><span class="block text-sm text-neutral-500">Email</span><span class="block truncate font-display text-lg font-bold text-ink-900">{{ config('motoworld.email') }}</span></span></a>
                <div class="card p-5">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-ink-900"><x-icon name="clock" class="size-5 text-brand-500"/>Opening hours</h2>
                    <dl class="mt-3 space-y-1.5 text-sm">@foreach (config('motoworld.opening_hours') as $d => $h)<div class="flex justify-between"><dt class="text-neutral-500">{{ $d }}</dt><dd class="font-medium text-ink-900">{{ $h }}</dd></div>@endforeach</dl>
                    <p class="mt-4 flex items-center gap-2 text-sm text-neutral-500"><x-icon name="map-pin" class="size-4"/>{{ config('motoworld.location') }} — viewings by appointment</p>
                </div>
            </div>
        </div>
        <div class="card p-6 sm:p-10" data-reveal="right" data-reveal-delay="150">
            @if ($sent)
                <div class="py-16 text-center">
                    <div class="mx-auto grid size-16 place-items-center rounded-full bg-neutral-100 text-ink-900"><x-icon name="check" class="size-8"/></div>
                    <h2 class="mt-6 font-display text-2xl font-bold text-ink-900">Message sent</h2>
                    <p class="mt-2 text-neutral-500">Thanks {{ Str::before($name, ' ') }} — we’ll get back to you shortly.</p>
                </div>
            @else
                <h2 class="font-display text-2xl font-bold text-ink-900">Send a message</h2>
                <form wire:submit="submit" class="mt-6 space-y-5" novalidate>
                    <input type="text" wire:model="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <x-field label="Full name" for="name"><input id="name" wire:model.blur="name" autocomplete="name" class="input @error('name') input-error @enderror"></x-field>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field label="Email" for="email"><input id="email" type="email" wire:model.blur="email" autocomplete="email" class="input @error('email') input-error @enderror"></x-field>
                        <x-field label="Phone" for="phone"><input id="phone" type="tel" wire:model.blur="phone" autocomplete="tel" class="input @error('phone') input-error @enderror"></x-field>
                    </div>
                    <x-field label="How can we help?" for="message"><textarea id="message" rows="5" wire:model.blur="message" class="input @error('message') input-error @enderror" placeholder="e.g. I’m looking for an automatic SUV under £15,000…"></textarea></x-field>
                    <button class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled">Send message</button>
                </form>
            @endif
        </div>
    </div>
    <x-location-map class="mt-14" title="Visit our Chelmsford showroom"/>
</div>
</div>
