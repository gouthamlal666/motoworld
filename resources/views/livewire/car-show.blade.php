@php
    $images = $car->images->map->url->values();
    $thumbs = $car->images->map(fn ($im) => \App\Support\Img::url($im->thumb_url, 240))->values();
    $yes = fn ($v) => $v ? 'Yes' : 'No';
    $sections = array_filter([
        'overview' => 'Overview',
        'history' => 'Ownership & History',
        'checks' => 'Costs & Checks',
        'specs' => 'Full Specs',
        'description' => $car->description ? 'Description' : null,
        'inspection' => 'Inspection',
        'warranty' => 'Warranty',
        'video' => $car->video_embed_url ? 'Video Review' : null,
    ]);
    $features = collect($car->features ?? []);
@endphp
<div>
    <x-page-banner :title="$car->year.' '.$car->title" :subtitle="trim($car->variant.' · '.$car->price_formatted, ' ·')" :image="$images->first()"
                   :crumbs="['Cars for sale' => route('home').'#inventory', $car->make => route('home', ['make' => $car->make]).'#inventory', $car->model => null]"/>

    <div class="container-x grid gap-8 pt-6 lg:grid-cols-[1fr_380px] lg:gap-10">
        <div class="min-w-0">
            {{-- GALLERY --}}
            <div x-data="{
                    images: @js($images), thumbs: @js($thumbs), i: 0, full: false, startX: null,
                    go(n) { if (!this.images.length) return; this.i = (n + this.images.length) % this.images.length; this.$refs.thumbs?.children[this.i]?.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' }) },
                    next() { this.go(this.i + 1) }, prev() { this.go(this.i - 1) },
                    swipe(e) { if (this.startX === null) return; const dx = e.changedTouches[0].clientX - this.startX; if (Math.abs(dx) > 40) dx < 0 ? this.next() : this.prev(); this.startX = null }
                 }" @keydown.right.window="next()" @keydown.left.window="prev()" @keydown.escape.window="full = false">
                <div class="relative overflow-hidden rounded-3xl bg-ink-900" @touchstart.passive="startX = $event.touches[0].clientX" @touchend="swipe($event)">
                    <div class="aspect-[16/10]">
                        {{-- Main photo is in the HTML so the browser starts downloading it immediately --}}
                        @if ($images->isNotEmpty())
                            <img src="{{ $images->first() }}" :src="images[i]" alt="{{ $car->full_title }}" fetchpriority="high" decoding="async" width="1600" height="1200" class="size-full cursor-zoom-in object-cover" @click="full = true">
                        @else
                            <div class="grid size-full place-items-center text-neutral-600"><x-icon name="car" class="size-20"/></div>
                        @endif
                    </div>
                    @if ($car->status !== 'available')
                        <span class="absolute top-4 left-4 badge px-3 py-1 text-sm {{ $car->status === 'sold' ? 'bg-ink-900 text-white' : 'bg-white text-brand-600 ring-1 ring-brand-500' }}">{{ ucfirst($car->status) }}</span>
                    @endif
                    <template x-if="images.length > 1">
                        <div>
                            <button type="button" @click="prev()" class="absolute top-1/2 left-3 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink-900 shadow-lg transition hover:bg-white" aria-label="Previous photo"><x-icon name="chevron-left" class="size-5"/></button>
                            <button type="button" @click="next()" class="absolute top-1/2 right-3 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink-900 shadow-lg transition hover:bg-white" aria-label="Next photo"><x-icon name="chevron-right" class="size-5"/></button>
                        </div>
                    </template>
                    <div class="absolute right-4 bottom-4 flex gap-2">
                        <span class="badge bg-ink-900/70 px-3 py-1 text-white backdrop-blur" x-text="(i + 1) + ' / ' + images.length" x-show="images.length"></span>
                        <button type="button" @click="full = true" x-show="images.length" class="badge bg-ink-900/70 px-3 py-1 text-white backdrop-blur hover:bg-ink-900"><x-icon name="expand" class="mr-1 size-3.5"/>Fullscreen</button>
                    </div>
                </div>
                <div x-ref="thumbs" class="no-scrollbar mt-3 flex gap-2 overflow-x-auto pb-1">
                    <template x-for="(src, n) in thumbs" :key="n">
                        <button type="button" @click="go(n)" class="relative aspect-[4/3] w-24 shrink-0 overflow-hidden rounded-xl ring-2 ring-offset-2 transition sm:w-28" :class="n === i ? 'ring-brand-500' : 'ring-transparent opacity-70 hover:opacity-100'" :aria-label="'Show photo ' + (n + 1)">
                            <img :src="src" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                        </button>
                    </template>
                </div>

                {{-- Lightbox --}}
                <template x-teleport="body">
                    <div x-show="full" x-cloak x-transition.opacity class="fixed inset-0 z-[95] flex flex-col bg-ink-950/95" role="dialog" aria-modal="true" @touchstart.passive="startX = $event.touches[0].clientX" @touchend="swipe($event)">
                        <div class="flex items-center justify-between p-4 text-white">
                            <span class="text-sm" x-text="(i + 1) + ' / ' + images.length"></span>
                            <button type="button" @click="full = false" class="grid size-11 place-items-center rounded-full hover:bg-white/10" aria-label="Close"><x-icon name="x" class="size-6"/></button>
                        </div>
                        <div class="relative flex flex-1 items-center justify-center px-4 pb-8">
                            <img :src="images[i]" alt="" class="max-h-full max-w-full rounded-xl object-contain">
                            <button type="button" @click="prev()" class="absolute left-4 grid size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Previous"><x-icon name="chevron-left" class="size-6"/></button>
                            <button type="button" @click="next()" class="absolute right-4 grid size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Next"><x-icon name="chevron-right" class="size-6"/></button>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Mobile title/price --}}
            <div class="mt-6 lg:hidden">
                <h2 class="font-display text-2xl font-extrabold text-ink-900">{{ $car->year }} {{ $car->title }}</h2>
                <p class="text-neutral-500">{{ $car->variant }}</p>
                <p class="mt-2 font-display text-3xl font-extrabold text-ink-900">{{ $car->price_formatted }}</p>
            </div>

            {{-- Jump nav --}}
            <div x-data="{ active: 'overview' }" class="sticky top-20 sm:top-24 z-20 -mx-4 mt-8 border-b border-white/60 bg-white/55 px-4 backdrop-blur-2xl sm:mx-0 sm:rounded-2xl sm:border sm:px-2"
                 x-on:section-visible.window="active = $event.detail">
                <nav class="no-scrollbar flex gap-1 overflow-x-auto" aria-label="Sections">
                    @foreach ($sections as $id => $label)
                        <a href="#{{ $id }}" class="shrink-0 border-b-2 px-3 py-3.5 text-sm font-medium whitespace-nowrap transition"
                           :class="active === '{{ $id }}' ? 'border-brand-500 text-ink-900' : 'border-transparent text-neutral-500 hover:text-ink-900'">{{ $label }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="space-y-6 pt-6">
                {{-- Overview --}}
                <section id="overview" data-reveal class="card scroll-mt-40 p-6 sm:p-8" x-intersect.margin.-40%="$dispatch('section-visible', 'overview')">
                    <h2 class="font-display text-xl font-bold text-ink-900">Overview</h2>
                    <dl class="mt-6 grid grid-cols-2 gap-3 xl:grid-cols-3">
                        @foreach ([['calendar', 'Year', $car->year], ['gauge', 'Mileage', $car->mileage_formatted], ['fuel', 'Fuel', $car->fuel_type], ['cog', 'Gearbox', $car->transmission], ['car', 'Body', $car->body_type], ['sparkles', 'Engine', $car->engine_size ? $car->engine_size.'L' : null], ['tag', 'Colour', $car->colour], ['home', 'Doors', $car->doors], ['users', 'Seats', $car->seats]] as [$icon, $label, $value])
                            @if ($value)
                                <div class="flex items-center gap-3 rounded-2xl border border-white/80 bg-white/60 p-3.5">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-brand-600 shadow-sm"><x-icon :name="$icon" class="size-5"/></span>
                                    <div class="min-w-0"><dt class="text-xs text-neutral-500">{{ $label }}</dt><dd class="truncate font-semibold text-ink-900">{{ $value }}</dd></div>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </section>

                {{-- History --}}
                <section id="history" data-reveal class="card scroll-mt-40 p-6 sm:p-8" x-intersect.margin.-40%="$dispatch('section-visible', 'history')">
                    <h2 class="font-display text-xl font-bold text-ink-900">Ownership &amp; Service History</h2>
                    <dl class="mt-5 divide-y divide-neutral-100">
                        @foreach (['Previous owners' => $car->owners, 'Keys' => $car->keys, 'Logbook (V5C)' => $car->logbook ? 'Present' : 'Not present', 'Service history' => $car->service_history, 'MOT expiry' => $car->mot_expiry?->format('F Y')] as $label => $value)
                            <div class="flex justify-between gap-4 py-3 text-sm"><dt class="text-neutral-500">{{ $label }}</dt><dd class="font-semibold text-ink-900">{{ $value ?? '—' }}</dd></div>
                        @endforeach
                    </dl>
                </section>

                {{-- Checks --}}
                <section id="checks" data-reveal class="card scroll-mt-40 p-6 sm:p-8" x-intersect.margin.-40%="$dispatch('section-visible', 'checks')">
                    <h2 class="font-display text-xl font-bold text-ink-900">Costs &amp; Checks</h2>
                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        @foreach ([['ULEZ compliant', $car->ulez_compliant], ['HPI clear', $car->hpi_clear], ['UK car (not imported)', ! $car->imported]] as [$label, $ok])
                            <div @class(['flex items-center gap-2.5 rounded-2xl p-3.5 text-sm font-semibold', 'bg-neutral-100 text-ink-900' => $ok, 'bg-brand-50 text-brand-700' => ! $ok])>
                                <x-icon :name="$ok ? 'check-circle' : 'x-circle'" class="size-5 shrink-0"/>{{ $label }}
                            </div>
                        @endforeach
                    </div>
                    <dl class="mt-4 divide-y divide-neutral-100">
                        @foreach (['Write-off category' => $car->write_off_category ? 'Cat '.$car->write_off_category : 'Not recorded', 'Insurance group' => $car->insurance_group ? $car->insurance_group.'E' : null, 'Road tax (12 months)' => $car->road_tax !== null ? '£'.number_format($car->road_tax) : null, 'Fuel economy' => $car->mpg ? $car->mpg.' mpg (combined)' : null, 'CO₂ emissions' => $car->co2 ? $car->co2.' g/km' : null] as $label => $value)
                            <div class="flex justify-between gap-4 py-3 text-sm"><dt class="text-neutral-500">{{ $label }}</dt><dd class="font-semibold text-ink-900">{{ $value ?? '—' }}</dd></div>
                        @endforeach
                    </dl>
                </section>

                {{-- Specs --}}
                <section id="specs" data-reveal class="card scroll-mt-40 p-6 sm:p-8" x-data="{ all: false }" x-intersect.margin.-40%="$dispatch('section-visible', 'specs')">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display text-xl font-bold text-ink-900">Full Specs <span class="ml-1 text-sm font-medium text-neutral-400">{{ $features->count() }} features</span></h2>
                    </div>
                    <div class="relative mt-5 overflow-hidden" :class="all ? '' : 'max-h-72'">
                        <div class="grid gap-6 sm:grid-cols-2">
                            @foreach (\App\Models\Car::FEATURES as $group => $items)
                                @php $has = $features->intersect($items); @endphp
                                @if ($has->isNotEmpty())
                                    <div>
                                        <h3 class="text-xs font-semibold tracking-wider text-neutral-400 uppercase">{{ $group }}</h3>
                                        <ul class="mt-2 space-y-1.5">
                                            @foreach ($has as $f)<li class="flex items-center gap-2 text-sm text-neutral-700"><x-icon name="check" class="size-4 text-brand-500"/>{{ $f }}</li>@endforeach
                                        </ul>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        <div x-show="!all" class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-white"></div>
                    </div>
                    @if ($features->count() > 10)
                        <button type="button" @click="all = !all" class="mt-4 text-sm font-semibold text-brand-600 hover:text-brand-700" x-text="all ? 'Show less' : 'Show all {{ $features->count() }} features'"></button>
                    @endif
                </section>

                @if ($car->description)
                <section id="description" data-reveal class="card scroll-mt-40 p-6 sm:p-8" x-intersect.margin.-40%="$dispatch('section-visible', 'description')">
                    <h2 class="font-display text-xl font-bold text-ink-900">Description</h2>
                    <div class="prose-sm mt-4 text-neutral-600">{!! nl2br(e($car->description)) !!}</div>
                </section>
                @endif

                <section id="inspection" data-reveal class="card scroll-mt-40 p-6 sm:p-8" x-intersect.margin.-40%="$dispatch('section-visible', 'inspection')">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-xl bg-neutral-100 text-ink-900"><x-icon name="clipboard" class="size-5"/></span>
                        <h2 class="font-display text-xl font-bold text-ink-900">Inspection</h2>
                    </div>
                    <div class="mt-4 text-sm leading-relaxed whitespace-pre-line text-neutral-600">{{ $car->inspection_notes ?: 'Every Motoworld car passes our multi-point inspection and road test before sale. Ask us for the full inspection report for this vehicle.' }}</div>
                </section>

                <section id="warranty" data-reveal class="card scroll-mt-40 overflow-hidden" x-intersect.margin.-40%="$dispatch('section-visible', 'warranty')">
                    <div class="flex items-start gap-4 bg-ink-900 p-6 text-white sm:p-8">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-500"><x-icon name="shield" class="size-6"/></span>
                        <div>
                            <h2 class="font-display text-xl font-bold">{{ config('motoworld.warranty_days') }}-day {{ config('motoworld.warranty_provider') }} warranty included</h2>
                            <p class="mt-1 text-sm text-neutral-300">{{ $car->warranty_info ?: 'Covers major mechanical and electrical components, with repairs carried out at approved garages nationwide. Extended cover of up to 3 years is available — ask us for a quote.' }}</p>
                        </div>
                    </div>
                </section>

                @if ($car->video_embed_url)
                <section id="video" data-reveal class="card scroll-mt-40 p-6 sm:p-8" x-intersect.margin.-40%="$dispatch('section-visible', 'video')">
                    <h2 class="font-display text-xl font-bold text-ink-900">Video Review</h2>
                    <div class="mt-4 aspect-video overflow-hidden rounded-2xl bg-ink-900">
                        <iframe src="{{ $car->video_embed_url }}" title="Video review of {{ $car->full_title }}" class="size-full" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>
                </section>
                @endif
            </div>
        </div>

        {{-- SIDEBAR --}}
        <aside class="lg:sticky lg:top-32 lg:self-start">
            <div class="card p-6" data-reveal="right">
                <div class="hidden lg:block">
                    <p class="text-sm font-medium text-neutral-500">{{ $car->year }} · {{ $car->mileage_formatted }}</p>
                    <h2 class="mt-1 font-display text-2xl font-extrabold text-ink-900">{{ $car->title }}</h2>
                    <p class="text-neutral-500">{{ $car->variant }}</p>
                    <p class="mt-4 font-display text-4xl font-extrabold text-ink-900">{{ $car->price_formatted }}</p>
                </div>
                <div class="mt-4 flex flex-wrap gap-1.5">
                    @if ($car->ulez_compliant)<span class="chip bg-neutral-100 text-ink-900">ULEZ compliant</span>@endif
                    @if ($car->hpi_clear)<span class="chip bg-neutral-100 text-ink-900">HPI clear</span>@endif
                    @if ($car->service_history === 'Full')<span class="chip">Full service history</span>@endif
                    @if ($car->owners)<span class="chip">{{ $car->owners }} {{ Str::plural('owner', $car->owners) }}</span>@endif
                </div>

                @if ($car->status === 'sold')
                    <div class="mt-6 rounded-2xl bg-neutral-100 p-4 text-sm text-neutral-600">This car has been sold. Take a look at our similar cars below, or tell us what you’re looking for.</div>
                @else
                    <div class="mt-6 grid gap-2.5">
                        <a href="{{ route('enquiry', $car) }}" wire:navigate class="btn-primary py-3.5 text-base">Enquire about this car</a>
                        <a href="tel:{{ config('motoworld.phone_e164') }}" class="btn-dark py-3.5 text-base"><x-icon name="phone" class="size-5"/>Call {{ config('motoworld.phone_display') }}</a>
                    </div>
                    @if ($car->status === 'reserved')<p class="mt-3 text-center text-xs text-brand-700">Reserved — enquire to join the waiting list.</p>@endif
                @endif

                <div x-data="{ copied: false, share() { const d = { title: @js($car->full_title), url: location.href }; if (navigator.share) navigator.share(d).catch(() => {}); else { navigator.clipboard.writeText(location.href); this.copied = true; setTimeout(() => this.copied = false, 2000) } } }"
                     class="mt-4 flex justify-center">
                    <button type="button" @click="share()" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-500 hover:text-ink-900"><x-icon name="share" class="size-4"/><span x-text="copied ? 'Link copied!' : 'Share this car'"></span></button>
                </div>

                <ul class="mt-6 space-y-3 border-t border-neutral-100 pt-6 text-sm text-neutral-600">
                    <li class="flex gap-3"><x-icon name="shield" class="size-5 shrink-0 text-brand-500"/>{{ config('motoworld.warranty_days') }}-day {{ config('motoworld.warranty_provider') }} warranty</li>
                    <li class="flex gap-3"><x-icon name="truck" class="size-5 shrink-0 text-brand-500"/>Nationwide home delivery available</li>
                    <li class="flex gap-3"><x-icon name="banknotes" class="size-5 shrink-0 text-brand-500"/>Finance available, subject to status</li>
                    <li class="flex gap-3"><x-icon name="arrow-right" class="size-5 shrink-0 text-brand-500"/>Part exchange welcome</li>
                </ul>
            </div>
            <p class="mt-3 text-center text-xs text-neutral-400">Ref #{{ str_pad($car->id, 5, '0', STR_PAD_LEFT) }} · {{ number_format($car->views) }} views</p>
        </aside>
    </div>

    @if ($similar->isNotEmpty())
        <section class="container-x mt-20">
            <h2 class="section-title" data-split>Similar cars</h2>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($similar as $s)<x-car-card :car="$s"/>@endforeach
            </div>
        </section>
    @endif

    {{-- Mobile sticky CTA --}}
    @if ($car->status !== 'sold')
        <div class="fixed inset-x-0 bottom-0 z-40 flex items-center gap-3 border-t border-white/60 bg-white/75 p-3 backdrop-blur-2xl sm:hidden">
            <div class="min-w-0 flex-1"><p class="truncate text-xs text-neutral-500">{{ $car->title }}</p><p class="font-display text-lg font-extrabold text-ink-900">{{ $car->price_formatted }}</p></div>
            <a href="tel:{{ config('motoworld.phone_e164') }}" class="btn-ghost px-3.5" aria-label="Call"><x-icon name="phone" class="size-5"/></a>
            <a href="{{ route('enquiry', $car) }}" wire:navigate class="btn-primary">Enquire</a>
        </div>
    @endif
</div>
