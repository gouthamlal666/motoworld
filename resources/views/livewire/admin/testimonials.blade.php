<div class="space-y-6">
    <x-admin.page-header title="Customer reviews" subtitle="Manage customer feedback, approvals and featured reviews. Approved reviews appear on the home page." icon="star">
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</a>
            <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="size-4"/>Add review</button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Total reviews" :value="$stats['total']" sub="Customer feedback" icon="chat" tone="blue"/>
        <x-admin.stat label="Approved" :value="$stats['approved']" sub="Published reviews" icon="check-circle" tone="green"/>
        <x-admin.stat label="Featured" :value="$stats['featured']" sub="Highlighted reviews" icon="star" tone="amber"/>
        <x-admin.stat label="Average rating" :value="number_format($stats['average'], 1).' / 5'" sub="Approved reviews" icon="star" tone="amber"/>
    </div>

    <x-admin.search placeholder="Search customer, vehicle or rating…"/>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($items as $t)
            <div wire:key="t-{{ $t->id }}" class="card flex flex-col p-5 {{ $t->is_published ? '' : 'opacity-60' }}">
                <div class="flex items-center justify-between">
                    <div class="flex text-brand-500">@for ($s = 0; $s < $t->rating; $s++)<x-icon name="star" class="size-4"/>@endfor</div>
                    <div class="flex gap-1">
                        <button type="button" wire:click="toggleFeatured({{ $t->id }})" class="badge ring-1 ring-inset {{ $t->is_featured ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-white text-neutral-400 ring-neutral-200' }}" title="Toggle featured">★ {{ $t->is_featured ? 'Featured' : 'Feature' }}</button>
                        <button type="button" wire:click="togglePublished({{ $t->id }})" class="badge ring-1 ring-inset {{ $t->is_published ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-neutral-100 text-neutral-500 ring-neutral-200' }}" title="Toggle approval">{{ $t->is_published ? 'Approved' : 'Hidden' }}</button>
                    </div>
                </div>
                <p class="mt-3 flex-1 text-sm text-neutral-700">“{{ $t->body }}”</p>
                <div class="mt-4 flex items-center justify-between border-t border-neutral-100 pt-3">
                    <div><p class="text-sm font-semibold text-ink-900">{{ $t->name }}<span class="font-normal text-neutral-400">{{ $t->location ? ' · '.$t->location : '' }}</span></p>@if ($t->vehicle)<p class="flex items-center gap-1 text-xs text-neutral-500"><x-icon name="car" class="size-3.5"/>{{ $t->vehicle }}</p>@endif</div>
                    <div class="flex gap-1">
                        <button type="button" wire:click="edit({{ $t->id }})" class="grid size-8 place-items-center rounded-lg text-neutral-500 hover:bg-neutral-100" aria-label="Edit"><x-icon name="pencil" class="size-4"/></button>
                        <button type="button" wire:click="delete({{ $t->id }})" wire:confirm="Delete this testimonial?" class="grid size-8 place-items-center rounded-lg text-neutral-500 hover:bg-brand-50 hover:text-brand-600" aria-label="Delete"><x-icon name="trash" class="size-4"/></button>
                    </div>
                </div>
            </div>
        @empty
            <div class="card col-span-full p-12 text-center text-sm text-neutral-400">No reviews found.</div>
        @endforelse
    </div>

    <div x-data x-show="$wire.showForm" x-cloak class="fixed inset-0 z-50 grid place-items-center p-4" @keydown.escape.window="$wire.showForm = false">
        <div class="absolute inset-0 bg-ink-950/50" @click="$wire.showForm = false"></div>
        <form wire:submit="save" class="relative w-full max-w-lg space-y-5 rounded-3xl bg-white p-6 shadow-2xl sm:p-8">
            <h2 class="font-display text-xl font-bold text-ink-900">{{ $editingId ? 'Edit' : 'Add' }} review</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Name" for="t-name" error="name"><input id="t-name" wire:model="name" class="input @error('name') input-error @enderror"></x-field>
                <x-field label="Location" for="t-location" error="location" optional><input id="t-location" wire:model="location" class="input"></x-field>
                <x-field label="Vehicle bought / sold" for="t-vehicle" error="vehicle" optional class="sm:col-span-2"><input id="t-vehicle" wire:model="vehicle" class="input" placeholder="Honda Civic"></x-field>
            </div>
            <div>
                <p class="label">Rating</p>
                <div class="flex gap-1" x-data>
                    @for ($r = 1; $r <= 5; $r++)
                        <button type="button" wire:click="$set('rating', {{ $r }})" class="{{ $r <= $rating ? 'text-brand-500' : 'text-neutral-200' }}" aria-label="{{ $r }} stars"><x-icon name="star" class="size-7"/></button>
                    @endfor
                </div>
            </div>
            <x-field label="Review" for="t-body" error="body"><textarea id="t-body" rows="4" wire:model="body" class="input @error('body') input-error @enderror"></textarea></x-field>
            <div class="flex flex-wrap gap-5">
                <label class="flex items-center gap-2 text-sm text-neutral-700"><input type="checkbox" wire:model="is_published" class="size-4 accent-brand-500">Approved — show on website</label>
                <label class="flex items-center gap-2 text-sm text-neutral-700"><input type="checkbox" wire:model="is_featured" class="size-4 accent-brand-500">Featured</label>
            </div>
            <div class="flex justify-end gap-2"><button type="button" @click="$wire.showForm = false" class="btn-ghost">Cancel</button><button class="btn-primary">Save</button></div>
        </form>
    </div>
</div>
