<div>
    {{-- HERO — "showroom": the car is the message. One short line, the stock does the talking. --}}
    @php
        $slides = $heroCars->map(fn ($c) => [
            'img' => \App\Support\Img::url($c->cover_url, 1920, 75),
            'srcset' => \App\Support\Img::srcset($c->cover_url, [828, 1280, 1920], 75),
            'thumb' => \App\Support\Img::url($c->cover_thumb_url, 320),
            'title' => $c->year.' '.$c->title,
            'price' => $c->price_formatted,
            'variant' => $c->variant,
            'meta' => $c->mileage_formatted.' · '.$c->transmission,
            'specs' => array_values(array_filter([$c->mileage_formatted, $c->fuel_type, $c->transmission, $c->body_type])),
            'url' => route('cars.show', $c),
        ])->filter(fn ($s) => $s['img'])->values();
    @endphp
    <section wire:ignore class="relative" aria-label="Featured cars"
             x-data="{
                slides: @js($slides), i: 0, paused: false, t: 0, duration: 7000, raf: null, last: 0, ready: [0],
                still: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                init() {
                    // Fetch the next slide's photo once the page has finished loading.
                    const warm = () => this.prepare(1);
                    document.readyState === 'complete' ? setTimeout(warm, 1500) : window.addEventListener('load', () => setTimeout(warm, 1500), { once: true });
                    if (this.slides.length > 1 && ! this.still) this.raf = requestAnimationFrame(ts => this.tick(ts));
                },
                prepare(n) { n = n % this.slides.length; if (! this.ready.includes(n)) this.ready.push(n) },
                tick(ts) {
                    if (! this.last) this.last = ts;
                    if (! this.paused && ! document.hidden) { this.t += ts - this.last; if (this.t >= this.duration) this.next() }
                    this.last = ts; this.raf = requestAnimationFrame(t => this.tick(t));
                },
                next() { this.go((this.i + 1) % this.slides.length) },
                prev() { this.go((this.i - 1 + this.slides.length) % this.slides.length) },
                go(n) { this.prepare(n); this.prepare(n + 1); this.i = n; this.t = 0 },
                destroy() { cancelAnimationFrame(this.raf) },
             }"
             @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false"
             @keydown.arrow-right="next()" @keydown.arrow-left="prev()">
        <div class="relative isolate h-[min(68svh,560px)] min-h-[480px] sm:h-[min(80svh,760px)] sm:min-h-[560px] lg:h-[min(88svh,880px)] lg:min-h-[600px] overflow-hidden bg-ink-950"
             x-on:touchstart.passive="$el._x = $event.touches[0].clientX"
             x-on:touchend.passive="const d = $event.changedTouches[0].clientX - $el._x; if (Math.abs(d) > 50) d < 0 ? next() : prev()">

            {{-- Photos: the first is in the HTML (LCP: found instantly, high priority).
                 The rest get their src only when they're next, so the page doesn't download 5 big photos up front. --}}
            @foreach ($slides as $n => $s)
                @if ($n === 0)
                    <img src="{{ $s['img'] }}" @if ($s['srcset']) srcset="{{ $s['srcset'] }}" sizes="100vw" @endif alt="{{ $s['title'] }}"
                         fetchpriority="high" decoding="async" width="1920" height="1080"
                         class="absolute inset-0 -z-20 size-full object-cover transition-opacity duration-[1200ms] ease-out"
                         :class="i === 0 ? 'opacity-100' + (still ? '' : ' animate-kenburns') : 'opacity-0'">
                @else
                    <template x-if="ready.includes({{ $n }})">
                        <img :src="slides[{{ $n }}].img" :srcset="slides[{{ $n }}].srcset || null" sizes="100vw" :alt="slides[{{ $n }}].title" decoding="async"
                             class="absolute inset-0 -z-20 size-full object-cover transition-opacity duration-[1200ms] ease-out"
                             :class="i === {{ $n }} ? 'opacity-100' + (still ? '' : ' animate-kenburns') : 'opacity-0'">
                    </template>
                @endif
            @endforeach
            @if ($slides->isEmpty())
                <div class="absolute inset-0 -z-20 bg-[radial-gradient(ellipse_at_top_left,#3a0d0c,transparent_60%),radial-gradient(ellipse_at_bottom_right,#1f1f1f,#0a0a0a)]"></div>
            @endif
            {{-- Light scrims: only where text sits, so the car stays the hero --}}
            <div class="absolute inset-x-0 top-0 -z-10 h-1/2 bg-gradient-to-b from-ink-950/70 via-ink-950/25 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 -z-10 h-2/3 bg-gradient-to-t from-ink-950/90 via-ink-950/40 to-transparent"></div>
            <div class="absolute inset-y-0 left-0 -z-10 hidden w-1/2 bg-gradient-to-r from-ink-950/50 to-transparent lg:block"></div>

            {{-- Headline: three words and two actions --}}
            <div class="container-x relative flex h-full flex-col justify-end gap-4 pt-6 pb-12 sm:gap-6 sm:pb-16 lg:pb-20">
                {{-- Thumbnail rail with autoplay progress (wide screens), top right --}}
                <div x-show="slides.length > 1" class="hero-in absolute top-14 right-8 hidden flex-col gap-2 xl:flex" style="--d:300ms" role="tablist" aria-label="Choose a featured car">
                    <template x-for="(s, n) in slides" :key="'t'+n">
                        <button type="button" @click="go(n)" role="tab" :aria-selected="i === n" :aria-label="s.title"
                                class="relative h-14 w-24 overflow-hidden rounded-xl ring-2 transition" :class="i === n ? 'ring-white shadow-xl' : 'opacity-50 ring-white/0 hover:opacity-100'">
                            <img :src="s.thumb" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                            <span x-show="i === n && ! still" class="absolute inset-x-0 bottom-0 h-1 origin-left bg-brand-500" :style="`transform: scaleX(${Math.min(t / duration, 1)})`"></span>
                        </button>
                    </template>
                </div>

                {{-- Headline + actions: one compact row sitting on the featured card --}}
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <h1 class="hero-in font-display text-3xl leading-none font-extrabold tracking-tight text-white drop-shadow-[0_2px_12px_rgb(0_0_0/.35)] sm:text-4xl lg:text-5xl" style="--d:80ms">
                        Driven by <span class="text-crimson">trust.</span>
                    </h1>
                    <div class="hero-in grid grid-cols-2 gap-2.5 sm:flex sm:shrink-0" style="--d:220ms">
                        <a href="#inventory" class="btn-primary group px-4 py-3 whitespace-nowrap sm:px-5"><span class="sm:hidden">View {{ $inStock }} cars</span><span class="hidden sm:inline">{{ $inStock }} cars in stock</span><x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1"/></a>
                        <a href="{{ route('sell') }}" wire:navigate class="btn bg-white px-4 py-3 whitespace-nowrap text-ink-950 shadow-lg hover:bg-neutral-100 sm:px-5">Sell your car</a>
                    </div>
                </div>

                {{-- Featured car — full-width glass card synced with the slideshow --}}
                <template x-if="slides.length">
                    <div class="hero-in glass-dark w-full rounded-3xl p-3 sm:p-4" style="--d:360ms">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
                            <a :href="slides[i].url" wire:navigate class="group flex min-w-0 flex-1 items-center gap-4">
                                <div class="relative hidden h-20 w-32 shrink-0 overflow-hidden rounded-2xl sm:block">
                                    <template x-for="(s, n) in slides" :key="'c'+n">
                                        <img :src="s.thumb" alt="" decoding="async" class="absolute inset-0 size-full object-cover transition duration-500" :class="i === n ? 'opacity-100' : 'opacity-0'">
                                    </template>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="badge bg-brand-500 text-[10px] text-white">Featured</span>
                                        <span class="text-xs font-medium text-neutral-400" x-text="(i + 1) + ' / ' + slides.length"></span>
                                    </div>
                                    <p class="mt-1 line-clamp-2 font-display text-base leading-tight font-bold text-white sm:text-xl" x-text="slides[i].title"></p>
                                    <p class="truncate text-sm text-neutral-300" x-show="slides[i].variant" x-text="slides[i].variant"></p>
                                    <ul class="mt-2 hidden flex-wrap gap-1.5 md:flex">
                                        <template x-for="spec in slides[i].specs" :key="spec">
                                            <li class="rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-medium text-neutral-200" x-text="spec"></li>
                                        </template>
                                    </ul>
                                    <p class="mt-1 truncate text-xs text-neutral-400 md:hidden" x-text="slides[i].meta"></p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="hidden text-[11px] font-medium tracking-wider text-neutral-400 uppercase sm:block">Price</p>
                                    <p class="font-display text-xl font-extrabold text-white sm:text-3xl" x-text="slides[i].price"></p>
                                </div>
                                <span class="hidden shrink-0 items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-ink-950 transition group-hover:bg-brand-500 group-hover:text-white sm:inline-flex">View car <x-icon name="arrow-right" class="size-4"/></span>
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-ink-950 sm:hidden"><x-icon name="arrow-right" class="size-4"/></span>
                            </a>

                            <div class="flex items-center justify-center gap-1.5 xl:hidden">
                                <template x-for="(s, n) in slides" :key="'d'+n">
                                    <button type="button" @click="go(n)" class="h-1.5 rounded-full transition-all" :class="i === n ? 'w-6 bg-white' : 'w-1.5 bg-white/40 hover:bg-white/70'" :aria-label="'Show ' + s.title"></button>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>

    {{-- Quick search (tucks under the hero) --}}
    <div id="search" class="container-x relative z-10 -mt-7 sm:-mt-9">
        <form wire:submit="$refresh" x-on:submit="document.getElementById('inventory').scrollIntoView({behavior:'smooth'})"
              class="glass hero-in rounded-3xl p-3 sm:p-4" style="--d:320ms">
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr_auto]">
                <label class="relative sm:col-span-2 lg:col-span-1">
                    <span class="sr-only">Search</span>
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-neutral-400"/>
                    <input type="search" wire:model.live.debounce.400ms="q" placeholder="Search make or model…" class="h-14 w-full rounded-2xl border-0 bg-white/70 ring-1 ring-black/5 pr-3 pl-12 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </label>
                <select wire:model.live="make" class="h-14 rounded-2xl border-0 bg-white/70 ring-1 ring-black/5 px-4 text-sm font-medium focus:ring-2 focus:ring-brand-500 focus:outline-none" aria-label="Make">
                    <option value="">Any make</option>
                    @foreach ($this->facets['makes'] as $m => $count)<option value="{{ $m }}">{{ $m }} ({{ $count }})</option>@endforeach
                </select>
                <select wire:model.live="fuel" class="h-14 rounded-2xl border-0 bg-white/70 ring-1 ring-black/5 px-4 text-sm font-medium focus:ring-2 focus:ring-brand-500 focus:outline-none" aria-label="Fuel type">
                    <option value="">Any fuel</option>
                    @foreach (\App\Models\Car::FUELS as $f)<option value="{{ $f }}">{{ $f }}</option>@endforeach
                </select>
                <select wire:change="setPrice(0, $event.target.value)" class="h-14 rounded-2xl border-0 bg-white/70 ring-1 ring-black/5 px-4 text-sm font-medium focus:ring-2 focus:ring-brand-500 focus:outline-none" aria-label="Max price">
                    <option value="50000" @selected($priceMax == 50000)>Any price</option>
                    @foreach ([5000, 8000, 10000, 15000, 20000] as $p)<option value="{{ $p }}" @selected($priceMax == $p)>Up to £{{ number_format($p) }}</option>@endforeach
                </select>
                <button class="btn-primary h-14 rounded-2xl px-8 sm:col-span-2 lg:col-span-1"><x-icon name="search" class="size-5"/>Search</button>
            </div>
            <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2 px-2 text-xs font-medium text-neutral-500" data-stagger="fade">
                @foreach (['HPI checked', 'Multi-point inspection', 'Finance available', 'Part exchange welcome'] as $usp)
                    <li class="inline-flex items-center gap-1.5"><x-icon name="check-circle" class="size-4 text-brand-500"/>{{ $usp }}</li>
                @endforeach
            </ul>
        </form>
    </div>

    {{-- INVENTORY --}}
    <section id="inventory" class="container-x scroll-mt-28 pt-16" x-data="{ filtersOpen: false }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow" data-reveal="fade">Our stock</p>
                <h2 class="section-title mt-1" data-split>Used cars for sale</h2>
                <p class="mt-1 text-sm text-neutral-500" wire:loading.remove wire:target="q,make,fuel,transmission,body,yearFrom,yearTo,setPrice,sort,clearFilters">
                    Showing <strong class="text-neutral-700">{{ $cars->total() }}</strong> {{ Str::plural('car', $cars->total()) }}
                </p>
                <p class="mt-1 text-sm text-neutral-500" wire:loading wire:target="q,make,fuel,transmission,body,yearFrom,yearTo,setPrice,sort,clearFilters">Updating…</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="filtersOpen = true" class="btn-ghost btn-sm lg:hidden">
                    <x-icon name="adjustments" class="size-4"/>Filters
                    @if ($this->activeFilterCount)<span class="grid size-5 place-items-center rounded-full bg-brand-500 text-[10px] text-white">{{ $this->activeFilterCount }}</span>@endif
                </button>
                <label class="sr-only" for="sort">Sort by</label>
                <select id="sort" wire:model.live="sort" class="input !w-auto !py-2 text-sm">
                    <option value="newest">Recommended</option>
                    <option value="price_asc">Price: low to high</option>
                    <option value="price_desc">Price: high to low</option>
                    <option value="mileage">Lowest mileage</option>
                    <option value="year">Newest year</option>
                </select>
            </div>
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-[280px_1fr]">
            {{-- Filters sidebar / mobile drawer --}}
            <div x-show="filtersOpen" x-transition.opacity class="fixed inset-0 z-50 bg-ink-950/50 lg:hidden" @click="filtersOpen=false" x-cloak></div>
            <aside :class="filtersOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                   class="fixed inset-y-0 left-0 z-50 w-[86%] max-w-sm -translate-x-full overflow-y-auto bg-white/85 p-6 shadow-2xl backdrop-blur-2xl transition-transform duration-300 lg:glass lg:sticky lg:top-32 lg:z-0 lg:w-auto lg:max-w-none lg:translate-x-0 lg:self-start lg:rounded-3xl lg:p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-bold text-ink-900">Filter cars</h3>
                    <div class="flex items-center gap-1">
                        @if ($this->activeFilterCount)
                            <button type="button" wire:click="clearFilters" class="rounded-lg px-2 py-1 text-xs font-semibold text-brand-600 hover:bg-brand-50">Clear all</button>
                        @endif
                        <button type="button" @click="filtersOpen=false" class="grid size-8 place-items-center rounded-lg hover:bg-neutral-100 lg:hidden" aria-label="Close filters"><x-icon name="x" class="size-5"/></button>
                    </div>
                </div>

                <div class="mt-5 space-y-5">
                    <div>
                        <label class="label" for="f-make">Make</label>
                        <select id="f-make" wire:model.live="make" class="input">
                            <option value="">All makes</option>
                            @foreach ($this->facets['makes'] as $m => $count)<option value="{{ $m }}">{{ $m }} ({{ $count }})</option>@endforeach
                        </select>
                    </div>

                    <fieldset>
                        <legend class="label">Fuel type</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Models\Car::FUELS as $f)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="fuel" value="{{ $f }}" class="peer sr-only">
                                    <span class="inline-block rounded-lg border border-white/80 bg-white/60 px-3 py-1.5 text-xs font-medium text-neutral-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 hover:border-neutral-300">{{ $f }}</span>
                                </label>
                            @endforeach
                            @if ($fuel)<button type="button" wire:click="$set('fuel','')" class="text-xs text-neutral-400 underline hover:text-neutral-600">any</button>@endif
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="label">Gearbox</legend>
                        <div class="grid grid-cols-3 gap-1 rounded-xl bg-black/5 p-1">
                            @foreach (['' => 'Any', 'Manual' => 'Manual', 'Automatic' => 'Auto'] as $val => $lbl)
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="transmission" value="{{ $val }}" class="peer sr-only">
                                    <span class="block rounded-lg py-1.5 text-center text-xs font-semibold text-neutral-500 transition peer-checked:bg-white peer-checked:text-ink-900 peer-checked:shadow-sm">{{ $lbl }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div>
                        <label class="label" for="f-body">Body type</label>
                        <select id="f-body" wire:model.live="body" class="input">
                            <option value="">Any body type</option>
                            @foreach ($this->facets['bodies'] as $b => $count)<option value="{{ $b }}">{{ $b }} ({{ $count }})</option>@endforeach
                        </select>
                    </div>

                    <fieldset>
                        <legend class="label">Year</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <select wire:model.live="yearFrom" class="input" aria-label="Year from">
                                <option value="">From</option>
                                @foreach (array_reverse($this->facets['years']) as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
                            </select>
                            <select wire:model.live="yearTo" class="input" aria-label="Year to">
                                <option value="">To</option>
                                @foreach ($this->facets['years'] as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
                            </select>
                        </div>
                    </fieldset>

                    <fieldset x-data="{ min: {{ $priceMin }}, max: {{ $priceMax }}, ceil: {{ \App\Livewire\Home::PRICE_CEILING }},
                                       fmt(v) { return '£' + Number(v).toLocaleString('en-GB') + (v >= this.ceil ? '+' : '') },
                                       commit() { $wire.setPrice(this.min, this.max) } }"
                              wire:key="price-{{ $priceMin }}-{{ $priceMax }}">
                        <legend class="label flex w-full justify-between"><span>Price</span><span class="font-normal text-neutral-500" x-text="fmt(min) + ' – ' + fmt(max)"></span></legend>
                        <div class="relative mt-3 h-6">
                            <div class="absolute top-1/2 h-1.5 w-full -translate-y-1/2 rounded-full bg-neutral-200"></div>
                            <div class="absolute top-1/2 h-1.5 -translate-y-1/2 rounded-full bg-brand-500" :style="`left:${min/ceil*100}%; right:${100-max/ceil*100}%`"></div>
                            <input type="range" class="range-dual" min="0" :max="ceil" step="500" x-model.number="min" @input="if (min > max - 500) min = max - 500" @change="commit()" aria-label="Minimum price">
                            <input type="range" class="range-dual" min="0" :max="ceil" step="500" x-model.number="max" @input="if (max < min + 500) max = min + 500" @change="commit()" aria-label="Maximum price">
                        </div>
                        <div class="mt-2 flex justify-between text-[11px] text-neutral-400"><span>£0</span><span>£50,000+</span></div>
                    </fieldset>
                </div>

                <button type="button" @click="filtersOpen=false" class="btn-primary mt-6 w-full lg:hidden">Show {{ $cars->total() }} cars</button>
            </aside>

            {{-- Results --}}
            <div>
                @if ($this->activeFilterCount)
                    <div class="mb-5 flex flex-wrap items-center gap-2">
                        @foreach (array_filter(['q' => $q ? "“{$q}”" : null, 'make' => $make, 'fuel' => $fuel, 'transmission' => $transmission, 'body' => $body, 'yearFrom' => $yearFrom ? "From {$yearFrom}" : null, 'yearTo' => $yearTo ? "To {$yearTo}" : null]) as $prop => $label)
                            <button type="button" wire:click="$set('{{ $prop }}', '')" class="chip hover:bg-neutral-200">{{ $label }} <x-icon name="x" class="size-3"/></button>
                        @endforeach
                        @if ($priceMin > 0 || $priceMax < \App\Livewire\Home::PRICE_CEILING)
                            <button type="button" wire:click="setPrice(0, {{ \App\Livewire\Home::PRICE_CEILING }})" class="chip hover:bg-neutral-200">£{{ number_format($priceMin) }} – £{{ number_format($priceMax) }} <x-icon name="x" class="size-3"/></button>
                        @endif
                    </div>
                @endif

                <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3 transition-opacity" wire:loading.class="opacity-50" wire:target="q,make,fuel,transmission,body,yearFrom,yearTo,setPrice,sort,clearFilters,gotoPage,nextPage,previousPage">
                    @forelse ($cars as $car)
                        <x-car-card :car="$car" wire:key="car-{{ $car->id }}"/>
                    @empty
                        <div class="col-span-full rounded-2xl border-2 border-dashed border-neutral-200 bg-white px-6 py-16 text-center">
                            <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-neutral-100 text-neutral-400"><x-icon name="search" class="size-7"/></div>
                            <h3 class="mt-4 font-display text-lg font-bold text-ink-900">No cars match those filters</h3>
                            <p class="mt-1 text-sm text-neutral-500">Try widening your search — or tell us what you're after and we'll find it for you.</p>
                            <div class="mt-6 flex justify-center gap-2">
                                <button type="button" wire:click="clearFilters" class="btn-dark btn-sm">Clear filters</button>
                                <a href="{{ route('contact') }}" wire:navigate class="btn-ghost btn-sm">Request a car</a>
                            </div>
                        </div>
                    @endforelse
                </div>
                <div class="mt-8">{{ $cars->links(data: ['scrollTo' => '#inventory']) }}</div>
            </div>
        </div>
    </section>

    {{-- WHY BUY --}}
    @php
        $why = [
            ['truck', 'Home delivery', 'We deliver nationwide, straight to your driveway.', 'Can’t make it to Chelmsford? We’ll deliver your car anywhere in mainland UK. Your car arrives freshly valeted with a full tank-to-get-you-going, all paperwork and both keys where supplied. Delivery costs are quoted upfront — no surprises.'],
            ['shield', config('motoworld.warranty_days').'-day warranty', 'Every car is covered by '.config('motoworld.warranty_provider').'.', 'Every car comes with a '.config('motoworld.warranty_days').'-day '.config('motoworld.warranty_provider').' warranty covering mechanical and electrical components, with nationwide repair-garage coverage. Extended cover options are available — just ask.'],
            ['clipboard', 'Detailed inspection', 'A thorough multi-point check before sale.', 'Our technicians check tyres, brakes, suspension, fluids, electrics, bodywork and interior, then road test every car. Anything that doesn’t meet our standard is put right before the car goes on sale.'],
            ['banknotes', 'Flexible finance', 'Spread the cost with options to suit you.', 'We work with a panel of lenders to find finance that fits your budget, including options for a range of credit histories. Choose “Interested in finance” on any enquiry and we’ll talk you through it. Finance is subject to status.'],
            ['chat', 'Real people, real support', 'Friendly help before and after you buy.', 'You’ll deal directly with the people who choose and prepare our cars. Call, email or message us and you’ll get a straight answer — and we’re still here after you drive away.'],
            ['check-circle', 'HPI clear, always', 'Full history checks on every vehicle.', 'Every car is HPI checked for outstanding finance, write-off records, stolen markers and mileage discrepancies, so you can buy with complete confidence.'],
        ];
    @endphp
    <section class="relative isolate mt-24 overflow-hidden bg-ink-950 py-24" x-data="{ open: null }">
        <div class="animate-drift pointer-events-none absolute -top-40 left-1/2 -z-10 size-[36rem] -translate-x-1/2 rounded-full bg-brand-600/20 blur-3xl" aria-hidden="true"></div>
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center">
                <p class="eyebrow !text-brand-400" data-reveal="fade">Why Motoworld</p>
                <h2 class="section-title mt-2 !text-white" data-split>Buying a used car, without the worry</h2>
                <p class="mt-3 text-neutral-400" data-reveal data-reveal-delay="250">Small, independent and fussy about what we sell. Here’s what you get with every car.</p>
            </div>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-stagger>
                @foreach ($why as $i => [$icon, $title, $summary])
                    <button type="button" @click="open = {{ $i }}" class="glass-dark group flex flex-col items-start rounded-3xl p-6 text-left transition duration-300 hover:-translate-y-1 hover:border-brand-500/40 hover:bg-white/[.09]">
                        <span class="grid size-12 place-items-center rounded-2xl border border-brand-500/30 bg-gradient-to-b from-brand-500/25 to-brand-500/5 text-brand-400 shadow-[0_0_24px_-4px_rgb(179_41_39/.6)] transition group-hover:from-brand-400 group-hover:to-brand-600 group-hover:text-white"><x-icon :name="$icon" class="size-6"/></span>
                        <h3 class="mt-5 font-display text-lg font-bold text-white">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm text-neutral-400">{{ $summary }}</p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-400">Learn more <x-icon name="arrow-right" class="size-4"/></span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Modal --}}
        <template x-teleport="body">
            <div x-show="open !== null" x-cloak @keydown.escape.window="open = null" class="fixed inset-0 z-[90] grid place-items-center p-4" role="dialog" aria-modal="true">
                <div x-show="open !== null" x-transition.opacity class="absolute inset-0 bg-ink-950/60 backdrop-blur-sm" @click="open = null"></div>
                @foreach ($why as $i => [$icon, $title, $summary, $detail])
                    <div x-show="open === {{ $i }}" x-transition x-trap.noscroll="open === {{ $i }}" class="glass relative w-full max-w-lg rounded-3xl !bg-white/85 p-8">
                        <button type="button" @click="open = null" class="absolute top-4 right-4 grid size-9 place-items-center rounded-full hover:bg-neutral-100" aria-label="Close"><x-icon name="x" class="size-5"/></button>
                        <span class="grid size-14 place-items-center rounded-2xl bg-brand-500 text-white"><x-icon :name="$icon" class="size-7"/></span>
                        <h3 class="mt-5 font-display text-2xl font-bold text-ink-900">{{ $title }}</h3>
                        <p class="mt-3 leading-relaxed text-neutral-600">{{ $detail }}</p>
                        <div class="mt-6 flex gap-2">
                            <a href="#inventory" @click="open = null" class="btn-primary">Browse cars</a>
                            <a href="tel:{{ config('motoworld.phone_e164') }}" class="btn-ghost"><x-icon name="phone" class="size-4"/>Call us</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </template>
    </section>

    {{-- REVIEWS — dark band: rating + Google CTA on the left, swipeable review cards on the right --}}
    @if ($testimonials->isNotEmpty())
    @php
        $avg = round($testimonials->avg('rating'), 1);
        $reviews = $testimonials->sortByDesc('is_featured')->values();
        $googleUrl = config('motoworld.google_review_url')
            ?: 'https://www.google.com/search?q='.urlencode(config('motoworld.company_name').' '.config('motoworld.location').' reviews');
        $star = '<path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>';
        $googleG = '<svg viewBox="0 0 48 48" aria-hidden="true" class="size-5"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>';
    @endphp
    <section class="overflow-x-clip py-16 sm:py-20" aria-labelledby="reviews-title">
        <div class="container-x grid items-stretch gap-6 lg:grid-cols-[minmax(0,360px)_1fr] lg:gap-8">
            {{-- Rating + CTA (dark panel so the Google button stands out) --}}
            <div class="relative isolate flex flex-col overflow-clip rounded-[2rem] bg-ink-950 p-7 sm:p-8" data-reveal="clip">
                <div class="animate-drift pointer-events-none absolute -top-24 -left-24 -z-10 size-72 rounded-full bg-brand-600/30 blur-3xl"></div>
                <div class="pointer-events-none absolute -right-20 -bottom-24 -z-10 size-60 rounded-full bg-brand-500/15 blur-3xl"></div>
                <p class="eyebrow !text-brand-400">Reviews</p>
                <h2 id="reviews-title" class="mt-2 font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl" data-split>Loved by drivers across Essex</h2>

                <div class="mt-6 mb-8 flex items-end gap-4">
                    <p class="font-display text-6xl leading-none font-extrabold text-white tabular-nums" data-count>{{ number_format($avg, 1) }}</p>
                    <div class="pb-1">
                        <div class="flex gap-0.5">
                            @for ($s = 1; $s <= 5; $s++)<svg class="size-5 {{ $s <= round($avg) ? 'text-[#fbbc04]' : 'text-white/20' }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $star !!}</svg>@endfor
                        </div>
                        <p class="mt-1 text-sm text-neutral-400">from {{ $testimonials->count() }} {{ Str::plural('review', $testimonials->count()) }}</p>
                    </div>
                </div>

                <div class="mt-8 rounded-3xl border border-white/10 bg-white/[.05] p-5 backdrop-blur lg:mt-auto">
                    <p class="font-semibold text-white">Bought a car from us?</p>
                    <p class="mt-1 text-sm text-neutral-400">A quick Google review helps other drivers choose with confidence. It takes under a minute.</p>
                    <a href="{{ $googleUrl }}" target="_blank" rel="noopener" class="group mt-4 flex w-full items-center justify-center gap-2.5 rounded-2xl bg-white px-4 py-3.5 font-semibold whitespace-nowrap text-ink-950 shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl">
                        {!! $googleG !!} Review us on Google
                        <x-icon name="external" class="size-4 text-neutral-400 transition group-hover:text-ink-950"/>
                    </a>
                </div>
            </div>

            {{-- Cards --}}
            <div class="flex min-w-0 flex-col" x-data="{
                    atStart: true, atEnd: false,
                    update() { const t = this.$refs.track; this.atStart = t.scrollLeft < 8; this.atEnd = t.scrollLeft + t.clientWidth >= t.scrollWidth - 8 },
                    scroll(dir) { const t = this.$refs.track; t.scrollBy({ left: dir * (t.querySelector('article').offsetWidth + 16), behavior: 'smooth' }) },
                 }" x-init="update()">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-neutral-500">What our customers say</p>
                    <div class="flex gap-2">
                    <button type="button" @click="scroll(-1)" :disabled="atStart" class="grid size-11 place-items-center rounded-full border border-neutral-200 bg-white text-ink-900 shadow-sm transition hover:border-neutral-300 disabled:opacity-40" aria-label="Previous reviews"><x-icon name="chevron-left" class="size-5"/></button>
                    <button type="button" @click="scroll(1)" :disabled="atEnd" class="grid size-11 place-items-center rounded-full border border-neutral-200 bg-white text-ink-900 shadow-sm transition hover:border-neutral-300 disabled:opacity-40" aria-label="More reviews"><x-icon name="chevron-right" class="size-5"/></button>
                    </div>
                </div>
                <div x-ref="track" @scroll.debounce.50ms="update()" class="no-scrollbar relative -mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth scroll-px-4 px-4 py-2 sm:mx-0 sm:scroll-px-0 sm:px-0" tabindex="0" aria-label="Customer reviews">
                    @foreach ($reviews as $t)
                        <article x-data="{ more: false }" data-reveal="right" class="flex w-[85%] shrink-0 snap-start flex-col rounded-3xl border border-neutral-200 bg-white p-6 shadow-[0_1px_3px_rgb(0_0_0/.06)] transition hover:shadow-[0_12px_30px_-12px_rgb(0_0_0/.18)] sm:w-[340px]">
                            <div class="flex items-center justify-between">
                                <div class="flex gap-0.5">
                                    @for ($s = 1; $s <= 5; $s++)<svg class="size-4 {{ $s <= $t->rating ? 'text-[#fbbc04]' : 'text-neutral-200' }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $star !!}</svg>@endfor
                                    <span class="sr-only">{{ $t->rating }} out of 5 stars</span>
                                </div>
                                <svg class="size-8 text-brand-500/20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4.58 17.32C3.55 16.23 3 15 3 13.01c0-3.5 2.46-6.64 6.03-8.19l.9 1.38C6.6 8 5.94 10.38 5.68 11.87c.54-.28 1.24-.38 1.93-.31 1.8.17 3.23 1.65 3.23 3.49a3.5 3.5 0 0 1-3.5 3.5c-1.07 0-2.1-.49-2.76-1.23Zm10 0C13.55 16.23 13 15 13 13.01c0-3.5 2.46-6.64 6.03-8.19l.9 1.38c-3.33 1.8-3.99 4.18-4.25 5.67.54-.28 1.24-.38 1.93-.31 1.8.17 3.23 1.65 3.23 3.49a3.5 3.5 0 0 1-3.5 3.5c-1.07 0-2.1-.49-2.76-1.23Z"/></svg>
                            </div>
                            <p class="mt-4 flex-1 text-[15px] leading-relaxed text-neutral-700" :class="more ? '' : 'line-clamp-5'">{{ $t->body }}</p>
                            @if (Str::length($t->body) > 220)
                                <button type="button" @click="more = !more" class="mt-2 self-start text-sm font-semibold text-brand-600 hover:text-brand-700" x-text="more ? 'Show less' : 'Read more'"></button>
                            @endif
                            <footer class="mt-6 flex items-center gap-3 border-t border-neutral-100 pt-4">
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-brand-700 font-bold text-white">{{ Str::upper(Str::substr($t->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-ink-900">{{ $t->name }}</p>
                                    <p class="truncate text-xs text-neutral-500">{{ collect([$t->vehicle ? 'Bought a '.$t->vehicle : null, $t->location])->filter()->implode(' · ') ?: $t->created_at->format('F Y') }}</p>
                                </div>
                            </footer>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @endif
</div>
