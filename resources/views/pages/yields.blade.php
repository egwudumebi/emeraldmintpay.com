@extends('layouts.app')

@section('title', 'Crypto Yields — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Crypto yields"
    title="Crypto Yields"
    lede="Hold BTC, ETH, and USDC for Northvault Custody on this book. The figures below are illustrative ranges for the preview, not quotes and not an offer."
    wide
>
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_17.5rem]">
        <ul class="grid gap-4">
            <li class="desk-rise flex items-center gap-4 rounded-3xl border border-white/10 bg-white/5 px-4 py-4 sm:px-5">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-amber-400 text-sm font-bold text-black">₿</span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-white">Bitcoin</span>
                    <span class="text-sm text-silver/60">Long-horizon treasury sleeve</span>
                </span>
                <svg class="hidden h-10 w-24 sm:block" viewBox="0 0 96 40" fill="none" aria-hidden="true">
                    <path d="M2 28 C 16 30, 24 18, 36 20 S 58 8, 70 14 90 6 94 8" stroke="#f5b942" stroke-width="2" stroke-linecap="round" class="desk-draw" />
                </svg>
                <span class="text-sm font-semibold text-mint">Illustrative</span>
            </li>
            <li class="desk-rise desk-rise-late flex items-center gap-4 rounded-3xl border border-white/10 bg-white/5 px-4 py-4 sm:px-5">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-indigo-400 text-white">
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 1.5 4.5 12.2 12 16.2l7.5-4L12 1.5Zm0 16.1-7.2-4.1L12 22.5l7.2-9L12 17.6Z" /></svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-white">Ethereum</span>
                    <span class="text-sm text-silver/60">Staked sleeve, subject to network timing</span>
                </span>
                <svg class="hidden h-10 w-24 sm:block" viewBox="0 0 96 40" fill="none" aria-hidden="true">
                    <path d="M2 24 C 18 26, 28 12, 42 16 S 64 30, 78 18 92 10 94 12" stroke="#818cf8" stroke-width="2" stroke-linecap="round" class="desk-draw" />
                </svg>
                <span class="text-sm font-semibold text-mint">Illustrative</span>
            </li>
            <li class="desk-rise flex items-center gap-4 rounded-3xl border border-white/10 bg-white/5 px-4 py-4 sm:px-5" style="animation-delay: 220ms">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-sm font-bold text-white">$</span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-white">USD Coin</span>
                    <span class="text-sm text-silver/60">Cash-like sleeve against the dollar</span>
                </span>
                <svg class="hidden h-10 w-24 sm:block" viewBox="0 0 96 40" fill="none" aria-hidden="true">
                    <path d="M2 20 H 94" stroke="#34d399" stroke-width="2" stroke-linecap="round" class="desk-draw" />
                </svg>
                <span class="text-sm font-semibold text-mint">Illustrative</span>
            </li>
        </ul>

        <aside class="desk-rise desk-rise-late rounded-3xl border border-mint/25 bg-[#041910]/80 p-5" aria-hidden="true">
            <p class="text-[11px] font-semibold tracking-[0.16em] text-silver/50 uppercase">Illustrative mix</p>
            <div class="relative mx-auto mt-4 size-44">
                <svg class="size-full -rotate-90" viewBox="0 0 140 140">
                    <circle cx="70" cy="70" r="54" fill="none" stroke="rgba(255,255,255,0.06)" stroke-width="12" />
                    <circle class="desk-arc-btc" cx="70" cy="70" r="54" fill="none" stroke="#f5b942" stroke-width="12" stroke-linecap="round" stroke-dasharray="0 339" />
                    <circle class="desk-arc-eth" cx="70" cy="70" r="54" fill="none" stroke="#818cf8" stroke-width="12" stroke-linecap="round" stroke-dasharray="0 339" stroke-dashoffset="-186" />
                    <circle class="desk-arc-usdc" cx="70" cy="70" r="54" fill="none" stroke="#34d399" stroke-width="12" stroke-linecap="round" stroke-dasharray="0 339" stroke-dashoffset="-288" />
                </svg>
                <p class="absolute inset-0 flex flex-col items-center justify-center text-center">
                    <span class="text-xs tracking-[0.14em] text-silver/45 uppercase">Sleeve</span>
                    <span class="text-lg font-semibold text-white">Preview</span>
                </p>
            </div>
            <ul class="mt-4 space-y-2 text-sm">
                <li class="flex items-center justify-between text-silver/75"><span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-amber-400"></span>Bitcoin</span><span>55%</span></li>
                <li class="flex items-center justify-between text-silver/75"><span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-indigo-400"></span>Ethereum</span><span>30%</span></li>
                <li class="flex items-center justify-between text-silver/75"><span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-emerald-400"></span>USD Coin</span><span>15%</span></li>
            </ul>
        </aside>
    </div>

    <section class="desk-rise mt-5 rounded-3xl border border-white/10 bg-white/5 p-5" aria-label="Illustrative seven-day sleeve path">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-sm font-semibold text-white">Seven-day sleeve path</h2>
            <p class="text-xs text-silver/45">Illustrative. Not a live quote.</p>
        </div>
        <svg class="mt-4 h-40 w-full" viewBox="0 0 640 160" fill="none" role="img" aria-label="Illustrative rising path">
            <defs>
                <linearGradient id="yield-fill" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#39ff14" stop-opacity="0.35" />
                    <stop offset="100%" stop-color="#39ff14" stop-opacity="0" />
                </linearGradient>
            </defs>
            <path class="desk-fill" d="M0 110 C 80 116, 120 78, 190 84 S 300 40, 380 58 520 28 640 22 V 160 H 0 Z" fill="url(#yield-fill)" />
            <path class="desk-draw" d="M0 110 C 80 116, 120 78, 190 84 S 300 40, 380 58 520 28 640 22" stroke="#39ff14" stroke-width="2.5" stroke-linecap="round" />
            @foreach ([0, 106, 212, 320, 426, 532, 640] as $x)
                <line x1="{{ $x }}" y1="16" x2="{{ $x }}" y2="150" stroke="rgba(0,255,171,0.08)" />
            @endforeach
        </svg>
    </section>

    <p class="mt-8 text-sm leading-relaxed text-silver/70">The chart on this page stays illustrative. A book that has left the sample preview can post one preview accrual a day for BTC, ETH, and USDC. That credit stays on the book. It is not a live yield product, and it cannot be withdrawn.</p>

    <div class="mt-6 flex flex-col gap-3 sm:flex-row">
        <a href="{{ auth()->check() ? route('desk.yield') : route('register') }}" class="inline-flex h-12 items-center justify-center rounded-full bg-mint px-6 text-sm font-semibold text-obsidian transition hover:bg-neon">{{ auth()->check() ? 'Open preview yield' : 'Open an Account' }}</a>
        <a href="{{ route('convert') }}" class="inline-flex h-12 items-center justify-center rounded-full border border-white/15 px-6 text-sm font-semibold text-white transition hover:border-mint hover:text-mint">Open the conversion desk</a>
    </div>
</x-site-page>
@endsection
