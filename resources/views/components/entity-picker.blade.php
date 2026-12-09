@props([
    'entities',
    'selected' => null,
    'invalid' => false,
])

@php
    $hints = [
        'personal' => 'A private account',
        'treasury' => 'Company cash and rails',
        'family-office' => 'Household wealth',
        'institutional' => 'Funds and desks',
    ];
    $current = is_string($selected) ? ($entities[$selected] ?? null) : null;
@endphp

<div class="relative mt-2" data-entity-picker>
    <input type="hidden" name="entity" value="{{ $current ? $selected : '' }}" data-entity-value>
    <button
        id="entity"
        type="button"
        data-entity-toggle
        aria-haspopup="listbox"
        aria-expanded="false"
        @if ($invalid) aria-invalid="true" @endif
        class="flex h-12 w-full items-center gap-3 rounded-2xl border bg-white/5 px-3.5 text-left text-sm outline-none transition focus:border-mint focus:ring-4 focus:ring-mint/15 {{ $invalid ? 'border-red-400' : 'border-white/15' }}"
    >
        <span data-entity-mark class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg border border-mint/30 bg-mint/10 text-mint">
            @if ($current)
                <x-entity-mark :name="$selected" />
            @else
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path stroke-linecap="round" d="M5 8h14M5 12h14M5 16h8" />
                </svg>
            @endif
        </span>
        <span data-entity-label @class(['min-w-0 flex-1 truncate', 'text-white' => (bool) $current, 'text-white/40' => ! $current])>{{ $current ?? 'Select an entity' }}</span>
        <svg class="entity-chevron size-4 shrink-0 text-silver/55" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
        </svg>
    </button>

    <ul data-entity-menu role="listbox" hidden class="entity-menu absolute top-[calc(100%+0.45rem)] right-0 left-0 z-30 overflow-hidden rounded-2xl border border-mint/25 bg-[#07140f]/95 p-1.5 shadow-[0_18px_50px_rgba(0,0,0,0.55)] backdrop-blur">
        @foreach ($entities as $value => $label)
            <li>
                <button
                    type="button"
                    role="option"
                    data-entity-option
                    data-value="{{ $value }}"
                    data-label="{{ $label }}"
                    aria-selected="{{ $selected === $value ? 'true' : 'false' }}"
                    @class([
                        'flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition hover:bg-white/5',
                        'bg-mint/10 text-mint' => $selected === $value,
                        'text-white' => $selected !== $value,
                    ])
                >
                    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg border border-white/10 bg-black/30 text-mint">
                        <x-entity-mark :name="$value" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold">{{ $label }}</span>
                        <span class="block text-xs text-silver/50">{{ $hints[$value] ?? '' }}</span>
                    </span>
                    <svg class="entity-check size-4 shrink-0 text-mint {{ $selected === $value ? '' : 'invisible' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 5 5L20 7" />
                    </svg>
                </button>
            </li>
        @endforeach
    </ul>
</div>
