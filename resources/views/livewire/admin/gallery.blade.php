<div class="space-y-6">
    <x-admin.page-header title="Gallery" subtitle="Photos and videos shown on the website’s Gallery page. Drag to reorder." icon="photo">
        <x-slot:actions>
            <a href="{{ route('gallery') }}" target="_blank" class="btn-ghost"><x-icon name="external" class="size-4"/>View on website</a>
            <button type="button" wire:click="createVideo" class="btn-dark"><x-icon name="film" class="size-4"/>Add video</button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Photos" :value="$stats['images']" sub="In the gallery" icon="photo" tone="blue"/>
        <x-admin.stat label="Videos" :value="$stats['videos']" sub="Uploaded or linked" icon="film" tone="violet"/>
        <x-admin.stat label="Featured" :value="$stats['featured']" sub="Shown large on the page" icon="star" tone="amber"/>
        <x-admin.stat label="Hidden" :value="$stats['hidden']" sub="Not visible to visitors" icon="eye" tone="neutral"/>
    </div>

    {{-- Bulk photo upload --}}
    <div class="card p-5" x-data="{ over: false, uploading: false, progress: 0 }"
         x-on:livewire-upload-start="uploading = true; progress = 0" x-on:livewire-upload-finish="uploading = false"
         x-on:livewire-upload-error="uploading = false" x-on:livewire-upload-progress="progress = $event.detail.progress">
        <label for="g-photos" class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-6 py-8 text-center transition"
               :class="over ? 'border-brand-500 bg-brand-50/60' : 'border-neutral-200 hover:border-neutral-300 hover:bg-neutral-50'"
               @dragover.prevent="over = true" @dragleave.prevent="over = false"
               @drop.prevent="over = false; $refs.input.files = $event.dataTransfer.files; $refs.input.dispatchEvent(new Event('change'))">
            <span class="grid size-12 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-icon name="cloud-upload" class="size-6"/></span>
            <span class="font-semibold text-ink-900">Drop photos here or <span class="text-brand-600 underline">browse</span></span>
            <span class="text-xs text-neutral-500">JPG, PNG or WebP · up to 30 at once · 15MB each. Resized and optimised automatically.</span>
            <input id="g-photos" x-ref="input" type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
        </label>

        <div x-show="uploading" x-cloak class="mt-4 h-2 overflow-hidden rounded-full bg-neutral-100"><div class="h-full rounded-full bg-brand-500 transition-all" :style="`width:${progress}%`"></div></div>
        @error('photos')<p class="mt-2 text-sm font-medium text-brand-600">{{ $message }}</p>@enderror
        @error('photos.*')<p class="mt-2 text-sm font-medium text-brand-600">{{ $message }}</p>@enderror

        @if ($photos)
            <div class="mt-5 grid grid-cols-3 gap-3 sm:grid-cols-6 lg:grid-cols-8">
                @foreach ($photos as $i => $photo)
                    <div wire:key="up-{{ $i }}" class="group relative aspect-square overflow-hidden rounded-xl bg-neutral-100">
                        @if (method_exists($photo, 'isPreviewable') && $photo->isPreviewable())<img src="{{ $photo->temporaryUrl() }}" alt="" class="size-full object-cover">@endif
                        <button type="button" wire:click="removePhoto({{ $i }})" class="absolute top-1.5 right-1.5 grid size-7 place-items-center rounded-full bg-ink-950/70 text-white opacity-0 transition group-hover:opacity-100 focus:opacity-100" aria-label="Remove"><x-icon name="x" class="size-4"/></button>
                    </div>
                @endforeach
            </div>
            <div class="mt-5 flex flex-wrap items-end gap-3 border-t border-neutral-100 pt-5">
                <x-field label="Category for these photos" for="g-upcat" error="uploadCategory" optional class="min-w-60">
                    <input id="g-upcat" wire:model="uploadCategory" list="gallery-cats" class="input" placeholder="e.g. Handovers">
                </x-field>
                <label class="flex items-center gap-2 pb-3 text-sm text-neutral-700"><input type="checkbox" wire:model="uploadPublish" class="size-4 accent-brand-600">Publish straight away</label>
                <button type="button" wire:click="uploadPhotos" wire:loading.attr="disabled" wire:target="uploadPhotos,photos" class="btn-primary ml-auto">
                    <span wire:loading.remove wire:target="uploadPhotos">Add {{ count($photos) }} {{ Str::plural('photo', count($photos)) }}</span>
                    <span wire:loading wire:target="uploadPhotos">Optimising…</span>
                </button>
            </div>
        @endif
    </div>

    <datalist id="gallery-cats">
        @foreach ($categories->merge(\App\Models\GalleryItem::SUGGESTED_CATEGORIES)->unique()->sort() as $c)<option value="{{ $c }}">@endforeach
    </datalist>

    {{-- Filters --}}
    <div class="flex flex-wrap items-center gap-3">
        <x-admin.tabs :options="['' => 'All', 'image' => 'Photos', 'video' => 'Videos']" :counts="['' => $stats['images'] + $stats['videos'], 'image' => $stats['images'], 'video' => $stats['videos']]" :current="$type" model="type"/>
        <select wire:model.live="category" class="input w-auto" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
            <option value="_none">Uncategorised</option>
        </select>
        <select wire:model.live="status" class="input w-auto" aria-label="Status">
            <option value="">Any status</option><option value="published">Published</option><option value="hidden">Hidden</option><option value="featured">Featured</option>
        </select>
        <x-admin.search placeholder="Search title or caption…"/>
    </div>

    {{-- Bulk actions --}}
    @if ($selected)
        <div class="sticky top-20 z-20 flex flex-wrap items-center gap-2 rounded-2xl bg-ink-900 px-4 py-3 text-sm text-white shadow-xl">
            <span class="font-semibold">{{ count($selected) }} selected</span>
            <button type="button" wire:click="$set('selected', [])" class="text-neutral-300 underline hover:text-white">Clear</button>
            <div class="ml-auto flex gap-2">
                <button type="button" wire:click="bulk('publish')" class="rounded-lg bg-white/10 px-3 py-1.5 font-semibold hover:bg-white/20">Publish</button>
                <button type="button" wire:click="bulk('hide')" class="rounded-lg bg-white/10 px-3 py-1.5 font-semibold hover:bg-white/20">Hide</button>
                <button type="button" wire:click="bulk('delete')" wire:confirm="Permanently delete {{ count($selected) }} {{ Str::plural('item', count($selected)) }} and their files?" class="rounded-lg bg-brand-500 px-3 py-1.5 font-semibold hover:bg-brand-600">Delete</button>
            </div>
        </div>
    @endif

    {{-- Grid --}}
    @if ($items->isEmpty())
        <div class="card px-6 py-16 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-neutral-100 text-neutral-400"><x-icon name="photo" class="size-7"/></span>
            <p class="mt-4 font-semibold text-ink-900">{{ $filtered ? 'Nothing matches these filters.' : 'Your gallery is empty.' }}</p>
            <p class="mt-1 text-sm text-neutral-500">{{ $filtered ? 'Try clearing a filter.' : 'Drop some photos above or add a video to get started.' }}</p>
        </div>
    @else
        @if ($filtered)<p class="-mb-3 text-xs text-neutral-500">Showing {{ $items->count() }} of {{ $stats['images'] + $stats['videos'] }}. Dragging re-orders these within the full gallery.</p>@endif
        <div wire:sort="reorder" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
            @foreach ($items as $item)
                <div wire:key="g-{{ $item->id }}" wire:sort:item="{{ $item->id }}" @class(['card group relative overflow-hidden', 'ring-2 ring-brand-500' => in_array((string) $item->id, array_map('strval', $selected), true)])>
                    <div class="relative aspect-[4/3] overflow-hidden bg-neutral-100">
                        @if ($item->thumb_url)
                            <img src="{{ $item->thumb_url }}" alt="{{ $item->title }}" loading="lazy" @class(['size-full object-cover transition', 'opacity-40 grayscale' => ! $item->is_published])>
                        @elseif ($item->type === 'video' && $item->url)
                            <video src="{{ $item->url }}#t=0.5" preload="metadata" muted class="size-full object-cover"></video>
                        @else
                            <div class="grid size-full place-items-center text-neutral-400"><x-icon name="film" class="size-8"/></div>
                        @endif

                        @if ($item->type === 'video')
                            <span class="pointer-events-none absolute inset-0 grid place-items-center"><span class="grid size-11 place-items-center rounded-full bg-ink-950/60 text-white backdrop-blur"><x-icon name="play" class="ml-0.5 size-5"/></span></span>
                            <span class="absolute right-2 bottom-2 rounded-md bg-ink-950/70 px-1.5 py-0.5 text-[10px] font-semibold tracking-wide text-white uppercase">{{ $item->video['provider'] ?? 'MP4' }}</span>
                        @endif

                        <label class="absolute top-2 left-2 grid size-7 cursor-pointer place-items-center rounded-lg bg-white/90 shadow" wire:sort:ignore title="Select">
                            <input type="checkbox" wire:model.live="selected" value="{{ $item->id }}" class="size-4 accent-brand-600" aria-label="Select {{ $item->title ?: 'item' }}">
                        </label>
                        <span wire:sort:handle class="absolute top-2 right-2 grid size-7 cursor-grab place-items-center rounded-lg bg-white/90 text-neutral-500 shadow active:cursor-grabbing" title="Drag to reorder" aria-label="Drag to reorder"><x-icon name="drag" class="size-4"/></span>

                        <div class="absolute bottom-2 left-2 flex gap-1">
                            @if ($item->is_featured)<span class="rounded-md bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold text-ink-950">FEATURED</span>@endif
                            @unless ($item->is_published)<span class="rounded-md bg-ink-950/80 px-1.5 py-0.5 text-[10px] font-bold text-white">HIDDEN</span>@endunless
                        </div>
                    </div>
                    <div class="flex items-start gap-2 p-3" wire:sort:ignore>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink-900">{{ $item->title ?: ($item->type === 'video' ? 'Untitled video' : 'Untitled photo') }}</p>
                            <p class="truncate text-xs text-neutral-500">{{ $item->category ?: 'Uncategorised' }}{{ $item->car ? ' · '.$item->car->year.' '.$item->car->make : '' }}</p>
                        </div>
                    </div>
                    <div class="flex border-t border-neutral-100 text-neutral-500" wire:sort:ignore>
                        <button type="button" wire:click="togglePublished({{ $item->id }})" class="grid flex-1 place-items-center py-2 hover:bg-neutral-50 hover:text-ink-900" title="{{ $item->is_published ? 'Hide from website' : 'Publish' }}" aria-label="{{ $item->is_published ? 'Hide' : 'Publish' }}"><x-icon :name="$item->is_published ? 'eye' : 'ban'" class="size-4"/></button>
                        <button type="button" wire:click="toggleFeatured({{ $item->id }})" @class(['grid flex-1 place-items-center py-2 hover:bg-neutral-50', 'text-amber-500' => $item->is_featured, 'hover:text-ink-900' => ! $item->is_featured]) title="{{ $item->is_featured ? 'Unfeature' : 'Feature (shown large)' }}" aria-label="Toggle featured"><x-icon name="star" class="size-4"/></button>
                        <button type="button" wire:click="edit({{ $item->id }})" class="grid flex-1 place-items-center py-2 hover:bg-neutral-50 hover:text-sky-600" title="Edit" aria-label="Edit"><x-icon name="pencil" class="size-4"/></button>
                        <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Delete this {{ $item->type === 'video' ? 'video' : 'photo' }}? This can’t be undone." class="grid flex-1 place-items-center py-2 hover:bg-brand-50 hover:text-brand-600" title="Delete" aria-label="Delete"><x-icon name="trash" class="size-4"/></button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Add video / edit modal --}}
    <x-admin.modal show="showForm" :title="$editingId ? (($form['type'] ?? '') === 'video' ? 'Edit video' : 'Edit photo') : 'Add video'">
        <form wire:submit="save" class="space-y-5 p-6">
            @if (($form['type'] ?? '') === 'video')
                <div class="grid grid-cols-2 gap-2 rounded-xl bg-neutral-100 p-1 text-sm font-semibold">
                    <button type="button" wire:click="$set('videoSource', 'link')" @class(['rounded-lg py-2 transition', 'bg-white shadow text-ink-900' => $videoSource === 'link', 'text-neutral-500' => $videoSource !== 'link'])>YouTube / Vimeo link</button>
                    <button type="button" wire:click="$set('videoSource', 'upload')" @class(['rounded-lg py-2 transition', 'bg-white shadow text-ink-900' => $videoSource === 'upload', 'text-neutral-500' => $videoSource !== 'upload'])>Upload a file</button>
                </div>
                @if ($videoSource === 'link')
                    <x-field label="Video link" for="g-url" error="form.video_url" hint="Recommended: fast, no size limit, and YouTube makes the thumbnail automatically.">
                        <input id="g-url" type="url" wire:model.blur="form.video_url" class="input @error('form.video_url') input-error @enderror" placeholder="https://youtu.be/…">
                    </x-field>
                @else
                    <x-field label="Video file" for="g-vid" error="videoFile" :hint="$editingId ? 'Leave empty to keep the current file. MP4, WebM or MOV, up to 100MB.' : 'MP4, WebM or MOV, up to 100MB. Phone videos work well.'">
                        <div x-data="{ p: 0, up: false }" x-on:livewire-upload-start="up = true" x-on:livewire-upload-finish="up = false" x-on:livewire-upload-error="up = false" x-on:livewire-upload-progress="p = $event.detail.progress">
                            <input id="g-vid" type="file" wire:model="videoFile" accept="video/mp4,video/webm,video/quicktime" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-neutral-100 file:px-3 file:py-1 file:text-sm">
                            <div x-show="up" x-cloak class="mt-2 h-1.5 overflow-hidden rounded-full bg-neutral-100"><div class="h-full bg-brand-500 transition-all" :style="`width:${p}%`"></div></div>
                        </div>
                    </x-field>
                @endif
                <x-field label="Cover image" for="g-poster" error="poster" optional hint="Shown before the video plays. Optional for YouTube.">
                    <input id="g-poster" type="file" wire:model="poster" accept="image/jpeg,image/png,image/webp" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-neutral-100 file:px-3 file:py-1 file:text-sm">
                </x-field>
            @elseif ($editingId)
                @php $current = \App\Models\GalleryItem::find($editingId); @endphp
                <div class="flex items-center gap-4">
                    <img src="{{ $replacement && $replacement->isPreviewable() ? $replacement->temporaryUrl() : $current?->thumb_url }}" alt="" class="h-24 w-32 shrink-0 rounded-xl bg-neutral-100 object-cover">
                    <x-field label="Replace photo" for="g-rep" error="replacement" optional class="flex-1">
                        <input id="g-rep" type="file" wire:model="replacement" accept="image/jpeg,image/png,image/webp" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-neutral-100 file:px-3 file:py-1 file:text-sm">
                    </x-field>
                </div>
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Title" for="g-title" error="form.title" optional><input id="g-title" wire:model="form.title" class="input" placeholder="e.g. Handover — Sarah’s new Audi A3"></x-field>
                <x-field label="Category" for="g-cat" error="form.category" optional><input id="g-cat" wire:model="form.category" list="gallery-cats" class="input" placeholder="e.g. Happy customers"></x-field>
                <x-field label="Caption" for="g-cap" error="form.caption" optional class="sm:col-span-2"><textarea id="g-cap" rows="2" wire:model="form.caption" class="input" maxlength="500"></textarea></x-field>
                <x-field label="Linked car" for="g-car" error="form.car_id" optional hint="Visitors can jump from the photo to the car’s page." class="sm:col-span-2">
                    <select id="g-car" wire:model="form.car_id" class="input"><option value="">None</option>@foreach ($cars as $c)<option value="{{ $c->id }}">{{ $c->year }} {{ $c->make }} {{ $c->model }}{{ $c->registration ? ' · '.$c->registration : '' }} ({{ $c->status }})</option>@endforeach</select>
                </x-field>
            </div>
            <div class="flex flex-wrap gap-4 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.is_published" class="size-4 accent-brand-600">Published on the website</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.is_featured" class="size-4 accent-brand-600">Featured (shown large)</label>
            </div>
            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5">
                <button type="button" @click="$wire.showForm = false" class="btn-ghost">Cancel</button>
                <button class="btn-primary" wire:loading.attr="disabled" wire:target="save,videoFile,poster,replacement">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Save changes' : 'Add video' }}</span><span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </form>
    </x-admin.modal>
</div>
