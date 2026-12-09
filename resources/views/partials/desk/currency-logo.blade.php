@php
    $code = strtoupper((string) ($currency ?? 'USD'));
    $sizeClass = $size ?? 'size-10';
@endphp

@switch($code)
    @case('BTC')
        <span class="inline-flex {{ $sizeClass }} shrink-0 items-center justify-center rounded-2xl bg-[#F7931A]/12 text-[#F7931A] ring-1 ring-[#F7931A]/25" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="currentColor">
                <path d="M16.62 10.66c.24-1.58-.97-2.43-2.61-2.99l.53-2.14-1.3-.32-.52 2.08c-.34-.08-.69-.16-1.04-.24l.52-2.09-1.3-.32-.53 2.13c-.28-.06-.56-.13-.82-.2l-1.8-.45-.35 1.39s.97.22.95.24c.53.13.62.48.61.76l-.61 2.45c.04.01.08.03.13.05l-.13-.03-.85 3.43c-.06.16-.23.39-.6.3.01.02-.95-.24-.95-.24l-.65 1.49 1.7.42c.32.08.63.16.94.24l-.54 2.17 1.3.32.53-2.14c.36.1.7.19 1.04.27l-.53 2.12 1.3.32.54-2.16c2.22.42 3.89.25 4.59-1.76.57-1.62-.03-2.55-1.2-3.16.85-.2 1.49-.75 1.66-1.9Zm-2.98 4.18c-.4 1.62-3.13.74-4.01.52l.72-2.87c.88.22 3.71.66 3.29 2.35Zm.4-4.2c-.37 1.47-2.64.72-3.38.54l.65-2.6c.74.18 3.12.53 2.73 2.06Z" />
            </svg>
        </span>
        @break

    @case('ETH')
        <span class="inline-flex {{ $sizeClass }} shrink-0 items-center justify-center rounded-2xl bg-[#627EEA]/12 text-[#627EEA] ring-1 ring-[#627EEA]/25" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2 5.8 12.2 12 15.8l6.2-3.6L12 2Zm0 15.2-6.2-3.6L12 22l6.2-8.4-6.2 3.6Z" />
            </svg>
        </span>
        @break

    @case('USDC')
        <span class="inline-flex {{ $sizeClass }} shrink-0 items-center justify-center rounded-2xl bg-[#2775CA]/12 text-[#2775CA] ring-1 ring-[#2775CA]/25" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.3 9.5c-.4-.7-1.2-1.1-2.3-1.1-1.4 0-2.4.7-2.4 1.8 0 2.3 4.8 1.4 4.8 3.8 0 1.1-1 1.9-2.5 1.9-1.2 0-2.1-.5-2.5-1.3M12 6.8v1.5m0 7.4v1.5" />
            </svg>
        </span>
        @break

    @case('EUR')
        <span class="inline-flex {{ $sizeClass }} shrink-0 items-center justify-center rounded-2xl bg-[#003399]/10 text-[#003399] ring-1 ring-[#003399]/20" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.2 7.2A6.5 6.5 0 1 0 17.2 16.8M6 10.5h8.5M6 13.5h7.5" />
            </svg>
        </span>
        @break

    @case('GBP')
        <span class="inline-flex {{ $sizeClass }} shrink-0 items-center justify-center rounded-2xl bg-purple-600/10 text-purple-700 ring-1 ring-purple-600/20" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.5 7.5a3.5 3.5 0 0 0-6.5 1.8v6.2c0 .8-.4 1.5-1 2h8M7.5 12.5h5.5" />
            </svg>
        </span>
        @break

    @default
        <span class="inline-flex {{ $sizeClass }} shrink-0 items-center justify-center rounded-2xl bg-emerald-500/12 text-emerald-600 ring-1 ring-emerald-500/25" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m3-11.5c-.6-.9-1.7-1.5-3-1.5-1.9 0-3.2 1-3.2 2.4 0 3 6.4 1.8 6.4 4.9 0 1.5-1.4 2.6-3.3 2.6-1.5 0-2.7-.6-3.3-1.7" />
            </svg>
        </span>
@endswitch

