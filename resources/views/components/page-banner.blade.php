@props([
    'title',
    'subtitle' => null,
    'image' => null,
    'crumbs' => [],          // ['Label' => url|null, ...] — last item is the current page
    'overlap' => false,      // extra bottom space for content that overlaps the banner
])
@php
    $image ??= 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=2000&q=70';
@endphp
<section {{ $attributes->merge(['class' => 'relative isolate overflow-hidden bg-ink-950']) }}>
    @php($srcset = \App\Support\Img::srcset($image, [828, 1280, 1920], 70))
    <img src="{{ \App\Support\Img::url($image, 1920, 70) }}" @if ($srcset) srcset="{{ $srcset }}" sizes="100vw" @endif alt="" class="parallax-img absolute inset-0 -z-20 size-full object-cover" fetchpriority="high" decoding="async">
    <div class="absolute inset-0 -z-10 bg-ink-950/70"></div>

    <div @class(['container-x relative py-16 text-center sm:py-20', 'pb-40 sm:pb-44' => $overlap])>
        <h1 class="font-display text-4xl font-extrabold tracking-tight text-white sm:text-5xl" data-split>{{ $title }}</h1>
        @if ($subtitle)
            <p class="mx-auto mt-4 max-w-2xl text-base text-neutral-300 sm:text-lg" data-reveal data-reveal-delay="250">{{ $subtitle }}</p>
        @endif

        @if ($crumbs)
            <nav aria-label="Breadcrumb" class="mt-6 flex justify-center" data-reveal="fade" data-reveal-delay="400">
                <ol class="glass-dark inline-flex flex-wrap items-center justify-center gap-x-2 gap-y-1 rounded-full px-5 py-2 text-sm">
                    <li><a href="{{ route('home') }}" wire:navigate class="font-medium text-neutral-300 transition hover:text-white">Home</a></li>
                    @foreach ($crumbs as $label => $url)
                        <li aria-hidden="true" class="text-brand-400">|</li>
                        <li>
                            @if ($loop->last || ! $url)
                                <span aria-current="page" class="font-semibold text-brand-400">{{ $label }}</span>
                            @else
                                <a href="{{ $url }}" wire:navigate class="font-medium text-neutral-300 transition hover:text-white">{{ $label }}</a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        {{ $slot }}
    </div>
</section>
