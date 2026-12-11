<x-layouts.app title="About Us" description="Motoworld is a small independent used car dealer in Chelmsford, Essex, selling hand-picked, inspected and HPI-checked cars with a 90-day warranty.">
    <x-page-banner title="About Us" subtitle="An independent used car dealer in {{ config('motoworld.location') }}, driven by trust." image="https://images.unsplash.com/photo-1560958089-b8a1929cea89?auto=format&fit=crop&w=2000&q=70" :crumbs="['About' => null]"/>

    <section>
        <div class="container-x grid items-center gap-12 py-16 lg:grid-cols-2 lg:py-24">
            <div>
                <p class="eyebrow" data-reveal="fade">About Motoworld</p>
                <h2 class="mt-3 font-display text-4xl font-extrabold tracking-tight text-ink-900 sm:text-5xl" data-split>Small dealer. <span class="text-brand-500">Big standards.</span></h2>
                <p class="mt-6 text-lg leading-relaxed text-neutral-600" data-reveal data-reveal-delay="200">We’re an independent used car dealer based in {{ config('motoworld.location') }}. We keep our stock small on purpose — so every car gets the attention it deserves before it’s offered to you.</p>
                <p class="mt-4 leading-relaxed text-neutral-600" data-reveal data-reveal-delay="300">Every vehicle is HPI checked, put through a detailed inspection and road tested. If it isn’t right, we fix it or we don’t sell it. Then we back it with a {{ config('motoworld.warranty_days') }}-day {{ config('motoworld.warranty_provider') }} warranty and can deliver it to your door anywhere in the UK.</p>
                <div class="mt-8 flex flex-wrap gap-3" data-reveal data-reveal-delay="400">
                    <a href="{{ route('home') }}#inventory" class="btn-primary">View our cars</a>
                    <a href="{{ route('contact') }}" wire:navigate class="btn-ghost">Get in touch</a>
                </div>
            </div>
            <div class="relative" data-reveal="clip">
                <img src="https://images.unsplash.com/photo-1560958089-b8a1929cea89?auto=format&fit=crop&w=1200&q=72" alt="" loading="lazy" decoding="async" width="1200" height="900" class="aspect-[4/3] w-full rounded-3xl object-cover shadow-2xl">
                <div class="absolute -bottom-6 -left-6 hidden rounded-2xl bg-white p-5 shadow-xl sm:block" data-reveal="zoom" data-reveal-delay="600">
                    <p class="font-display text-3xl font-extrabold text-ink-900"><span class="tabular-nums" data-count>5.0</span> <span class="text-brand-500">★</span></p>
                    <p class="text-sm text-neutral-500">Average customer rating</p>
                </div>
            </div>
        </div>
    </section>
    <section class="container-x py-16">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4" data-stagger>
            @foreach ([['shield', config('motoworld.warranty_days').'-day warranty', 'Peace of mind with '.config('motoworld.warranty_provider').' cover.'], ['clipboard', 'Inspected', 'Multi-point check and road test on every car.'], ['truck', 'Delivered', 'Nationwide home delivery available.'], ['banknotes', 'Finance', 'Flexible options, subject to status.']] as [$icon, $t, $d])
                <div class="card p-6"><span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-6"/></span><h3 class="mt-4 font-display font-bold text-ink-900">{{ $t }}</h3><p class="mt-1 text-sm text-neutral-500">{{ $d }}</p></div>
            @endforeach
        </div>
    </section>
</x-layouts.app>
