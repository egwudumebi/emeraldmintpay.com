@props([
    'name',
    'label',
    'countries',
    'placeholder' => 'Select a country',
])

@php
    $id = 'field-'.$name;
    $invalid = $errors->has($name);
    $selected = old($name);
@endphp

@once
    @push('scripts')
        @vite('resources/js/country-select.js')
    @endpush
@endonce

<div {{ $attributes->only('class') }} data-country-select>
    <label for="{{ $id }}" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">{{ $label }}</label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        required
        data-country-native
        data-native-select
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        class="mt-2 h-12 w-full rounded-2xl border bg-white/5 px-4 text-sm text-white outline-none focus:border-mint focus:ring-4 focus:ring-mint/15 [color-scheme:dark] {{ $invalid ? 'border-red-400' : 'border-white/15' }}"
    >
        <option value="" class="bg-obsidian">{{ $placeholder }}</option>
        @foreach ($countries as $code => $country)
            <option value="{{ $country }}" data-code="{{ strtolower($code) }}" class="bg-obsidian" @selected($selected === $country)>{{ $country }}</option>
        @endforeach
    </select>
    @if ($invalid)
        <p id="{{ $id }}-error" class="mt-1.5 text-xs text-rose-300">{{ $errors->first($name) }}</p>
    @endif
</div>
