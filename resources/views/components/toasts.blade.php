<div x-data class="pointer-events-none fixed inset-x-0 bottom-4 z-[100] flex flex-col items-center gap-2 px-4 sm:bottom-auto sm:top-28 sm:right-4 sm:left-auto sm:items-end" aria-live="polite">
    <template x-for="t in $store.toasts.items" :key="t.id">
        <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl border bg-white p-4 shadow-xl"
             :class="t.type === 'error' ? 'border-brand-200' : 'border-neutral-300'">
            <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full" :class="t.type === 'error' ? 'bg-brand-100 text-brand-600' : 'bg-neutral-100 text-ink-900'">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path x-show="t.type !== 'error'" d="m4.5 12.75 6 6 9-13.5"/><path x-show="t.type === 'error'" d="M6 18 18 6M6 6l12 12"/></svg>
            </span>
            <p class="flex-1 text-sm font-medium text-neutral-700" x-text="t.message"></p>
            <button type="button" @click="$store.toasts.remove(t.id)" class="text-neutral-400 hover:text-neutral-600" aria-label="Dismiss">✕</button>
        </div>
    </template>
</div>
@if (session('toast'))
    <script>
        (() => {
            const show = () => window.Alpine.store('toasts').push(@json(session('toast')));
            window.Alpine?.store('toasts') ? setTimeout(show, 50) : document.addEventListener('alpine:initialized', show, { once: true });
        })();
    </script>
@endif
