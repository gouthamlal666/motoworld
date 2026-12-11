@php $steps = [1 => 'Your car', 2 => 'Your details', 3 => 'Review & send']; @endphp
<div>
    <x-page-banner overlap title="Sell Your Car" subtitle="Get a fair, no-obligation offer in two minutes — often the same day. No fees." image="https://images.unsplash.com/photo-1542362567-b07e54358753?auto=format&fit=crop&w=2000&q=70" :crumbs="['Sell your car' => null]">
        <ul class="mt-6 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-neutral-300">
            @foreach (['Free, no-obligation offer', 'Fast payment', 'We can settle finance'] as $u)<li class="inline-flex items-center gap-2"><x-icon name="check-circle" class="size-5 text-brand-400"/>{{ $u }}</li>@endforeach
        </ul>
    </x-page-banner>

    <div class="container-x -mt-28">
        <div class="mx-auto max-w-3xl">
            <div class="card !bg-white/95 p-6 shadow-xl sm:p-10" data-reveal data-reveal-delay="200" x-data x-on:step-changed.window="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })" style="scroll-margin-top: 6rem">
                @if ($sent)
                    <div class="py-10 text-center">
                        <div class="mx-auto grid size-16 place-items-center rounded-full bg-neutral-100 text-ink-900"><x-icon name="check" class="size-8"/></div>
                        <h2 class="mt-6 font-display text-3xl font-extrabold text-ink-900">Thanks, {{ Str::before($name, ' ') }}!</h2>
                        <p class="mx-auto mt-3 max-w-md text-neutral-500">We’ve received the details for your <strong>{{ $year }} {{ $make }} {{ $model }}</strong> ({{ $registration }}). We’ll contact you by {{ Str::lower(\App\Models\SellerSubmission::CONTACT_PREFERENCES[$contact_preference]) }} with an offer.</p>
                        <a href="{{ route('home') }}" wire:navigate class="btn-primary mt-8">Back to home</a>
                    </div>
                @else
                    {{-- Stepper --}}
                    <ol class="flex items-center gap-2">
                        @foreach ($steps as $n => $label)
                            <li class="flex flex-1 items-center gap-2 {{ $loop->last ? 'flex-none' : '' }}">
                                <button type="button" wire:click="goTo({{ $n }})" @disabled($n >= $step) class="flex items-center gap-2 disabled:cursor-default">
                                    <span @class(['grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold transition', 'bg-brand-500 text-white' => $n === $step, 'bg-ink-900 text-white' => $n < $step, 'bg-neutral-100 text-neutral-400' => $n > $step])>
                                        @if ($n < $step)<x-icon name="check" class="size-4"/>@else{{ $n }}@endif
                                    </span>
                                    <span @class(['hidden text-sm font-semibold sm:inline', 'text-ink-900' => $n <= $step, 'text-neutral-400' => $n > $step])>{{ $label }}</span>
                                </button>
                                @unless ($loop->last)<span @class(['h-0.5 flex-1 rounded-full', 'bg-ink-900' => $n < $step, 'bg-neutral-200' => $n >= $step])></span>@endunless
                            </li>
                        @endforeach
                    </ol>

                    <form wire:submit="{{ $step < 3 ? 'next' : 'submit' }}" class="mt-10" novalidate>
                        <input type="text" wire:model="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

                        @if ($step === 1)
                            <h2 class="font-display text-2xl font-bold text-ink-900">Tell us about your car</h2>
                            <div class="mt-6 space-y-5">
                                <x-field label="Registration number" for="registration">
                                    <div class="flex overflow-hidden rounded-xl border-2 border-ink-900 bg-white @error('registration') !border-brand-500 @enderror">
                                        <span class="flex w-12 flex-col items-center justify-center bg-ink-900 text-[10px] font-bold text-white">🇬🇧<span>UK</span></span>
                                        <input id="registration" type="text" wire:model.blur="registration" placeholder="AB12 CDE" maxlength="10" class="w-full bg-transparent px-4 py-3 font-display text-2xl font-extrabold tracking-widest text-ink-900 uppercase placeholder-neutral-300 focus:outline-none">
                                    </div>
                                </x-field>
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-field label="Make" for="make">
                                        <input id="make" type="text" list="makes" wire:model.blur="make" class="input @error('make') input-error @enderror" placeholder="e.g. Ford">
                                        <datalist id="makes">@foreach ($popularMakes as $m)<option value="{{ $m }}">@endforeach</datalist>
                                    </x-field>
                                    <x-field label="Model" for="model"><input id="model" type="text" wire:model.blur="model" class="input @error('model') input-error @enderror" placeholder="e.g. Focus"></x-field>
                                </div>
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-field label="Year" for="year">
                                        <select id="year" wire:model.blur="year" class="input @error('year') input-error @enderror">
                                            <option value="">Select year</option>
                                            @for ($y = date('Y'); $y >= 1990; $y--)<option>{{ $y }}</option>@endfor
                                        </select>
                                    </x-field>
                                    <x-field label="Mileage" for="mileage">
                                        <div class="relative"><input id="mileage" type="number" inputmode="numeric" min="0" wire:model.blur="mileage" class="input pr-12 @error('mileage') input-error @enderror" placeholder="e.g. 45000"><span class="absolute top-1/2 right-3.5 -translate-y-1/2 text-sm text-neutral-400">miles</span></div>
                                    </x-field>
                                </div>
                                <x-field label="Fuel type" for="fuel_type">
                                    <div class="flex flex-wrap gap-2">
                                        @foreach (\App\Models\Car::FUELS as $f)
                                            <label class="cursor-pointer"><input type="radio" wire:model="fuel_type" value="{{ $f }}" class="peer sr-only"><span class="inline-block rounded-xl border border-neutral-200 px-4 py-2.5 text-sm font-medium text-neutral-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $f }}</span></label>
                                        @endforeach
                                    </div>
                                </x-field>
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-field label="Gearbox" for="transmission">
                                        <div class="grid grid-cols-2 gap-1 rounded-xl bg-neutral-100 p-1">
                                            @foreach (\App\Models\Car::TRANSMISSIONS as $t)
                                                <label class="cursor-pointer"><input type="radio" wire:model="transmission" value="{{ $t }}" class="peer sr-only"><span class="block rounded-lg py-2 text-center text-sm font-semibold text-neutral-500 transition peer-checked:bg-white peer-checked:text-ink-900 peer-checked:shadow-sm">{{ $t }}</span></label>
                                            @endforeach
                                        </div>
                                    </x-field>
                                    <x-field label="Any outstanding finance?" for="outstanding_finance">
                                        <div class="grid grid-cols-2 gap-1 rounded-xl bg-neutral-100 p-1">
                                            @foreach ([0 => 'No', 1 => 'Yes'] as $v => $l)
                                                <label class="cursor-pointer"><input type="radio" wire:model.boolean="outstanding_finance" value="{{ $v }}" class="peer sr-only"><span class="block rounded-lg py-2 text-center text-sm font-semibold text-neutral-500 transition peer-checked:bg-white peer-checked:text-ink-900 peer-checked:shadow-sm">{{ $l }}</span></label>
                                            @endforeach
                                        </div>
                                    </x-field>
                                </div>
                                <x-field label="Asking price" for="asking_price" optional hint="Leave blank if you’d like us to make an offer.">
                                    <div class="relative"><span class="absolute top-1/2 left-3.5 -translate-y-1/2 text-sm text-neutral-400">£</span><input id="asking_price" type="number" inputmode="numeric" min="0" wire:model.blur="asking_price" class="input pl-7"></div>
                                </x-field>
                                <x-field label="Known issues or damage" for="known_issues" optional><textarea id="known_issues" rows="3" wire:model.blur="known_issues" class="input" placeholder="Warning lights, dents, scratches, service due…"></textarea></x-field>

                                <x-field label="Photos" for="photos" optional error="photos.*" hint="Up to 6 photos help us give a more accurate offer.">
                                    <label for="photos" class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-neutral-200 bg-neutral-50 px-6 py-8 text-center transition hover:border-brand-300 hover:bg-brand-50/40">
                                        <x-icon name="photo" class="size-8 text-neutral-400"/>
                                        <span class="mt-2 text-sm font-semibold text-ink-900">Click to add photos</span>
                                        <span class="text-xs text-neutral-400">JPG, PNG or WEBP · max 8MB each</span>
                                        <input id="photos" type="file" wire:model="photos" multiple accept="image/*" class="sr-only">
                                    </label>
                                    <div wire:loading wire:target="photos" class="mt-2 text-xs text-neutral-500">Uploading…</div>
                                    @error('photos')<p class="mt-1.5 text-xs font-medium text-brand-600">{{ $message }}</p>@enderror
                                    @if ($photos)
                                        <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-6">
                                            @foreach ($photos as $i => $photo)
                                                <div class="group relative aspect-square overflow-hidden rounded-xl bg-neutral-100" wire:key="photo-{{ $i }}">
                                                    @if (method_exists($photo, 'isPreviewable') && $photo->isPreviewable())<img src="{{ $photo->temporaryUrl() }}" class="size-full object-cover" alt="">@endif
                                                    <button type="button" wire:click="removePhoto({{ $i }})" class="absolute top-1 right-1 grid size-6 place-items-center rounded-full bg-ink-900/80 text-white" aria-label="Remove photo"><x-icon name="x" class="size-3.5"/></button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </x-field>
                            </div>
                        @elseif ($step === 2)
                            <h2 class="font-display text-2xl font-bold text-ink-900">Your contact details</h2>
                            <div class="mt-6 space-y-5">
                                <x-field label="Full name" for="name"><input id="name" type="text" wire:model.blur="name" autocomplete="name" class="input @error('name') input-error @enderror"></x-field>
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-field label="Email" for="email"><input id="email" type="email" wire:model.blur="email" autocomplete="email" class="input @error('email') input-error @enderror"></x-field>
                                    <x-field label="Phone" for="phone"><input id="phone" type="tel" wire:model.blur="phone" autocomplete="tel" class="input @error('phone') input-error @enderror"></x-field>
                                </div>
                                <x-field label="How should we contact you?" for="contact_preference">
                                    <div class="grid grid-cols-3 gap-2">
                                        @foreach (\App\Models\SellerSubmission::CONTACT_PREFERENCES as $v => $l)
                                            <label class="cursor-pointer"><input type="radio" wire:model="contact_preference" value="{{ $v }}" class="peer sr-only"><span class="block rounded-xl border border-neutral-200 py-2.5 text-center text-sm font-medium text-neutral-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700">{{ $l }}</span></label>
                                        @endforeach
                                    </div>
                                </x-field>
                                <div class="grid gap-5 sm:grid-cols-[1fr_180px]">
                                    <x-field label="Address line 1" for="address_line1"><input id="address_line1" type="text" wire:model.blur="address_line1" autocomplete="address-line1" class="input @error('address_line1') input-error @enderror"></x-field>
                                    <x-field label="Postcode" for="postcode"><input id="postcode" type="text" wire:model.blur="postcode" autocomplete="postal-code" class="input uppercase @error('postcode') input-error @enderror" placeholder="CM1 1AA"></x-field>
                                </div>
                                <x-field label="Address line 2" for="address_line2" optional><input id="address_line2" type="text" wire:model.blur="address_line2" autocomplete="address-line2" class="input"></x-field>
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-field label="Town / city" for="town"><input id="town" type="text" wire:model.blur="town" autocomplete="address-level2" class="input @error('town') input-error @enderror"></x-field>
                                    <x-field label="County" for="county" optional><input id="county" type="text" wire:model.blur="county" class="input"></x-field>
                                </div>
                            </div>
                        @else
                            <h2 class="font-display text-2xl font-bold text-ink-900">Check your details</h2>
                            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                                <div class="rounded-2xl bg-neutral-50 p-5">
                                    <div class="flex items-center justify-between"><h3 class="text-sm font-semibold text-ink-900">Your car</h3><button type="button" wire:click="goTo(1)" class="text-xs font-semibold text-brand-600">Edit</button></div>
                                    <dl class="mt-3 space-y-1.5 text-sm">
                                        @foreach (['Reg' => $registration, 'Car' => "$year $make $model", 'Mileage' => number_format((int) $mileage).' miles', 'Fuel / gearbox' => "$fuel_type · $transmission", 'Finance owing' => $outstanding_finance ? 'Yes' : 'No', 'Asking price' => $asking_price !== '' ? '£'.number_format((int) $asking_price) : 'Make me an offer', 'Photos' => count($photos)] as $k => $v)
                                            <div class="flex justify-between gap-3"><dt class="text-neutral-500">{{ $k }}</dt><dd class="text-right font-medium text-ink-900">{{ $v }}</dd></div>
                                        @endforeach
                                    </dl>
                                </div>
                                <div class="rounded-2xl bg-neutral-50 p-5">
                                    <div class="flex items-center justify-between"><h3 class="text-sm font-semibold text-ink-900">You</h3><button type="button" wire:click="goTo(2)" class="text-xs font-semibold text-brand-600">Edit</button></div>
                                    <dl class="mt-3 space-y-1.5 text-sm">
                                        @foreach (['Name' => $name, 'Email' => $email, 'Phone' => $phone, 'Contact by' => \App\Models\SellerSubmission::CONTACT_PREFERENCES[$contact_preference] ?? '', 'Address' => collect([$address_line1, $town, $postcode])->filter()->join(', ')] as $k => $v)
                                            <div class="flex justify-between gap-3"><dt class="text-neutral-500">{{ $k }}</dt><dd class="text-right font-medium break-all text-ink-900">{{ $v }}</dd></div>
                                        @endforeach
                                    </dl>
                                </div>
                            </div>
                            <label class="mt-6 flex cursor-pointer items-start gap-3 rounded-2xl border border-neutral-200 p-4 @error('terms') !border-brand-400 bg-brand-50/50 @enderror">
                                <input type="checkbox" wire:model="terms" class="mt-0.5 size-5 rounded border-neutral-300 accent-brand-500">
                                <span class="text-sm text-neutral-600">I confirm the details are accurate and agree to the <a href="{{ route('terms') }}" target="_blank" class="font-semibold text-brand-600 underline">terms &amp; conditions</a> (v{{ config('motoworld.terms_version') }}) and <a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-brand-600 underline">privacy policy</a>.</span>
                            </label>
                            @error('terms')<p class="mt-1.5 text-xs font-medium text-brand-600">{{ $message }}</p>@enderror
                        @endif

                        <div class="mt-10 flex items-center justify-between gap-3 border-t border-neutral-100 pt-6">
                            @if ($step > 1)
                                <button type="button" wire:click="back" class="btn-ghost"><x-icon name="arrow-left" class="size-4"/>Back</button>
                            @else
                                <span class="text-xs text-neutral-400">Step 1 of 3</span>
                            @endif
                            <button type="submit" class="btn-primary px-8" wire:loading.attr="disabled" wire:target="next,submit,photos">
                                <svg wire:loading wire:target="next,submit" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M4 12a8 8 0 0 1 8-8" stroke="currentColor" stroke-width="3"/></svg>
                                {{ $step < 3 ? 'Continue' : 'Send my details' }} @if ($step < 3)<x-icon name="arrow-right" class="size-4"/>@endif
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            <div class="mt-10 grid gap-4 sm:grid-cols-3" data-stagger>
                @foreach ([['clipboard', '1. Tell us about it', 'Share your car’s details and a few photos.'], ['banknotes', '2. Get an offer', 'We review and send a fair, no-obligation price.'], ['check-circle', '3. Get paid', 'Agree the deal and we’ll pay you fast.']] as [$icon, $t, $d])
                    <div class="text-center">
                        <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-white text-brand-600 shadow-sm"><x-icon :name="$icon" class="size-6"/></span>
                        <h3 class="mt-3 font-semibold text-ink-900">{{ $t }}</h3>
                        <p class="mt-1 text-sm text-neutral-500">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
