@extends('layouts.app')

@section('title', 'Cryptocurrency Reserves & Treasury Address Pool — Platform Operations')

@section('content')
<x-desk-page title="Cryptocurrency Reserves &amp; Pools" lede="Custody reserves, on-chain liquidity backing, and the Platform Treasury Address Pool.">
    @include('partials.desk.flash')

    {{-- Custody Asset Grid --}}
    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {{-- Bitcoin --}}
        <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-amber-500/10 text-amber-600 font-black text-base ring-1 ring-amber-500/20">
                    ₿
                </span>
                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">
                    Cold Vault
                </span>
            </div>
            <h3 class="mt-4 text-base font-extrabold text-slate-900">Bitcoin (BTC)</h3>
            <p class="mt-2 font-mono text-3xl font-black text-slate-900">
                {{ number_format((float) ($cryptoTotals['BTC'] ?? 0), 4) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">8 Decimals · Multi-sig Vault Custody</p>
        </div>

        {{-- Ethereum --}}
        <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-indigo-500/10 text-indigo-600 font-black text-base ring-1 ring-indigo-500/20">
                    Ξ
                </span>
                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">
                    Smart Contract Pool
                </span>
            </div>
            <h3 class="mt-4 text-base font-extrabold text-slate-900">Ethereum (ETH)</h3>
            <p class="mt-2 font-mono text-3xl font-black text-slate-900">
                {{ number_format((float) ($cryptoTotals['ETH'] ?? 0), 4) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">6 Decimals · Staking &amp; Liquidity Layer</p>
        </div>

        {{-- USD Coin --}}
        <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-blue-500/10 text-blue-600 font-black text-base ring-1 ring-blue-500/20">
                    $
                </span>
                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">
                    1:1 USD Parity
                </span>
            </div>
            <h3 class="mt-4 text-base font-extrabold text-slate-900">USD Coin (USDC)</h3>
            <p class="mt-2 font-mono text-3xl font-black text-slate-900">
                ${{ number_format((float) ($cryptoTotals['USDC'] ?? 0), 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">2 Decimals · Instant Gross Settlement</p>
        </div>

        {{-- US Dollar Aggregate --}}
        <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-emerald-500/10 text-desk-teal font-black text-base ring-1 ring-emerald-500/20">
                    $
                </span>
                <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">
                    Fiat Clearing
                </span>
            </div>
            <h3 class="mt-4 text-base font-extrabold text-slate-900">US Dollar (USD)</h3>
            <p class="mt-2 font-mono text-3xl font-black text-slate-900">
                ${{ number_format((float) ($cryptoTotals['USD'] ?? 0), 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Across Operating, Reserve, &amp; Payroll</p>
        </div>

        {{-- Euro --}}
        <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-slate-200 text-slate-700 font-black text-base">
                    €
                </span>
                <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">
                    FX Pool
                </span>
            </div>
            <h3 class="mt-4 text-base font-extrabold text-slate-900">Euro (EUR)</h3>
            <p class="mt-2 font-mono text-3xl font-black text-slate-900">
                €{{ number_format((float) ($cryptoTotals['EUR'] ?? 0), 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Foreign Exchange Treasury Liquidity</p>
        </div>

        {{-- British Pound --}}
        <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-slate-200 text-slate-700 font-black text-base">
                    £
                </span>
                <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">
                    FX Pool
                </span>
            </div>
            <h3 class="mt-4 text-base font-extrabold text-slate-900">British Pound (GBP)</h3>
            <p class="mt-2 font-mono text-3xl font-black text-slate-900">
                £{{ number_format((float) ($cryptoTotals['GBP'] ?? 0), 2) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Foreign Exchange Treasury Liquidity</p>
        </div>
    </div>

    {{-- Platform Treasury Address Pool Directory Card --}}
    <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <div class="flex items-center gap-2">
                    <span class="flex size-7 items-center justify-center rounded-lg bg-desk-navy text-emerald-300 text-xs font-black">
                        🏛️
                    </span>
                    <h2 class="text-xl font-black text-slate-900">Platform Treasury Address Pool</h2>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    Custodial addresses managed by Emerald Mint Treasury. Each client receives an assigned address from this pool for top-ups.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('operations.fees') }}" class="inline-flex h-9 items-center justify-center rounded-xl border border-slate-200 px-3.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                    Configure Network Fees →
                </a>
            </div>
        </div>

        <div class="mt-6 space-y-6">
            @foreach ($cryptoPools as $coin => $networks)
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-5">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-base font-black text-slate-900">{{ $coin }}</span>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800 uppercase">Active Pool</span>
                    </div>

                    <div class="mt-4 space-y-4">
                        @foreach ($networks as $netName => $addrs)
                            <div>
                                <p class="text-xs font-bold text-slate-700">{{ $netName }}</p>
                                <ul class="mt-2 space-y-2">
                                    @foreach ($addrs as $addr)
                                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/70 bg-white p-3 font-mono text-xs">
                                            <span class="break-all font-semibold text-slate-800">{{ $addr }}</span>
                                            <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 shrink-0">Treasury Pool</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-desk-page>
@endsection

