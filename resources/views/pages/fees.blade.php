@extends('layouts.app')

@section('title', 'Fee Schedule — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Legal &amp; Compliance"
    title="Fee Schedule"
    lede="Transparent issuance, clearing, and platform fee schedule for Emerald Mint Pay accounts. Version {{ $version }}."
>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/10 bg-white/5 px-5 py-3.5">
        <span class="text-xs font-medium text-silver/70">Fee Schedule · Version {{ $version }}</span>
        <a href="{{ route('legal.download', 'fees') }}" class="inline-flex items-center gap-2 rounded-full bg-mint px-4 py-2 text-xs font-bold text-obsidian transition hover:bg-neon">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
            Download PDF
        </a>
    </div>

    <div class="space-y-8">
        <div>
            <h2 class="mb-3 text-sm font-bold tracking-wider text-mint uppercase">Corporate Card Issuance Fees</h2>
            <ul class="grid gap-3">
                @foreach (\App\CardTier::cases() as $tier)
                    <li class="flex items-center justify-between gap-4 rounded-3xl border border-white/10 bg-white/5 px-5 py-4">
                        <div>
                            <span class="block text-sm font-semibold text-white">{{ $tier->value }}</span>
                            <span class="text-xs text-silver/60">{{ $tier->specs() }}</span>
                        </div>
                        <span class="font-mono text-sm font-bold tabular-nums text-mint">${{ number_format($tier->feeUsd(), 2) }} USD</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="mb-3 text-sm font-bold tracking-wider text-mint uppercase">Crypto Deposit Network Fees</h2>
            <ul class="grid gap-3">
                @foreach (\App\Services\CryptoWalletPool::fees() as $feeItem)
                    <li class="flex items-center justify-between gap-4 rounded-3xl border border-white/10 bg-white/5 px-5 py-4">
                        <div>
                            <span class="block text-sm font-semibold text-white">{{ $feeItem['name'] }}</span>
                            <span class="text-xs text-silver/60">{{ $feeItem['network'] }}</span>
                        </div>
                        <span class="font-mono text-sm font-bold tabular-nums text-silver/90">{{ $feeItem['fee'] }} {{ $feeItem['unit'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="mb-1 text-sm font-bold tracking-wider text-mint uppercase">Platform &amp; Account Transfers</h2>
            <p class="mb-3 text-xs text-silver/65">Emerald Mint Pay does not charge a fee for standard Wire or ACH transfers listed below.</p>
            <ul class="grid gap-3">
                @foreach ($fees as $label => $amount)
                    <li class="flex items-center justify-between gap-4 rounded-3xl border border-white/10 bg-white/5 px-5 py-4">
                        <span class="text-sm font-semibold text-white">{{ $label }}</span>
                        <span class="font-mono text-sm tabular-nums text-silver/80">{{ $amount }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-site-page>
@endsection
