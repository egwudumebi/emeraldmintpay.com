@extends('layouts.app')

@section('title', 'Whitepaper — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Safety and resources"
    title="Whitepaper"
    lede="A short architecture note for the Emerald Mint preview. This is the paper. There is no separate download."
>
    <div class="desk-rise mb-8 grid gap-3 sm:grid-cols-3" aria-hidden="true">
        <div class="rounded-2xl border border-mint/30 bg-mint/10 px-4 py-3 text-center text-sm font-semibold text-mint">Dollar book</div>
        <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-center text-sm font-semibold text-white">Rate path</div>
        <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-center text-sm font-semibold text-white">No order sent</div>
    </div>
    <div class="space-y-8 text-sm leading-relaxed text-silver/75">
        <section>
            <h2 class="text-xl font-semibold text-white">One ledger</h2>
            <p class="mt-3">Dollar balances, crypto sleeves, and conversions are meant to read as one book. The landing page shows the three pillars: sovereign USD accounts, liquid crypto portfolios, and the instant conversion engine.</p>
        </section>
        <section>
            <h2 class="text-xl font-semibold text-white">The rate book</h2>
            <p class="mt-3">Quotes come from the public Coinbase exchange-rates feed, cached briefly, with a fallback book if that feed is unavailable. The browser never calls Coinbase directly. The seven-day chart is a simulated path anchored to the latest spot.</p>
        </section>
        <section>
            <h2 class="text-xl font-semibold text-white">What the preview refuses</h2>
            <p class="mt-3">Account opening does not create a profile. Sign-in does not open a session. Execute Conversion and Initiate Transfer show a routing toast and stop there. Newsletter addresses are validated and discarded.</p>
        </section>
    </div>
</x-site-page>
@endsection
