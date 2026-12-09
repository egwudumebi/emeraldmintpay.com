@props([
    'eyebrow',
    'title',
    'lede' => null,
    'wide' => false,
])

@php
    $width = $wide ? 'max-w-5xl' : 'max-w-3xl';
@endphp

<div class="min-h-screen bg-[#03110c] text-white">
    @include('partials.landing.nav', ['navSolid' => true])

    <main class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="convert-orb convert-orb-a"></div>
            <div class="convert-orb convert-orb-b"></div>
        </div>

        <header class="desk-rise relative mx-auto {{ $width }} px-6 pt-14 pb-8 lg:px-8 lg:pt-20">
            <p class="text-[11px] font-semibold tracking-[0.2em] text-mint uppercase">{{ $eyebrow }}</p>
            <h1 class="mt-4 text-4xl font-extrabold tracking-tight sm:text-5xl">{{ $title }}</h1>
            @if (filled($lede))
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-silver/70">{{ $lede }}</p>
            @endif
        </header>

        <div class="relative mx-auto {{ $width }} px-6 pb-8 lg:px-8">
            {{ $slot }}
            <p class="mt-12 text-xs leading-relaxed text-silver/45">
                Emerald Mint Pay is a financial technology platform, not a bank. Crypto services are subject to market risk. Pages on this desk describe the preview and do not open an account or move funds.
            </p>
        </div>
    </main>

    @include('partials.landing.footer')
</div>
