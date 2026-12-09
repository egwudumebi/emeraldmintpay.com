@extends('layouts.app')

@section('title', 'USD Checking — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Personal banking"
    title="USD Checking"
    lede="Dollar accounts for private clients and corporate treasuries, with wires, ACH, and a direct path into the conversion desk."
>
    <div class="desk-rise mb-5 rounded-3xl border border-white/10 bg-white/5 p-5" aria-hidden="true">
        <p class="text-[11px] font-semibold tracking-[0.16em] text-silver/50 uppercase">Illustrative settlement week</p>
        <svg class="mt-4 h-24 w-full" viewBox="0 0 420 90" fill="none">
            @foreach ([28, 48, 36, 62, 44, 70, 54] as $index => $height)
                <rect class="desk-bar" x="{{ 18 + ($index * 58) }}" y="{{ 78 - $height }}" width="28" height="{{ $height }}" rx="6" fill="{{ $index === 5 ? '#39ff14' : '#00ffab' }}" fill-opacity="{{ $index === 5 ? '0.95' : '0.45' }}" style="animation-delay: {{ $index * 70 }}ms" />
            @endforeach
        </svg>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <article class="desk-rise rounded-3xl border border-white/10 bg-white/5 p-5">
            <span class="inline-flex size-10 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" d="M4 12h16M14 6l6 6-6 6" /></svg>
            </span>
            <h2 class="mt-4 text-base font-semibold text-white">Domestic rails</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/70">Wires and ACH are prepared for Cedar Clearing Bank. This preview does not contact the bank, and a receive does not credit the book.</p>
        </article>
        <article class="desk-rise desk-rise-late rounded-3xl border border-white/10 bg-white/5 p-5">
            <span class="inline-flex size-10 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" d="M5 7h14M5 12h14M5 17h9" /></svg>
            </span>
            <h2 class="mt-4 text-base font-semibold text-white">Named balances</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/70">Separate operating, reserve, and payroll balances on the preview book. Dollars can move between them. A prepared send sits in Partner hold until it is cancelled.</p>
            <a href="{{ auth()->check() ? route('desk') : route('register') }}" class="mt-3 inline-flex text-sm font-semibold text-mint hover:text-neon">Open the dollar accounts</a>
        </article>
        <article class="desk-rise rounded-3xl border border-white/10 bg-white/5 p-5" style="animation-delay: 180ms">
            <span class="inline-flex size-10 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h11M15 4l3 3-3 3M17 17H6m3 3-3-3 3-3" /></svg>
            </span>
            <h2 class="mt-4 text-base font-semibold text-white">Into crypto</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/70">Move a dollar balance onto BTC, ETH, or USDC from the conversion desk when you choose.</p>
        </article>
    </div>

    @include('partials.status-note', ['line' => $accounts])
    @include('partials.status-note', ['line' => $transfers])

    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
        <a href="{{ route('register') }}" class="inline-flex h-12 items-center justify-center rounded-full bg-mint px-6 text-sm font-semibold text-obsidian transition hover:bg-neon">Open an Account</a>
        <a href="{{ route('cards') }}" class="inline-flex h-12 items-center justify-center rounded-full border border-white/15 px-6 text-sm font-semibold text-white transition hover:border-mint hover:text-mint">Corporate Cards</a>
    </div>
</x-site-page>
@endsection
