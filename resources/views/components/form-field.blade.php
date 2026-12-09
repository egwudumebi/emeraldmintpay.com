@props([
    'name',
    'label',
    'type' => 'text',
    'required' => true,
    'autocomplete' => null,
    'placeholder' => null,
    'hint' => null,
])

@php
    $id = 'field-'.$name;
    $invalid = $errors->has($name);
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">
        {{ $label }}
        @unless ($required)
            <span class="font-medium tracking-normal normal-case text-silver/40">(optional)</span>
        @endunless
    </label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name) }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($required) required @endif
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except('class') }}
        class="mt-2 h-12 w-full rounded-2xl border bg-white/5 px-4 text-sm text-white outline-none placeholder:text-white/35 focus:border-mint focus:ring-4 focus:ring-mint/15 [color-scheme:dark] {{ $invalid ? 'border-red-400' : 'border-white/15' }}"
    >
    @if ($invalid)
        <p id="{{ $id }}-error" class="mt-1.5 text-xs text-rose-300">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-silver/45">{{ $hint }}</p>
    @endif
</div>
