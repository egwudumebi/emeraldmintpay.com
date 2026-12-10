@props([
    'eyebrow',
    'title',
    'lede' => null,
    'wide' => false,
    'cryptoRisk' => true,
])

@php
    $width = $wide || isset($visual) ? 'max-w-6xl' : 'max-w-3xl';
@endphp

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
@endpush

@push('scripts')
    @vite('resources/js/landing.js')
@endpush

<div class="min-h-screen bg-[#050B09] text-white" data-select-theme="dark">
    @include('partials.landing.nav', ['navSolid' => true])

    <main class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(255,255,255,0.03)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.03)_1px,transparent_1px)] bg-[size:64px_64px] [mask-image:radial-gradient(ellipse_70%_50%_at_50%_0%,black,transparent)]"></div>
            <div class="absolute -top-40 left-1/2 h-[36rem] w-[60rem] -translate-x-1/2 rounded-full bg-[#10B981]/10 blur-3xl"></div>
        </div>

        <header @class([
            'relative mx-auto px-6 pt-16 pb-12 lg:px-8 lg:pt-24',
            $width,
            'grid items-center gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.9fr)]' => isset($visual),
        ])>
            <div class="desk-rise">
                <p class="text-xs font-semibold tracking-[0.22em] text-[#10B981] uppercase">{{ $eyebrow }}</p>
                <h1 class="mt-4 font-display text-6xl leading-[0.92] tracking-wide uppercase sm:text-7xl">{{ $title }}</h1>
                @if (filled($lede))
                    <p class="mt-5 max-w-xl text-base leading-relaxed text-silver/70 sm:text-lg">{{ $lede }}</p>
                @endif
                @isset($actions)
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">{{ $actions }}</div>
                @endisset
            </div>
            @isset($visual)
                <div class="desk-rise desk-rise-late relative" aria-hidden="true">{{ $visual }}</div>
            @endisset
        </header>

        <div class="relative mx-auto {{ $width }} px-6 pb-20 lg:px-8">
            {{ $slot }}
            <p class="mt-16 border-t border-white/[0.06] pt-6 text-xs leading-relaxed text-silver/45">
                {{ \App\BankPartner::disclosure() }}@if ($cryptoRisk) {{ \App\BankPartner::digitalAssetNotice() }} Crypto services are subject to market risk.@endif Pages on this site describe the preview and do not open an account or move funds.
            </p>
        </div>
    </main>

    @include('partials.landing.footer')
</div>
