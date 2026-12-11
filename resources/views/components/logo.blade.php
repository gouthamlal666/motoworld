@props(['dark' => false, 'class' => 'h-14'])
{{-- WebP sized for the header/footer at 2x (the full PNGs are kept for emails and printed invoices) --}}
<img src="{{ asset($dark ? 'images/logo-light.webp' : 'images/logo.webp') }}" alt="Moto World – Driven by Trust" width="280" height="200" decoding="async" @if ($dark) loading="lazy" @endif {{ $attributes->merge(['class' => $class.' w-auto select-none']) }}>
