{{-- Full-width "Sell your car" call to action, shown above the footer on every public page --}}
<section class="mt-20 border-b border-white/10 bg-ink-950">
    <div class="container-x py-14 sm:py-16 lg:flex lg:items-center lg:justify-between lg:gap-10">
        <div class="max-w-2xl">
            <p class="eyebrow !text-brand-400" data-reveal="fade">Selling?</p>
            <h2 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl" data-split>Sell your car to us — fast, fair, no fuss.</h2>
            <p class="mt-3 text-neutral-300" data-reveal data-reveal-delay="200">Tell us about your car in two minutes. We’ll come back with a no-obligation offer and can pay the same day.</p>
        </div>
        <div class="mt-8 flex flex-wrap gap-3 lg:mt-0 lg:shrink-0" data-stagger="zoom">
            <a href="{{ route('sell') }}" wire:navigate class="btn-primary px-6 py-3.5">Get my offer <x-icon name="arrow-right" class="size-4"/></a>
            <a href="tel:{{ config('motoworld.phone_e164') }}" class="btn-glass px-6 py-3.5"><x-icon name="phone" class="size-4"/>{{ config('motoworld.phone_display') }}</a>
        </div>
    </div>
</section>
