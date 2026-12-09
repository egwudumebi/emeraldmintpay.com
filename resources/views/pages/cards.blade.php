@extends('layouts.app')

@section('title', 'Corporate Cards — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Core products"
    title="Corporate Cards"
    lede="Spend controls for a treasury team: a ceiling on each preview card, a freeze on that card, and the linked dollar account beside the crypto book."
>
    <div class="grid items-center gap-5 lg:grid-cols-[16rem_minmax(0,1fr)]">
        <div class="desk-float relative mx-auto h-44 w-64" aria-hidden="true">
            <div class="absolute inset-0 rotate-[-8deg] rounded-2xl border border-white/10 bg-white/10"></div>
            <div class="absolute inset-0 flex flex-col justify-between rounded-2xl border border-mint/40 bg-gradient-to-br from-[#0b3d2c] to-[#04140f] p-4 shadow-[0_16px_40px_rgba(0,0,0,0.45)]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-[0.16em] text-mint uppercase">Emerald Mint</span>
                    <span class="text-[10px] text-silver/50">Debit</span>
                </div>
                <p class="text-sm tracking-[0.2em] text-white">•••• •••• •••• 4821</p>
                <p class="text-[10px] tracking-[0.14em] text-silver/60 uppercase">Treasury desk</p>
            </div>
        </div>
        <div class="grid gap-4">
            <article class="desk-rise flex gap-4 rounded-3xl border border-white/10 bg-white/5 p-5">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" d="M4 16V8M8 16V5M12 16v-4M16 16V9M20 16v-2" /></svg>
                </span>
                <div>
                    <h2 class="text-lg font-semibold text-white">Desk limits</h2>
                    <p class="mt-2 text-sm leading-relaxed text-silver/70">Set a ceiling per card, freeze a card from the same ledger, and keep payroll spend off the reserve balance.</p>
                </div>
            </article>
            <article class="desk-rise desk-rise-late flex gap-4 rounded-3xl border border-white/10 bg-white/5 p-5">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" d="M7 4h10v16H7zM9 8h6M9 12h6" /></svg>
                </span>
                <div>
                    <h2 class="text-lg font-semibold text-white">Receipts in the book</h2>
                    <p class="mt-2 text-sm leading-relaxed text-silver/70">Card activity is meant to land beside wires and conversions so a treasurer sees one picture of the dollar account.</p>
                </div>
            </article>
        </div>
    </div>
    <p class="mt-8 text-sm leading-relaxed text-silver/70">A book that has left the sample preview can issue a preview card on Operating, Reserve, or Payroll. A purchase posts to that account and sits in Card spend. It is not a live card, and no card network is contacted.</p>
    @include('partials.status-note', ['line' => $cards])
    <div class="mt-6 flex flex-col gap-3 sm:flex-row">
        <a href="{{ auth()->check() ? route('desk.cards') : route('register') }}" class="inline-flex h-12 items-center justify-center rounded-full bg-mint px-6 text-sm font-semibold text-obsidian transition hover:bg-neon">{{ auth()->check() ? 'Open preview cards' : 'Open an Account' }}</a>
        <a href="{{ route('banking') }}" class="inline-flex h-12 items-center justify-center rounded-full border border-white/15 px-6 text-sm font-semibold text-white transition hover:border-mint hover:text-mint">Back to USD Checking</a>
    </div>
</x-site-page>
@endsection
