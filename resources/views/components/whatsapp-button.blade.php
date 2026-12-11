{{-- Floating WhatsApp chat button. On a car page the chat opens with that car pre-filled. --}}
@php
    $number = preg_replace('/\D/', '', (string) config('motoworld.whatsapp'));
    $car = request()->route('car');
    $car = $car instanceof \App\Models\Car ? $car : null;
    $message = $car
        ? "Hi Motoworld, I'm interested in the {$car->year} {$car->title} ({$car->price_formatted}). Is it still available? ".route('cars.show', $car)
        : 'Hi Motoworld, I have a question about ';
    $href = 'https://wa.me/'.$number.'?text='.rawurlencode($message);
@endphp
@if ($number)
<div x-data="{
        tip: false,
        init() {
            if (sessionStorage.getItem('wa-tip-seen')) return;
            setTimeout(() => this.tip = true, 4500);
            setTimeout(() => this.dismiss(), 16000);
        },
        dismiss() { this.tip = false; sessionStorage.setItem('wa-tip-seen', '1'); },
     }"
     class="wa-pop fixed right-4 bottom-[calc(5.25rem+env(safe-area-inset-bottom))] z-[45] flex items-end gap-3 sm:right-6 sm:bottom-6">

    {{-- Greeting bubble (once per visit) --}}
    <div x-show="tip" x-cloak
         x-transition:enter="transition duration-500 ease-[cubic-bezier(.34,1.56,.64,1)]" x-transition:enter-start="opacity-0 translate-x-4 scale-90" x-transition:enter-end="opacity-100 translate-x-0 scale-100"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 translate-x-2 scale-95"
         class="relative mb-2 w-[min(15rem,calc(100vw-7rem))] origin-bottom-right rounded-2xl rounded-br-md bg-white p-4 pr-8 shadow-[0_20px_45px_-15px_rgb(0_0_0/.35)] ring-1 ring-black/5">
        <button type="button" @click="dismiss()" class="absolute top-2 right-2 grid size-6 place-items-center rounded-full text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700" aria-label="Close message"><x-icon name="x" class="size-3.5"/></button>
        <p class="text-sm font-bold text-ink-900">Questions about a car?</p>
        <p class="mt-0.5 text-xs leading-relaxed text-neutral-500">Message us on WhatsApp. Send photos of your part-exchange, ask for a video or book a viewing.</p>
        <a href="{{ $href }}" target="_blank" rel="noopener" @click="dismiss()" class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-[#128C7E] hover:underline">Start chat <x-icon name="arrow-right" class="size-3.5"/></a>
    </div>

    {{-- Button: standard 52px WhatsApp FAB with a soft pulse ring --}}
    <div class="wa-float group relative shrink-0">
        <span class="wa-ripple pointer-events-none absolute inset-0 rounded-full ring-2 ring-[#25D366]/70" aria-hidden="true"></span>
        <span x-show="! tip" class="pointer-events-none absolute top-1/2 right-full mr-3 hidden -translate-y-1/2 translate-x-1 rounded-full bg-ink-950/90 px-3 py-1.5 text-xs font-semibold whitespace-nowrap text-white opacity-0 shadow-lg backdrop-blur transition duration-300 group-hover:translate-x-0 group-hover:opacity-100 sm:block" aria-hidden="true">Chat with us</span>
        <a href="{{ $href }}" target="_blank" rel="noopener" @click="dismiss()"
           class="relative grid size-12 place-items-center rounded-full bg-gradient-to-b from-[#2EDC70] to-[#1EBE5B] text-white shadow-[inset_0_1px_0_rgb(255_255_255/.35),0_10px_24px_-8px_rgb(30_190_91/.7),0_2px_6px_rgb(0_0_0/.12)] ring-1 ring-black/5 transition duration-300 ease-out hover:-translate-y-0.5 hover:shadow-[inset_0_1px_0_rgb(255_255_255/.35),0_16px_32px_-10px_rgb(30_190_91/.8),0_3px_8px_rgb(0_0_0/.14)] active:translate-y-0 focus-visible:outline-offset-4 sm:size-[52px]"
           aria-label="Chat with us on WhatsApp">
            <svg viewBox="0 0 32 32" fill="currentColor" class="size-6 sm:size-[26px]" aria-hidden="true">
                <path d="M16.004 3C8.837 3 3.004 8.832 3.002 16c0 2.29.6 4.53 1.737 6.5L3 29l6.65-1.744A12.96 12.96 0 0 0 16 28.998h.005C23.17 28.998 29 23.166 29.002 16c.002-3.474-1.35-6.74-3.804-9.196A12.92 12.92 0 0 0 16.004 3Zm0 23.8h-.004a10.78 10.78 0 0 1-5.494-1.505l-.394-.234-4.08 1.07 1.09-3.977-.257-.408A10.75 10.75 0 0 1 5.2 16c.002-5.957 4.85-10.802 10.81-10.802 2.886 0 5.6 1.127 7.64 3.17a10.74 10.74 0 0 1 3.162 7.642c-.003 5.958-4.85 10.79-10.808 10.79Zm5.926-8.09c-.325-.163-1.922-.948-2.22-1.057-.298-.108-.514-.162-.73.163-.217.325-.84 1.056-1.028 1.273-.19.217-.38.244-.704.081-.325-.162-1.371-.505-2.612-1.612-.965-.861-1.617-1.925-1.806-2.25-.19-.325-.02-.5.142-.662.146-.145.325-.379.487-.568.163-.19.217-.325.325-.542.109-.217.055-.406-.027-.569-.081-.162-.73-1.761-1-2.41-.264-.633-.532-.547-.73-.557-.19-.01-.406-.012-.623-.012a1.19 1.19 0 0 0-.866.406c-.298.325-1.136 1.11-1.136 2.708 0 1.598 1.163 3.142 1.325 3.36.163.216 2.288 3.494 5.544 4.9.774.334 1.379.534 1.85.683.777.247 1.485.212 2.044.129.623-.094 1.922-.786 2.193-1.545.27-.758.27-1.408.19-1.544-.082-.135-.298-.217-.623-.379Z"/>
            </svg>
        </a>
    </div>
</div>
@endif
