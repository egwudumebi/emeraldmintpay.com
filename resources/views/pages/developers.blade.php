@extends('layouts.app')

@section('title', 'API Docs — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Safety and resources"
    title="API Docs"
    lede="Two public read endpoints are live. Account, card, and transfer actions stay on the signed-in desk."
    wide
>
    <article class="rounded-3xl border border-white/10 bg-white/5 p-6">
        <h2 class="text-lg font-semibold text-white">Market book</h2>
        <p class="mt-3 text-sm leading-relaxed text-silver/70">Returns units of each currency per 1 USD. <code class="text-mint">source</code> is <code class="text-mint">coinbase</code> when the public feed answers, and <code class="text-mint">fallback</code> when it does not.</p>
        <pre class="mt-4 overflow-x-auto rounded-2xl border border-white/10 bg-black/50 p-4 text-xs leading-relaxed text-mint">GET {{ route('convert.rates') }}

{
  "base": "USD",
  "source": "coinbase",
  "quoted_at": "2026-10-24T00:00:00+00:00",
  "rates": {
    "USD": 1,
    "EUR": 0.92,
    "GBP": 0.78,
    "BTC": 0.000015,
    "ETH": 0.00031,
    "USDC": 1
  }
}</pre>
        <p class="mt-4 text-sm leading-relaxed text-silver/70">A conversion is <span class="text-white">(amount / rates[from]) × rates[to]</span>. The same math runs on the conversion desk.</p>
    </article>
    <article class="mt-6 rounded-3xl border border-white/10 bg-white/5 p-6">
        <h2 class="text-lg font-semibold text-white">Live status</h2>
        <p class="mt-3 text-sm leading-relaxed text-silver/70">Reports rates, accounts, cards, and transfers. <code class="text-mint">state</code> is <code class="text-mint">Live</code> when the public rate book answers, <code class="text-mint">Fallback</code> when it does not, and <code class="text-mint">Preview</code> for the other three. This is not an uptime monitor.</p>
        <pre class="mt-4 overflow-x-auto rounded-2xl border border-white/10 bg-black/50 p-4 text-xs leading-relaxed text-mint">GET {{ route('status.feed') }}</pre>
    </article>
</x-site-page>
@endsection
