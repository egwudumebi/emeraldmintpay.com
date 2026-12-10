@php
    $theme ??= 'dark';
@endphp

@if (session('status'))
    <x-alert type="success" :theme="$theme" :messages="[session('status')]" />
@endif

@foreach (['error' => 'error', 'warning' => 'warning', 'info' => 'info'] as $key => $type)
    @if (session($key))
        <x-alert :type="$type" :theme="$theme" :messages="[session($key)]" />
    @endif
@endforeach

@if ($errors->any())
    @php
        $errorCount = $errors->count();
        $shownErrors = array_slice($errors->all(), 0, 4);
        $hiddenErrors = $errorCount - count($shownErrors);
    @endphp
    <x-alert
        type="error"
        :theme="$theme"
        :title="$errorCount > 1 ? $errorCount.' details need your attention' : null"
        :messages="$shownErrors"
    >
        @if ($hiddenErrors > 0)
            <p class="mt-1.5 text-xs font-semibold opacity-80">…and {{ $hiddenErrors }} more, highlighted below.</p>
        @endif
    </x-alert>
@endif
