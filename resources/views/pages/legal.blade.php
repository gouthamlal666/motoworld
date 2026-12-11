<x-layouts.app :title="$title" :description="$title.' for Motoworld, an independent used car dealer in Chelmsford, Essex.'">
    <x-page-banner :title="$title" image="https://images.unsplash.com/photo-1502877338535-766e1452684a?auto=format&fit=crop&w=2000&q=70" :crumbs="[$title => null]"/>
    <div class="container-x py-14">
        <article class="mx-auto max-w-3xl card p-8 sm:p-12">
            <p class="text-sm text-neutral-400">Last updated {{ $updated }}</p>
            <div class="mt-8 space-y-6 leading-relaxed text-neutral-600 [&_h2]:mt-8 [&_h2]:font-display [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-ink-900 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-5">
                {!! $body !!}
            </div>
        </article>
    </div>
</x-layouts.app>
