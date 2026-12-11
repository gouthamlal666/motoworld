<x-layouts.app title="Gallery" description="Photos and videos from Motoworld in Chelmsford — our cars, happy customers and handovers.">
    <x-page-banner title="Gallery" subtitle="Our cars, our customers, our showroom." image="https://images.unsplash.com/photo-1494976388531-d1058494cdd8?auto=format&fit=crop&w=2000&q=70"/>

    <section class="container-x py-10 sm:py-14"
             x-data="{
                items: @js($items->map->toLightbox()->values()),
                filter: 'all', limit: 24, step: 24, open: null,
                get list() {
                    return this.items.filter(i => this.filter === 'all' || (this.filter === 'image' || this.filter === 'video' ? i.type === this.filter : i.category === this.filter));
                },
                shown(id) { const n = this.list.findIndex(i => i.id === id); return n > -1 && n < this.limit },
                setFilter(f) { this.filter = f; this.limit = this.step },
                show(id) { this.open = this.list.findIndex(i => i.id === id); document.documentElement.classList.add('overflow-hidden'); history.replaceState(null, '', '#item-' + id) },
                close() { this.open = null; document.documentElement.classList.remove('overflow-hidden'); history.replaceState(null, '', location.pathname + location.search) },
                go(d) { if (this.open === null) return; this.open = (this.open + d + this.list.length) % this.list.length; history.replaceState(null, '', '#item-' + this.current.id) },
                get current() { return this.open === null ? null : this.list[this.open] },
                init() {
                    const m = location.hash.match(/^#item-(\d+)$/);
                    if (m && this.items.some(i => i.id === +m[1])) this.$nextTick(() => this.show(+m[1]));
                },
             }"
             @keydown.window.escape="open !== null && close()" @keydown.window.arrow-right="go(1)" @keydown.window.arrow-left="go(-1)">

        @if ($items->isEmpty())
            <div class="mx-auto max-w-md py-16 text-center">
                <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-neutral-100 text-neutral-400"><x-icon name="photo" class="size-8"/></span>
                <h2 class="mt-5 font-display text-xl font-bold text-ink-900">Gallery coming soon</h2>
                <p class="mt-2 text-neutral-500">In the meantime, take a look at the cars we have in stock.</p>
                <a href="{{ route('home') }}#inventory" class="btn-primary mt-6">View our cars</a>
            </div>
        @else
            {{-- Filters --}}
            <div class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0" role="tablist" aria-label="Filter gallery">
                @php
                    $filters = ['all' => ['All', $items->count()]];
                    if ($counts['image'] && $counts['video']) { $filters['image'] = ['Photos', $counts['image']]; $filters['video'] = ['Videos', $counts['video']]; }
                    foreach ($categories as $cat => $n) { $filters[$cat] = [$cat, $n]; }
                @endphp
                @foreach ($filters as $key => [$label, $n])
                    <button type="button" role="tab" @click="setFilter(@js($key))" :aria-selected="filter === @js($key)"
                            class="inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition"
                            :class="filter === @js($key) ? 'border-ink-900 bg-ink-900 text-white' : 'border-neutral-200 bg-white text-neutral-700 hover:border-neutral-300'">
                        @if ($key === 'video')<x-icon name="play" class="size-3.5"/>@endif{{ $label }}<span class="text-xs opacity-60">{{ $n }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Mosaic: featured items take a 2×2 tile, portrait photos a tall tile --}}
            <div class="mt-6 grid grid-flow-row-dense auto-rows-[150px] grid-cols-2 gap-2 sm:auto-rows-[200px] sm:gap-3 md:grid-cols-3 lg:auto-rows-[220px] lg:grid-cols-4">
                @foreach ($items as $item)
                    <button type="button" data-reveal="zoom" x-show="shown({{ $item->id }})" x-transition.opacity.duration.300ms @click="show({{ $item->id }})"
                            @class(['group relative overflow-hidden rounded-2xl bg-neutral-200 text-left focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/50',
                                    'col-span-2 row-span-2' => $item->is_featured,
                                    'row-span-2' => ! $item->is_featured && $item->is_portrait])
                            aria-label="{{ $item->type === 'video' ? 'Play video' : 'Open photo' }}{{ $item->title ? ': '.$item->title : '' }}">
                        @if ($item->thumb_url)
                            <img src="{{ $item->is_featured && $item->type === 'image' ? $item->url : $item->thumb_url }}" alt="{{ $item->title ?: ($item->caption ?: 'Motoworld gallery') }}" loading="lazy" decoding="async"
                                 @if ($item->width) width="{{ $item->width }}" height="{{ $item->height }}" @endif
                                 class="size-full object-cover transition duration-700 ease-out group-hover:scale-105">
                        @elseif ($item->type === 'video' && $item->url)
                            <video src="{{ $item->url }}#t=0.5" preload="metadata" muted playsinline class="size-full object-cover"></video>
                        @else
                            <div class="grid size-full place-items-center bg-ink-900 text-white/40"><x-icon name="film" class="size-10"/></div>
                        @endif
                        <span class="absolute inset-0 bg-gradient-to-t from-ink-950/75 via-ink-950/0 to-transparent opacity-0 transition duration-300 group-hover:opacity-100 group-focus-visible:opacity-100"></span>
                        @if ($item->type === 'video')
                            <span class="absolute inset-0 grid place-items-center"><span class="grid size-14 place-items-center rounded-full bg-white/90 text-ink-950 shadow-xl transition duration-300 group-hover:scale-110 group-hover:bg-brand-500 group-hover:text-white"><x-icon name="play" class="ml-1 size-6"/></span></span>
                        @endif
                        @if ($item->title)
                            <span class="absolute inset-x-0 bottom-0 translate-y-2 p-3 text-sm font-semibold text-white opacity-0 transition duration-300 group-hover:translate-y-0 group-hover:opacity-100 sm:p-4">{{ $item->title }}</span>
                        @endif
                    </button>
                @endforeach
            </div>

            <div class="mt-8 text-center" x-show="list.length > limit" x-cloak>
                <button type="button" @click="limit += step" class="btn-ghost">Show more <span class="text-neutral-400" x-text="'(' + (list.length - limit) + ')'"></span></button>
            </div>

            {{-- Lightbox --}}
            <div x-show="open !== null" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex flex-col bg-ink-950/95 backdrop-blur" role="dialog" aria-modal="true" aria-label="Gallery viewer"
                 x-on:touchstart.passive="$el._x = $event.touches[0].clientX" x-on:touchend.passive="const d = $event.changedTouches[0].clientX - $el._x; if (Math.abs(d) > 60) go(d < 0 ? 1 : -1)">
                <div class="flex items-center justify-between gap-4 px-4 py-3 text-white sm:px-6">
                    <p class="text-sm text-neutral-400"><span x-text="open + 1"></span> / <span x-text="list.length"></span></p>
                    <button type="button" @click="close()" class="grid size-11 place-items-center rounded-full bg-white/10 hover:bg-white/20" aria-label="Close"><x-icon name="x" class="size-6"/></button>
                </div>

                <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-20" @click.self="close()">
                    <template x-if="current">
                        <div class="flex size-full items-center justify-center" @click.self="close()">
                            <template x-if="current.type === 'image'">
                                <img :src="current.src" :alt="current.title || ''" class="max-h-full max-w-full rounded-lg object-contain shadow-2xl">
                            </template>
                            <template x-if="current.type === 'video' && current.embed">
                                <div class="aspect-video w-full max-w-5xl overflow-hidden rounded-xl bg-black shadow-2xl">
                                    <iframe :src="current.embed" class="size-full" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen title="Video"></iframe>
                                </div>
                            </template>
                            <template x-if="current.type === 'video' && ! current.embed">
                                <video :src="current.src" :poster="current.poster" controls autoplay playsinline class="max-h-full max-w-full rounded-xl bg-black shadow-2xl"></video>
                            </template>
                        </div>
                    </template>
                    <button type="button" @click="go(-1)" x-show="list.length > 1" class="absolute left-2 hidden size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:left-5 sm:grid" aria-label="Previous"><x-icon name="chevron-left" class="size-6"/></button>
                    <button type="button" @click="go(1)" x-show="list.length > 1" class="absolute right-2 hidden size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:right-5 sm:grid" aria-label="Next"><x-icon name="chevron-right" class="size-6"/></button>
                </div>

                <div class="px-4 py-4 text-center text-white sm:px-6" x-show="current && (current.title || current.caption || current.car)">
                    <p class="font-display text-lg font-bold" x-show="current?.title" x-text="current?.title"></p>
                    <p class="mx-auto mt-1 max-w-2xl text-sm text-neutral-300" x-show="current?.caption" x-text="current?.caption"></p>
                    <a x-show="current?.car" :href="current?.car?.url" class="mt-3 inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-950 hover:bg-brand-500 hover:text-white">
                        <span x-text="'View the ' + (current?.car?.title || 'car')"></span><x-icon name="arrow-right" class="size-4"/>
                    </a>
                </div>
            </div>
        @endif
    </section>

    <section class="container-x pb-16">
        <div data-reveal class="flex flex-col items-center justify-between gap-4 rounded-3xl bg-ink-900 px-6 py-8 text-center sm:flex-row sm:px-10 sm:text-left">
            <p class="font-display text-xl font-bold text-white sm:text-2xl">Like what you see?</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="{{ route('home') }}#inventory" class="btn-primary">Browse cars</a>
                <a href="{{ route('contact') }}" wire:navigate class="btn bg-white text-ink-950 hover:bg-neutral-100">Visit us</a>
            </div>
        </div>
    </section>
</x-layouts.app>
