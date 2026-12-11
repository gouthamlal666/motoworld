<form wire:submit="save" class="space-y-6" novalidate>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.cars.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-500 hover:text-ink-900"><x-icon name="arrow-left" class="size-4"/>All cars</a>
        <div class="flex gap-2">
            @if ($car)
                <a href="{{ route('admin.purchasing.costs', ['car' => $car->id, 'period' => 'all']) }}" wire:navigate class="btn-ghost"><x-icon name="wrench" class="size-4"/>Costs</a>
                @if (in_array($car->status, ['available', 'reserved', 'draft']))<a href="{{ route('admin.sales.create', ['car' => $car->id]) }}" wire:navigate class="btn-ghost"><x-icon name="receipt" class="size-4"/>Record sale</a>@endif
                <a href="{{ route('cars.show', $car) }}" target="_blank" class="btn-ghost"><x-icon name="external" class="size-4"/>View</a>
            @endif
            <button class="btn-primary" wire:loading.attr="disabled" wire:target="save,uploads">
                <svg wire:loading wire:target="save" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M4 12a8 8 0 0 1 8-8" stroke="currentColor" stroke-width="3"/></svg>
                {{ $car ? 'Save changes' : 'Add car' }}
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-2xl border border-brand-200 bg-brand-50 p-4 text-sm text-brand-700">Please fix {{ $errors->count() }} {{ Str::plural('error', $errors->count()) }} below.</div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="font-display font-bold text-ink-900">Vehicle</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <x-field label="Make" for="form.make"><input id="form.make" wire:model="form.make" list="make-list" class="input @error('form.make') input-error @enderror"><datalist id="make-list">@foreach (\App\Models\Car::distinct()->orderBy('make')->pluck('make') as $m)<option value="{{ $m }}">@endforeach</datalist></x-field>
                    <x-field label="Model" for="form.model"><input id="form.model" wire:model="form.model" class="input @error('form.model') input-error @enderror"></x-field>
                    <x-field label="Variant / trim" for="form.variant" optional><input id="form.variant" wire:model="form.variant" class="input" placeholder="e.g. 2.0 TDI S line"></x-field>
                    <x-field label="Year" for="form.year"><input id="form.year" type="number" wire:model="form.year" class="input @error('form.year') input-error @enderror"></x-field>
                    <x-field label="Price (£)" for="form.price"><input id="form.price" type="number" wire:model="form.price" class="input @error('form.price') input-error @enderror"></x-field>
                    <x-field label="Mileage" for="form.mileage"><input id="form.mileage" type="number" wire:model="form.mileage" class="input @error('form.mileage') input-error @enderror"></x-field>
                    <x-field label="Fuel" for="form.fuel_type"><select id="form.fuel_type" wire:model="form.fuel_type" class="input">@foreach (\App\Models\Car::FUELS as $f)<option>{{ $f }}</option>@endforeach</select></x-field>
                    <x-field label="Gearbox" for="form.transmission"><select id="form.transmission" wire:model="form.transmission" class="input">@foreach (\App\Models\Car::TRANSMISSIONS as $t)<option>{{ $t }}</option>@endforeach</select></x-field>
                    <x-field label="Body type" for="form.body_type"><select id="form.body_type" wire:model="form.body_type" class="input">@foreach (\App\Models\Car::BODY_TYPES as $b)<option>{{ $b }}</option>@endforeach</select></x-field>
                    <x-field label="Colour" for="form.colour" optional><input id="form.colour" wire:model="form.colour" class="input"></x-field>
                    <x-field label="Engine size (L)" for="form.engine_size" optional><input id="form.engine_size" type="number" step="0.1" wire:model="form.engine_size" class="input"></x-field>
                    <x-field label="Registration" for="form.registration" optional hint="Not shown publicly"><input id="form.registration" wire:model="form.registration" class="input uppercase"></x-field>
                    <x-field label="VIN" for="form.vin" optional hint="17 characters · used on invoices, never shown publicly"><input id="form.vin" wire:model="form.vin" maxlength="17" class="input font-mono uppercase @error('form.vin') input-error @enderror"></x-field>
                    <x-field label="Doors" for="form.doors" optional><input id="form.doors" type="number" wire:model="form.doors" class="input"></x-field>
                    <x-field label="Seats" for="form.seats" optional><input id="form.seats" type="number" wire:model="form.seats" class="input"></x-field>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="font-display font-bold text-ink-900">Photos</h2>
                <p class="mt-1 text-sm text-neutral-500">The first photo is the cover image. Use the arrows to reorder.</p>
                @if ($car && $car->images->isNotEmpty())
                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($car->images as $img)
                            <div wire:key="img-{{ $img->id }}" class="group relative aspect-[4/3] overflow-hidden rounded-xl bg-neutral-100 ring-2 {{ $loop->first ? 'ring-brand-500' : 'ring-transparent' }}">
                                <img src="{{ $img->thumb_url }}" alt="" class="size-full object-cover">
                                @if ($loop->first)<span class="absolute top-2 left-2 badge bg-brand-500 text-white">Cover</span>@endif
                                <div class="absolute inset-x-0 bottom-0 flex justify-between gap-1 bg-gradient-to-t from-ink-950/80 p-2 opacity-100 transition sm:opacity-0 sm:group-hover:opacity-100">
                                    <div class="flex gap-1">
                                        <button type="button" wire:click="moveImage({{ $img->id }}, -1)" @disabled($loop->first) class="grid size-7 place-items-center rounded-lg bg-white/90 text-ink-900 disabled:opacity-30" aria-label="Move left"><x-icon name="chevron-left" class="size-4"/></button>
                                        <button type="button" wire:click="moveImage({{ $img->id }}, 1)" @disabled($loop->last) class="grid size-7 place-items-center rounded-lg bg-white/90 text-ink-900 disabled:opacity-30" aria-label="Move right"><x-icon name="chevron-right" class="size-4"/></button>
                                    </div>
                                    <button type="button" wire:click="deleteImage({{ $img->id }})" wire:confirm="Delete this photo?" class="grid size-7 place-items-center rounded-lg bg-brand-500 text-white" aria-label="Delete photo"><x-icon name="trash" class="size-4"/></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                <label class="mt-5 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-neutral-200 bg-neutral-50 px-6 py-8 text-center transition hover:border-brand-300 hover:bg-brand-50/40">
                    <x-icon name="photo" class="size-8 text-neutral-400"/>
                    <span class="mt-2 text-sm font-semibold text-ink-900">Upload photos</span>
                    <span class="text-xs text-neutral-400">Select multiple · JPG/PNG/WEBP · max 10MB each</span>
                    <input type="file" wire:model="uploads" multiple accept="image/*" class="sr-only">
                </label>
                <div wire:loading wire:target="uploads" class="mt-2 text-xs text-neutral-500">Uploading…</div>
                @error('uploads.*')<p class="mt-1.5 text-xs font-medium text-brand-600">{{ $message }}</p>@enderror
                @if ($uploads)
                    <p class="mt-4 text-xs font-semibold tracking-wider text-neutral-500 uppercase">New — saved when you click save</p>
                    <div class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-6">
                        @foreach ($uploads as $i => $u)
                            <div class="relative aspect-square overflow-hidden rounded-xl bg-neutral-100" wire:key="up-{{ $i }}">
                                @if ($u->isPreviewable())<img src="{{ $u->temporaryUrl() }}" class="size-full object-cover" alt="">@endif
                                <button type="button" wire:click="removeUpload({{ $i }})" class="absolute top-1 right-1 grid size-6 place-items-center rounded-full bg-ink-900/80 text-white" aria-label="Remove"><x-icon name="x" class="size-3.5"/></button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card p-6">
                <h2 class="font-display font-bold text-ink-900">Ownership &amp; costs</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <x-field label="Owners" for="form.owners" optional><input id="form.owners" type="number" wire:model="form.owners" class="input"></x-field>
                    <x-field label="Keys" for="form.keys" optional><input id="form.keys" type="number" wire:model="form.keys" class="input"></x-field>
                    <x-field label="Service history" for="form.service_history"><select id="form.service_history" wire:model="form.service_history" class="input">@foreach (\App\Models\Car::SERVICE_HISTORY as $s)<option>{{ $s }}</option>@endforeach</select></x-field>
                    <x-field label="MOT expiry" for="form.mot_expiry" optional><input id="form.mot_expiry" type="date" wire:model="form.mot_expiry" class="input"></x-field>
                    <x-field label="Insurance group" for="form.insurance_group" optional><input id="form.insurance_group" type="number" wire:model="form.insurance_group" class="input"></x-field>
                    <x-field label="Road tax (£/yr)" for="form.road_tax" optional><input id="form.road_tax" type="number" wire:model="form.road_tax" class="input"></x-field>
                    <x-field label="MPG (combined)" for="form.mpg" optional><input id="form.mpg" type="number" step="0.1" wire:model="form.mpg" class="input"></x-field>
                    <x-field label="CO₂ (g/km)" for="form.co2" optional><input id="form.co2" type="number" wire:model="form.co2" class="input"></x-field>
                    <x-field label="Write-off category" for="form.write_off_category"><select id="form.write_off_category" wire:model="form.write_off_category" class="input"><option value="">Not recorded</option>@foreach (['S', 'N', 'C', 'D'] as $c)<option value="{{ $c }}">Cat {{ $c }}</option>@endforeach</select></x-field>
                </div>
                <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach (['ulez_compliant' => 'ULEZ compliant', 'hpi_clear' => 'HPI clear', 'logbook' => 'Logbook (V5C) present', 'imported' => 'Imported'] as $key => $label)
                        <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-neutral-200 px-4 py-3 text-sm font-medium text-neutral-700">
                            {{ $label }}
                            <input type="checkbox" wire:model="form.{{ $key }}" class="peer sr-only">
                            <span class="relative h-6 w-11 shrink-0 rounded-full bg-neutral-200 transition peer-checked:bg-brand-500 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="card p-6" x-data="{ q: '' }">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display font-bold text-ink-900">Features <span class="text-sm font-medium text-neutral-400">({{ count($features) }} selected)</span></h2>
                    <input x-model="q" type="search" placeholder="Filter features…" class="input !w-56 !py-2">
                </div>
                <div class="mt-5 grid gap-6 md:grid-cols-2">
                    @foreach (\App\Models\Car::FEATURES as $group => $items)
                        <div>
                            <h3 class="text-xs font-semibold tracking-wider text-neutral-400 uppercase">{{ $group }}</h3>
                            <div class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1">
                                @foreach ($items as $f)
                                    <label x-show="!q || @js(Str::lower($f)).includes(q.toLowerCase())" class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-neutral-700 hover:bg-neutral-50">
                                        <input type="checkbox" wire:model="features" value="{{ $f }}" class="size-4 rounded accent-brand-500">{{ $f }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card space-y-5 p-6">
                <h2 class="font-display font-bold text-ink-900">Content</h2>
                <x-field label="Description" for="form.description" optional><textarea id="form.description" rows="6" wire:model="form.description" class="input"></textarea></x-field>
                <x-field label="Inspection notes" for="form.inspection_notes" optional hint="Shown in the Inspection section. One check per line works well."><textarea id="form.inspection_notes" rows="5" wire:model="form.inspection_notes" class="input"></textarea></x-field>
                <x-field label="Warranty info" for="form.warranty_info" optional hint="Leave blank to use the standard warranty text."><textarea id="form.warranty_info" rows="2" wire:model="form.warranty_info" class="input"></textarea></x-field>
                <x-field label="YouTube video URL" for="form.video_url" optional><input id="form.video_url" type="url" wire:model="form.video_url" placeholder="https://youtube.com/watch?v=…" class="input @error('form.video_url') input-error @enderror"></x-field>
            </section>
        </div>

        <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
            <section class="card p-6">
                <h2 class="font-display font-bold text-ink-900">Publishing</h2>
                <div class="mt-4 space-y-2">
                    @foreach (\App\Models\Car::STATUSES as $k => $l)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/50">
                            <input type="radio" wire:model="form.status" value="{{ $k }}" class="accent-brand-500">
                            <span class="flex-1 font-medium text-ink-900">{{ $l }}</span>
                            <span class="text-xs text-neutral-400">{{ ['available' => 'Listed for sale', 'reserved' => 'Listed, marked reserved', 'sold' => 'Hidden from stock', 'draft' => 'Not visible'][$k] }}</span>
                        </label>
                    @endforeach
                </div>
                <label class="mt-4 flex cursor-pointer items-center gap-2 text-sm text-neutral-700"><input type="checkbox" wire:model="form.is_featured" class="size-4 rounded accent-brand-500">Feature at top of stock list</label>
            </section>
            @if ($car)
                <section class="card p-6 text-sm">
                    <h2 class="font-display font-bold text-ink-900">Stats</h2>
                    <dl class="mt-3 space-y-2">
                        <div class="flex justify-between"><dt class="text-neutral-500">Page views</dt><dd class="font-semibold">{{ number_format($car->views) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-neutral-500">Enquiries</dt><dd class="font-semibold">{{ $car->enquiries()->count() }}</dd></div>
                        <div class="flex justify-between"><dt class="text-neutral-500">Added</dt><dd class="font-semibold">{{ $car->created_at->format('j M Y') }}</dd></div>
                        <div class="flex justify-between"><dt class="text-neutral-500">Days in stock</dt><dd class="font-semibold">{{ (int) $car->created_at->diffInDays($car->sold_at ?? now()) }}</dd></div>
                    </dl>
                </section>
            @endif
        </aside>
    </div>
</form>
