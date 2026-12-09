@props([
    'name',
    'label',
    'theme' => 'light',
    'hint' => null,
])

@php
    $isDark = $theme === 'dark';
@endphp

<div class="block" data-pin-group>
    <div class="flex items-center justify-between gap-2">
        <span @class([
            'text-xs font-semibold',
            'tracking-[0.14em] text-silver/60 uppercase' => $isDark,
            'text-slate-600' => ! $isDark,
        ])>{{ $label }}</span>

        <button
            type="button"
            data-pin-visibility
            class="inline-flex items-center gap-1 text-[11px] font-semibold transition {{ $isDark ? 'text-mint/80 hover:text-mint' : 'text-slate-400 hover:text-desk-teal' }}"
        >
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
            <span data-pin-visibility-label>Show</span>
        </button>
    </div>

    @if ($hint)
        <p @class(['mt-0.5 text-[11px]', 'text-silver/50' => $isDark, 'text-slate-400' => ! $isDark])>{{ $hint }}</p>
    @endif

    <input type="hidden" name="{{ $name }}" value="" data-pin-hidden>

    <div class="mt-2 grid max-w-[16rem] grid-cols-4 gap-2.5 sm:gap-3">
        @for ($i = 0; $i < 4; $i++)
            <input
                type="password"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="1"
                autocomplete="off"
                data-pin-box
                data-pin-digit="{{ $i }}"
                aria-label="{{ $label }} digit {{ $i + 1 }}"
                placeholder="•"
                @class([
                    'h-13 w-full rounded-2xl border-2 text-center font-mono text-xl font-extrabold outline-none transition',
                    'border-white/15 bg-white/5 text-white placeholder:text-white/25 focus:border-mint focus:bg-white/10 focus:ring-4 focus:ring-mint/15' => $isDark,
                    'border-slate-200/90 bg-slate-50/80 text-slate-900 placeholder:text-slate-300 hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15' => ! $isDark,
                ])
            >
        @endfor
    </div>
</div>

