@php
    $path = match ($name) {
        'dashboard' => 'M4 4h7v7H4V4Zm9 0h7v5h-7V4ZM4 13h7v7H4v-7Zm9 3h7v4h-7v-4Z',
        'card' => 'M3.5 7.5h17v9h-17v-9Zm0 3.5h17',
        'transfer' => 'M7 7h11M15 4l3 3-3 3M17 17H6m3 3-3-3 3-3',
        'transactions' => 'M5 7h14M5 12h14M5 17h10',
        'statement' => 'M7 3.5h7l5 5V20a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Zm7 0v5h5',
        'add' => 'M12 5v14M5 12h14',
        'people' => 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.5-1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM4 19a5 5 0 0 1 10 0M14 19a4 4 0 0 1 6 0',
        'verify' => 'M12 3.5 19 6.5v5.2c0 4.2-2.8 6.8-7 8.8-4.2-2-7-4.6-7-8.8V6.5L12 3.5Zm-2.5 8.5 2 2 4.5-4.5',
        'lock' => 'M8 11V8a4 4 0 0 1 8 0v3M7 11h10v8H7v-8Z',
        'grid' => 'M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 0h6v6h-6v-6Z',
        'bell' => 'M6 16h12l-1.2-2.2a6 6 0 0 1-.8-3V9a4 4 0 0 0-8 0v1.8a6 6 0 0 1-.8 3L6 16Zm4 2a2 2 0 0 0 4 0',
        'support' => 'M7 10a5 5 0 0 1 10 0v2a3 3 0 0 0 3 3h-1a2 2 0 0 1-2 2h-2M7 12H6a2 2 0 0 0-2 2v1a2 2 0 0 0 2 2h1',
        'profile' => 'M12 12a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4ZM5.5 19.2a6.5 6.5 0 0 1 13 0',
        'operations' => 'M4 7h6v6H4V7Zm10 0h6v4h-6V7ZM4 16h6v2H4v-2Zm10-2h6v5h-6v-5Z',
        'book' => 'M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-9.5Z',
        'history' => 'M4 6h16M4 12h16M4 18h10',
        'wire' => 'M4 12h16M14 6l6 6-6 6',
        'yield' => 'M4 16l5-5 3 3 7-8',
        'exchange' => 'M7 7h11M15 4l3 3-3 3M17 17H6m3 3-3-3 3-3',
        'identity' => 'M12 12a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4ZM5.5 19.2a6.5 6.5 0 0 1 13 0',
        'shield' => 'M12 3.5 19 6.5v5.2c0 4.2-2.8 6.8-7 8.8-4.2-2-7-4.6-7-8.8V6.5L12 3.5Z',
        'check' => 'M8 12.5 11 15.5 16.5 9',
        'close' => 'M6 6l12 12M18 6 6 18',
        default => 'M5 12h14',
    };
@endphp
<svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
</svg>
