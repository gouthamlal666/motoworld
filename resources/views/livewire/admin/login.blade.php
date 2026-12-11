<div class="grid min-h-full lg:grid-cols-2">
    <div class="flex flex-col justify-center px-6 py-12 sm:px-12 lg:px-20">
        <div class="mx-auto w-full max-w-sm">
            <a href="{{ route('home') }}"><x-logo class="h-24"/></a>
            <h1 class="mt-10 font-display text-3xl font-extrabold text-ink-900">Welcome back</h1>
            <p class="mt-2 text-sm text-neutral-500">Sign in to manage stock, enquiries and sell requests.</p>

            <form wire:submit="login" class="mt-8 space-y-5" novalidate>
                <x-field label="Email address" for="email">
                    <input id="email" type="email" wire:model="email" autocomplete="username" autofocus class="input @error('email') input-error @enderror">
                </x-field>
                <div x-data="{ show: false }">
                    <x-field label="Password" for="password">
                        <div class="relative">
                            <input id="password" :type="show ? 'text' : 'password'" wire:model="password" autocomplete="current-password" class="input pr-12 @error('password') input-error @enderror">
                            <button type="button" @click="show = !show" class="absolute top-1/2 right-2 grid size-8 -translate-y-1/2 place-items-center rounded-lg text-neutral-400 hover:text-neutral-600" :aria-label="show ? 'Hide password' : 'Show password'"><x-icon name="eye" class="size-5"/></button>
                        </div>
                    </x-field>
                </div>
                <label class="flex items-center gap-2 text-sm text-neutral-600"><input type="checkbox" wire:model="remember" class="size-4 rounded accent-brand-500">Remember me</label>
                <button type="submit" class="btn-primary w-full py-3" wire:loading.attr="disabled">
                    <svg wire:loading wire:target="login" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M4 12a8 8 0 0 1 8-8" stroke="currentColor" stroke-width="3"/></svg>
                    <x-icon name="lock" class="size-4" wire:loading.remove wire:target="login"/>Sign in
                </button>
            </form>
            <p class="mt-10 text-xs text-neutral-400">Staff access only. <a href="{{ route('home') }}" class="underline hover:text-neutral-600">Back to website</a></p>
        </div>
    </div>
    <div class="relative hidden overflow-hidden bg-ink-900 lg:block">
        <img src="https://images.unsplash.com/photo-1494976388531-d1058494cdd8?auto=format&fit=crop&w=1400&q=70" alt="" class="absolute inset-0 size-full object-cover opacity-40">
        <div class="absolute inset-0 bg-gradient-to-t from-ink-950 via-ink-900/40"></div>
        <div class="absolute inset-x-0 bottom-0 p-14">
            <p class="font-display text-3xl font-bold text-white">Run the showroom from one place.</p>
            <p class="mt-3 max-w-md text-neutral-300">Add stock, track leads and reply to customers faster.</p>
        </div>
    </div>
</div>
