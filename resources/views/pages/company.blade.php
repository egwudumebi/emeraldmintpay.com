@extends('layouts.app')

@section('title', 'Company — Emerald Mint')

@php
    $primary = 'inline-flex h-12 items-center justify-center rounded-xl bg-[#00E599] px-7 text-sm font-bold text-[#050B09] transition hover:bg-[#10B981]';
    $secondary = 'inline-flex h-12 items-center justify-center rounded-xl border border-white/80 px-7 text-sm font-bold text-white transition hover:bg-white hover:text-[#050B09]';

    $values = [
        ['Plain words', 'M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.12 2.99 2.7 3.23 1.09.16 2.19.28 3.3.37V21l4.18-4.18a1.15 1.15 0 0 1 .8-.33 48.3 48.3 0 0 0 5.83-.5c1.59-.23 2.71-1.62 2.71-3.22V6.74c0-1.6-1.12-2.99-2.7-3.23A48.4 48.4 0 0 0 12 3c-2.39 0-4.74.17-7.04.51-1.59.24-2.71 1.63-2.71 3.23v6.02Z', 'Rates, fees and the state of every transfer, explained without jargon.'],
        ['Safety first', 'M12 3 5 6v6c0 4.2 2.8 7.2 7 9 4.2-1.8 7-4.8 7-9V6l-7-3Zm-3 9 2 2 4-4', 'Verified customers, PIN-approved payments and encrypted documents by default.'],
        ['Honest by design', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'We say what the product does today, and what it doesn\'t yet.'],
    ];

    $offer = [
        ['Accounts', 'M3 10.5 12 4l9 6.5M5 10.5V19h14v-8.5M9 19v-5h6v5', 'Personal account details with separate balances.', route('banking')],
        ['Transfers', 'M7 7h11M15 4l3 3-3 3M17 17H6m3 3-3-3 3-3', 'ACH and wire, with saved beneficiaries.', route('legal.fees')],
        ['Exchange rates', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm-8.5-12h17M3.5 15h17', 'Live mid-market rates for 13 currencies.', route('home').'#rates'],
        ['Cards', 'M3 7.5A1.5 1.5 0 0 1 4.5 6h15A1.5 1.5 0 0 1 21 7.5v9a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 16.5v-9ZM3 10h18M7 15h3', 'Debit cards with limits and instant freeze.', route('cards')],
    ];
@endphp

@section('content')
<x-site-page
    eyebrow="Company"
    title="About Emerald Mint"
    lede="We're building a simpler way to hold, send and convert money, with clear rates, real controls and nothing hidden in the small print."
    :crypto-risk="false"
>
    <x-slot:actions>
        <a href="{{ route('register') }}" class="{{ $primary }}">Open an account</a>
        <a href="{{ route('security') }}" class="{{ $secondary }}">Our security</a>
    </x-slot:actions>

    <x-slot:visual>
        <div class="relative mx-auto grid max-w-md grid-cols-2 gap-4">
            @foreach ([['13', 'currencies on the live rate board'], ['4', 'ways to move money'], ['2', 'approvals for large transfers'], ['24/7', 'access from any device']] as [$figure, $label])
                <div @class(['rounded-3xl border border-white/[0.07] bg-[#0B1512] p-6', 'feature-float' => $loop->index === 1 || $loop->index === 2]) style="animation-delay: -{{ $loop->index }}s">
                    <p class="font-display text-6xl leading-none text-[#00E599]">{{ $figure }}</p>
                    <p class="mt-2 text-sm text-silver/65">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </x-slot:visual>

    <section data-reveal>
        <p class="text-xs font-semibold tracking-[0.22em] text-[#10B981] uppercase">What we offer</p>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($offer as [$title, $icon, $body, $href])
                <a href="{{ $href }}" class="group rounded-3xl border border-white/[0.07] bg-[#0B1512] p-6 transition hover:-translate-y-0.5 hover:border-[#10B981]/30">
                    <span class="inline-flex size-11 items-center justify-center rounded-2xl border border-[#10B981]/25 bg-[#10B981]/10 text-[#34D399]">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
                    </span>
                    <h3 class="mt-5 flex items-center justify-between text-base font-semibold text-white">
                        {{ $title }}
                        <svg class="size-4 text-[#34D399] transition group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-3.22-3.22a.75.75 0 1 1 1.06-1.06l4.5 4.5a.75.75 0 0 1 0 1.06l-4.5 4.5a.75.75 0 1 1-1.06-1.06l3.22-3.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" /></svg>
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-silver/65">{{ $body }}</p>
                </a>
            @endforeach
        </div>
    </section>

    <section class="mt-20" data-reveal>
        <p class="text-xs font-semibold tracking-[0.22em] text-[#10B981] uppercase">What we believe</p>
        <h2 class="mt-3 font-display text-5xl tracking-wide text-white uppercase">Money should be easy to understand.</h2>
        <div class="mt-8 grid gap-5 md:grid-cols-3">
            @foreach ($values as [$title, $icon, $body])
                <x-site-feature :title="$title" :icon="$icon" style="--reveal-delay: {{ $loop->index * 80 }}ms">{{ $body }}</x-site-feature>
            @endforeach
        </div>
    </section>

    <section class="mt-16 rounded-3xl border border-white/[0.07] bg-white/[0.02] p-6 sm:p-8" data-reveal>
        <h2 class="text-sm font-bold text-white">Where we are today</h2>
        <p class="mt-2 text-sm leading-relaxed text-silver/65">Emerald Mint Pay is a financial technology platform, not a bank, and there is no deposit-taking bank behind this site today. The product is in preview: accounts, transfers and cards run inside the app while we work toward a licensed banking partner. When that partner is connected, we'll name them here.</p>
    </section>

    <x-site-cta title="Come along for the ride." body="Open an account and see what plain-words banking feels like.">
        <a href="{{ route('register') }}" class="{{ $primary }}">Open an account</a>
        <a href="{{ route('login') }}" class="{{ $secondary }}">Log in</a>
    </x-site-cta>
</x-site-page>
@endsection
