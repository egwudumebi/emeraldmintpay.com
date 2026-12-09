@props([
    'name',
    'id',
    'label',
    'autocomplete' => 'current-password',
    'placeholder' => 'At least 8 characters',
])

<div>
    <label for="{{ $id }}" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">{{ $label }}</label>
    <div class="relative mt-2">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="password"
            autocomplete="{{ $autocomplete }}"
            required
            placeholder="{{ $placeholder }}"
            @if ($errors->has($name)) aria-invalid="true" @endif
            class="h-12 w-full rounded-2xl border bg-white/5 px-4 pr-12 text-sm text-white outline-none placeholder:text-white/35 focus:border-mint focus:ring-4 focus:ring-mint/15 {{ $errors->has($name) ? 'border-red-400' : 'border-white/15' }}"
        >
        <button
            type="button"
            data-password-toggle
            aria-controls="{{ $id }}"
            aria-pressed="false"
            aria-label="Show password"
            class="absolute inset-y-0 right-0 inline-flex w-12 items-center justify-center text-silver/50 transition hover:text-mint"
        >
            <svg data-eye-open class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 6.5 12 6.5 21.5 12 21.5 12 18 17.5 12 17.5 2.5 12 2.5 12Z" />
                <circle cx="12" cy="12" r="2.5" />
            </svg>
            <svg data-eye-shut class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3.5 21 20.5M9.9 9.9A2.5 2.5 0 0 0 14 14M6.1 6.7C4.2 8 2.8 10 2.5 12c0 0 3.5 5.5 9.5 5.5 1.6 0 3-.4 4.2-1M10.6 6.6A9 9 0 0 1 12 6.5c6 0 9.5 5.5 9.5 5.5a16 16 0 0 1-2.2 2.8" />
            </svg>
        </button>
    </div>
</div>
