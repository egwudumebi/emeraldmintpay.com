@extends('layouts.app')

@section('title', 'Add Money (Crypto Top-Up) — Emerald Mint')

@section('content')
<x-desk-page title="Add Money" lede="Top up your account using your assigned treasury pool address.">
    @include('partials.desk.flash')

    @php
        $operatingBalance = ($bucketBalances ?? collect())->get('operating')?->formattedAmount() ?? '0.00';
        $reserveBalance = ($bucketBalances ?? collect())->get('reserve')?->formattedAmount() ?? '0.00';
        $payrollBalance = ($bucketBalances ?? collect())->get('payroll')?->formattedAmount() ?? '0.00';
    @endphp

    {{-- Top KPI Summary Strip --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Operating USD</p>
                <span class="inline-flex size-9 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300">
                    @include('partials.desk.icon', ['name' => 'add'])
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="text-sm font-bold text-slate-400">$</span>
                <p class="text-2xl font-black tracking-tight text-slate-900 tabular-nums">{{ $operatingBalance }}</p>
                <span class="text-xs font-semibold text-slate-400">USD</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Primary settlement &amp; conversion bucket</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Crypto Custody Vault</p>
                <span class="inline-flex size-9 items-center justify-center rounded-2xl bg-emerald-50 text-desk-teal">
                    @include('partials.desk.icon', ['name' => 'coins'])
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <p class="font-mono text-lg font-black text-slate-900">
                    {{ ($cryptoBalances ?? collect())->get('BTC')?->formattedAmount() ?? '0.00' }} BTC
                </p>
                <span class="text-slate-300">·</span>
                <p class="font-mono text-xs font-bold text-slate-600">
                    {{ ($cryptoBalances ?? collect())->get('USDT')?->formattedAmount() ?? '0.00' }} USDT
                </p>
            </div>
            <p class="mt-1 text-xs text-slate-500">Spot treasury &amp; on-chain clearing balances</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Deposit requests</p>
                <span class="inline-flex size-9 items-center justify-center rounded-2xl bg-slate-100 text-slate-700">
                    @include('partials.desk.icon', ['name' => 'transactions'])
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <p class="text-2xl font-black tracking-tight text-slate-900 tabular-nums">{{ $requests->count() }}</p>
                <span class="text-xs font-semibold text-slate-500">recorded on book</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">On-chain crypto top-up &amp; manual review queue</p>
        </div>
    </div>

    @php
        $defaultCrypto = 'USDT';
        $defaultNetwork = 'Tron (TRC-20)';
        $defaultAddress = $cryptoPool['USDT']['networks']['Tron (TRC-20)']['address'] ?? '';
        $defaultFee = ($cryptoPool['USDT']['networks']['Tron (TRC-20)']['fee'] ?? '1.00') . ' USDT';
        $defaultExplorerUrl = $cryptoPool['USDT']['networks']['Tron (TRC-20)']['explorer_address_url'] ?? '#';
    @endphp

    {{-- Main Top-Up Station --}}
    <div class="space-y-8">
        {{-- Mode Switcher Banner (Crypto Top-Up vs Legacy Wire) --}}
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-slate-200/90 bg-white p-4 shadow-xs">
            <div class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300 font-bold text-sm">
                    ₮
                </span>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Institutional Top-Up Method</h3>
                    <p class="text-xs text-slate-500">Fund your book with crypto assets directly into the treasury pool</p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 rounded-2xl bg-slate-100 p-1">
                <button
                    type="button"
                    id="btn-mode-crypto"
                    class="rounded-xl px-4 py-2 text-xs font-bold transition bg-desk-navy text-white shadow-xs"
                >
                    Crypto Top-Up (Direct)
                </button>
                <button
                    type="button"
                    id="btn-mode-legacy"
                    class="rounded-xl px-4 py-2 text-xs font-bold transition text-slate-600 hover:text-slate-900"
                >
                    Wire &amp; Card Clearing
                </button>
            </div>
        </div>

        {{-- CRYPTO TOP-UP SECTION --}}
        <div id="section-crypto-topup" class="grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] lg:items-start">
            {{-- Left: Sequential 3-Step Crypto Top-Up Wizard --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7" data-deposit-wizard data-initial-step="{{ $errors->hasAny(['amount', 'txid']) ? 3 : 1 }}">
                <div class="border-b border-slate-100 pb-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-800 ring-1 ring-emerald-200/70">
                            <span class="size-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Institutional Liquidity Rail
                        </span>
                        <span class="font-mono text-[11px] font-bold text-slate-400" data-deposit-step-label>Step 1 of 3</span>
                    </div>
                    <h2 class="mt-2.5 text-xl font-black text-slate-900">Deposit via Cryptocurrency</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Complete each step in order to fund your account via our Treasury liquidity pool.
                    </p>

                    {{-- 3-Step Progress Bar --}}
                    <div class="mt-5 grid grid-cols-3 gap-2.5">
                        <div data-deposit-pill="1" class="flex items-center gap-2 rounded-xl border border-desk-teal/40 bg-emerald-50/50 px-3 py-2 text-xs font-bold text-desk-navy">
                            <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-desk-teal text-[10px] font-black text-white">1</span>
                            <span class="truncate">Asset &amp; Network</span>
                        </div>
                        <div data-deposit-pill="2" class="flex items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-500">
                            <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-[10px] font-black text-slate-600">2</span>
                            <span class="truncate">Send &amp; QR</span>
                        </div>
                        <div data-deposit-pill="3" class="flex items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-500">
                            <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-[10px] font-black text-slate-600">3</span>
                            <span class="truncate">Confirm TXID</span>
                        </div>
                    </div>
                </div>

                {{-- STEP 1: Select Asset & Network --}}
                <div data-deposit-step="1" class="mt-6 space-y-6">
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-500">Select Asset</label>
                            <span class="text-[11px] font-medium text-slate-400">4 Supported Currencies</span>
                        </div>
                        <div class="mt-2.5 grid grid-cols-2 gap-3 sm:grid-cols-4" id="crypto-asset-list">
                            @php
                                $coinIcons = [
                                    'USDT' => ['symbol' => '₮', 'bg' => 'bg-emerald-500', 'tag' => 'Tether'],
                                    'USDC' => ['symbol' => 'Ⓢ', 'bg' => 'bg-blue-500', 'tag' => 'USD Coin'],
                                    'BTC' => ['symbol' => '₿', 'bg' => 'bg-amber-500', 'tag' => 'Bitcoin'],
                                    'ETH' => ['symbol' => 'Ξ', 'bg' => 'bg-indigo-500', 'tag' => 'Ethereum'],
                                ];
                            @endphp
                            @foreach ($cryptoPool as $coin => $data)
                                @php
                                    $meta = $coinIcons[$coin] ?? ['symbol' => '●', 'bg' => 'bg-slate-700', 'tag' => $data['name']];
                                    $isSelected = $coin === $defaultCrypto;
                                @endphp
                                <button
                                    type="button"
                                    data-crypto-btn="{{ $coin }}"
                                    class="crypto-asset-btn group flex flex-col items-start justify-between rounded-2xl border p-4 text-left transition-all {{ $isSelected ? 'border-desk-navy bg-desk-navy text-white shadow-md ring-2 ring-desk-navy/20' : 'border-slate-200/90 bg-slate-50/60 text-slate-800 hover:border-slate-300 hover:bg-white' }}"
                                >
                                    <div class="flex w-full items-center justify-between">
                                        <span class="flex size-8 items-center justify-center rounded-xl {{ $meta['bg'] }} text-white font-bold text-xs shadow-2xs">
                                            {{ $meta['symbol'] }}
                                        </span>
                                        <span class="font-mono text-xs font-black tracking-tight {{ $isSelected ? 'text-emerald-300' : 'text-slate-900 group-hover:text-desk-teal' }}">
                                            {{ $coin }}
                                        </span>
                                    </div>
                                    <div class="mt-3">
                                        <p class="text-[11px] font-semibold {{ $isSelected ? 'text-slate-300' : 'text-slate-500' }}">{{ $data['name'] }}</p>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-500">Select Network</label>
                            <span class="text-[11px] font-medium text-slate-400">Protocol for transfer</span>
                        </div>
                        <div class="mt-2.5 flex flex-wrap gap-2.5" id="crypto-network-list">
                            @foreach ($cryptoPool as $coin => $data)
                                @foreach ($data['networks'] as $netName => $netInfo)
                                    @php
                                        $isNetSelected = ($coin === $defaultCrypto && $netName === $defaultNetwork);
                                    @endphp
                                    <button
                                        type="button"
                                        data-net-for="{{ $coin }}"
                                        data-net-btn="{{ $netName }}"
                                        class="crypto-network-btn inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition-all {{ $coin === $defaultCrypto ? '' : 'hidden' }} {{ $isNetSelected ? 'bg-emerald-600 text-white shadow-xs ring-2 ring-emerald-500/30' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                                    >
                                        <span class="size-2 rounded-full {{ $isNetSelected ? 'bg-white' : 'bg-slate-400' }}"></span>
                                        {{ $netName }}
                                    </button>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/70 px-4 py-3.5 text-xs">
                        <div>
                            <span class="text-slate-500">Selected Rail:</span>
                            <strong class="ml-1 font-bold text-slate-900" id="step1-rail-summary">{{ $defaultCrypto }} · {{ $defaultNetwork }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500">Est. Network Fee:</span>
                            <strong class="ml-1 font-mono font-bold text-desk-teal" id="step1-fee-summary">{{ $defaultFee }}</strong>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-5">
                        <button
                            type="button"
                            data-deposit-next="2"
                            class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600 sm:w-auto"
                        >
                            <span>Continue to Deposit Address</span>
                            @include('partials.desk.icon', ['name' => 'arrow-right', 'class' => 'size-4'])
                        </button>
                    </div>
                </div>

                {{-- STEP 2: QR Code & Assigned Treasury Address --}}
                <div data-deposit-step="2" class="mt-6 hidden space-y-6">
                    <div class="rounded-3xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50/50 via-white to-slate-50/70 p-6 shadow-sm ring-1 ring-emerald-300/30">
                        <div class="flex flex-col items-center gap-6 sm:flex-row sm:items-start">
                            {{-- QR Code Viewfinder Card --}}
                            <div class="flex shrink-0 flex-col items-center">
                                <div class="relative rounded-2xl border-2 border-emerald-500/20 bg-white p-3 shadow-md">
                                    <div class="pointer-events-none absolute -top-1 -left-1 size-3 border-t-2 border-l-2 border-emerald-600"></div>
                                    <div class="pointer-events-none absolute -top-1 -right-1 size-3 border-t-2 border-r-2 border-emerald-600"></div>
                                    <div class="pointer-events-none absolute -bottom-1 -left-1 size-3 border-b-2 border-l-2 border-emerald-600"></div>
                                    <div class="pointer-events-none absolute -bottom-1 -right-1 size-3 border-b-2 border-r-2 border-emerald-600"></div>

                                    <div id="crypto-qrcode-box" class="flex size-[170px] items-center justify-center rounded-lg bg-white">
                                        <span class="animate-pulse text-xs font-medium text-slate-400">Generating QR...</span>
                                    </div>
                                </div>
                                <span class="mt-2.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-slate-600 uppercase">
                                    Scan to Transfer
                                </span>
                            </div>

                            {{-- Address & Actions --}}
                            <div class="min-w-0 flex-1 space-y-3.5 text-center sm:text-left">
                                <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                                    <span id="badge-crypto-name" class="rounded-md bg-desk-navy px-2.5 py-0.5 font-mono text-[11px] font-bold text-emerald-300 uppercase shadow-2xs">
                                        {{ $defaultCrypto }}
                                    </span>
                                    <span id="badge-network-name" class="rounded-md bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700">
                                        {{ $defaultNetwork }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-md bg-emerald-100/80 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                        <span class="size-1.5 rounded-full bg-emerald-600"></span>
                                        Treasury Pool
                                    </span>
                                </div>

                                <div>
                                    <p class="text-xs font-bold text-slate-600">Assigned Treasury Pool Address:</p>
                                    <div
                                        id="crypto-address-display"
                                        class="mt-1.5 break-all rounded-xl border border-slate-200/90 bg-white p-3.5 font-mono text-xs font-extrabold text-slate-900 shadow-2xs select-all transition hover:border-emerald-400"
                                    >
                                        {{ $defaultAddress }}
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1 sm:justify-start">
                                    <button
                                        type="button"
                                        id="crypto-copy-btn"
                                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600 active:scale-95"
                                    >
                                        <span id="crypto-copy-icon">📋</span>
                                        <span id="crypto-copy-text">Copy Address</span>
                                    </button>

                                    <a
                                        href="{{ $defaultExplorerUrl }}"
                                        target="_blank"
                                        id="crypto-explorer-link"
                                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:bg-slate-50 hover:text-desk-teal"
                                    >
                                        <span>Explorer</span>
                                        <span class="text-xs">↗</span>
                                    </a>

                                    <div class="inline-flex h-10 items-center rounded-xl bg-slate-100/90 px-3 text-[11px] text-slate-600">
                                        Fee: &nbsp;<strong class="font-mono text-slate-900" id="crypto-fee-display">{{ $defaultFee }}</strong>
                                    </div>
                                </div>

                                <div class="rounded-2xl border border-amber-200/80 bg-amber-50/70 p-3 text-[11px] leading-relaxed text-amber-900">
                                    <span class="font-bold">Notice:</span> Send only <span class="font-black underline" id="crypto-warn-coin">{{ $defaultCrypto }}</span> on <span class="font-black underline" id="crypto-warn-net">{{ $defaultNetwork }}</span>. Wrong-network transfers cannot be recovered.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                        <button
                            type="button"
                            data-deposit-prev="1"
                            class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                        >
                            ← Change Asset / Network
                        </button>
                        <button
                            type="button"
                            data-deposit-next="3"
                            class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600"
                        >
                            <span>I've Sent the Transfer</span>
                            @include('partials.desk.icon', ['name' => 'arrow-right', 'class' => 'size-4'])
                        </button>
                    </div>
                </div>

                {{-- STEP 3: Submit Transfer Notice (TXID) --}}
                <div data-deposit-step="3" class="mt-6 hidden space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200/80 bg-slate-50/70 px-4 py-3 text-xs">
                        <span class="font-semibold text-slate-600">Depositing <strong class="text-slate-900" id="step3-rail-summary">{{ $defaultCrypto }} ({{ $defaultNetwork }})</strong></span>
                        <button type="button" data-deposit-prev="1" class="font-bold text-desk-teal hover:underline">Change</button>
                    </div>

                    <form method="POST" action="{{ route('desk.deposit.crypto') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="currency" id="form-crypto-currency" value="{{ $defaultCrypto }}">
                        <input type="hidden" name="network" id="form-crypto-network" value="{{ $defaultNetwork }}">
                        <input type="hidden" name="assigned_address" id="form-crypto-address" value="{{ $defaultAddress }}">

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Amount Transferred</label>
                                <div class="relative mt-1.5">
                                    <input
                                        type="number"
                                        step="any"
                                        min="0.00000001"
                                        name="amount"
                                        value="{{ old('amount') }}"
                                        placeholder="0.00"
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 pr-16 font-mono text-sm font-bold text-slate-900 outline-none focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15"
                                        required
                                    >
                                    <span class="absolute inset-y-0 right-3.5 flex items-center font-mono text-xs font-bold text-slate-400" id="form-currency-symbol">{{ $defaultCrypto }}</span>
                                </div>
                                @error('amount')
                                    <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Credit Target Balance</label>
                                <select
                                    name="bucket"
                                    class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-900 outline-none focus:border-desk-teal"
                                >
                                    <option value="operating">Operating Balance (Direct / Auto-convert)</option>
                                    <option value="spot">Spot Crypto Custody Vault</option>
                                    <option value="reserve">Reserve Treasury Vault</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Transaction Hash / TXID</label>
                            <input
                                type="text"
                                name="txid"
                                value="{{ old('txid') }}"
                                placeholder="e.g. 0x819fb... or 4a5e1e... (from your wallet receipt)"
                                class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 font-mono text-xs text-slate-900 outline-none focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15"
                                required
                            >
                            @error('txid')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                            <button
                                type="button"
                                data-deposit-prev="2"
                                class="inline-flex h-12 items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                            >
                                ← Back to Address
                            </button>
                            <button
                                type="submit"
                                class="inline-flex h-12 flex-1 items-center justify-center rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600 active:scale-[0.99]"
                            >
                                Submit Crypto Deposit for Verification
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            {{-- Right Column: Deposit Queue & Instructions --}}
            <div class="space-y-6">
                {{-- Queue of Submitted Requests --}}
                <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" id="card-recent-requests">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">Recent requests</h2>
                            <p class="text-xs text-slate-500">Submitted funding notices on your book</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-bold text-slate-600">{{ $requests->count() }}</span>
                    </div>

                    @if ($requests->isEmpty())
                        <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center">
                            <p class="text-sm font-medium text-slate-500">No deposit requests yet.</p>
                            <p class="mt-1 text-xs text-slate-400">Transfer crypto and submit your TXID to fund your book.</p>
                        </div>
                    @else
                        <ul class="mt-4 space-y-3">
                            @foreach ($requests as $req)
                                <li class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4 transition hover:bg-white hover:border-slate-300">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="font-extrabold text-slate-900 text-sm">{{ $req->summary() }}</p>
                                            <time class="mt-1 block text-[11px] text-slate-400">{{ $req->created_at?->format('M j, Y g:i A') }}</time>
                                        </div>
                                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $req->status === \App\DepositStatus::Credited ? 'bg-emerald-100 text-emerald-800' : ($req->status === \App\DepositStatus::Declined ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ $req->status->label() }}
                                        </span>
                                    </div>

                                    @if ($req->txid)
                                        <div class="mt-2.5 flex items-center justify-between border-t border-slate-200/60 pt-2 text-[11px]">
                                            <span class="font-mono text-slate-500 truncate max-w-[12rem]">TX: {{ substr($req->txid, 0, 16) }}...</span>
                                            @if ($req->explorerUrl())
                                                <a href="{{ $req->explorerUrl() }}" target="_blank" class="font-bold text-desk-teal hover:underline">
                                                    Explorer ↗
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Treasury Architecture Disclosure --}}
                <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6 text-xs text-slate-600 space-y-2.5">
                    <h3 class="font-extrabold text-slate-900 text-sm">How It Works</h3>
                    <p class="text-slate-500">1. Copy or scan your assigned treasury address.</p>
                    <p class="text-slate-500">2. Send crypto from your wallet or exchange.</p>
                    <p class="text-slate-500">3. Submit the TXID below for admin verification &amp; credit.</p>
                </section>
            </div>
        </div>

        {{-- LEGACY CARD / WIRE SECTION (Preserved for compatibility and full test pass) --}}
        <div id="section-legacy-clearing" class="hidden grid gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] xl:items-start">
            <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300">
                        @include('partials.desk.icon', ['name' => 'add'])
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Deposit request</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Deposit funds into your USD account. Requests are reviewed and settled by Treasury operations.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('desk.deposit.store') }}" class="mt-5 space-y-5">
                    @csrf

                    <div>
                        <p class="text-xs font-semibold text-slate-600">Target dollar account</p>
                        <div class="mt-2 grid grid-cols-3 gap-2.5">
                            @foreach ($accounts as $account)
                                @php
                                    $bal = ($bucketBalances ?? collect())->get($account->value)?->formattedAmount() ?? '0.00';
                                @endphp
                                <label class="group flex cursor-pointer flex-col justify-between rounded-2xl border border-slate-200/90 bg-slate-50/70 p-3.5 transition hover:border-slate-300 has-checked:border-desk-navy has-checked:bg-desk-navy has-checked:text-white">
                                    <input type="radio" name="bucket" value="{{ $account->value }}" class="sr-only" @checked(old('bucket', 'operating') === $account->value)>
                                    <span class="text-xs font-bold tracking-wide uppercase">{{ $account->label() }}</span>
                                    <span class="mt-1.5 text-xs font-semibold tabular-nums opacity-75">${{ $bal }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <label class="block text-xs font-semibold text-slate-600">
                        Deposit method
                        <select name="method" class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none">
                            <option value="card" @selected(old('method', 'card') === 'card')>Card — Instant request</option>
                            <option value="wire" @selected(old('method') === 'wire')>Wire — Fedwire rail</option>
                            <option value="ach" @selected(old('method') === 'ach')>ACH — Local US rail</option>
                        </select>
                    </label>

                    <div class="rounded-2xl border border-slate-200/90 bg-slate-50/70 p-3.5 transition focus-within:border-desk-teal focus-within:bg-white focus-within:ring-4 focus-within:ring-desk-teal/12">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-600">Amount</span>
                            <span class="text-xs text-slate-400">USD</span>
                        </div>
                        <div class="relative mt-2">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-1 text-base font-semibold text-slate-400">$</span>
                            <input name="amount" value="{{ old('amount') }}" placeholder="100.00" class="h-10 w-full bg-transparent pl-5 pr-2 font-mono text-xl font-bold text-slate-900 outline-none placeholder:text-slate-300">
                        </div>
                    </div>

                    <label class="block text-xs font-semibold text-slate-600">
                        Card details
                        <span class="relative mt-1.5 block">
                            <input name="card_number" type="text" inputmode="numeric" placeholder="4242 4242 4242 9876" class="h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 font-mono text-sm tracking-wider text-slate-900 outline-none">
                        </span>
                    </label>

                    <p class="rounded-2xl bg-slate-50 p-3 text-xs text-slate-500">
                        Only the last 4 digits are stored for the request. No live card charge is made.
                    </p>

                    <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-full bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-[#17b889]">
                        Submit deposit request
                    </button>
                </form>
            </section>

            <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
                <h2 class="text-base font-bold text-slate-900">Direct wire &amp; ACH details</h2>
                <p class="mt-1 text-xs text-slate-500">Institutional clearing coordinates via {{ \App\PartnerBank::NAME }}</p>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <dt class="text-slate-400">Receiving bank</dt>
                        <dd class="mt-1 font-bold text-slate-900">{{ \App\PartnerBank::NAME }}</dd>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <dt class="text-slate-400">ABA routing</dt>
                        <dd class="mt-1 font-mono font-bold text-slate-900">026013673</dd>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <dt class="text-slate-400">SWIFT / BIC</dt>
                        <dd class="mt-1 font-mono font-bold text-slate-900">EMMINTUS33</dd>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-3">
                        <dt class="text-slate-400">Beneficiary reference</dt>
                        <dd class="mt-1 font-mono font-bold text-desk-teal">EM-{{ str_pad((string) auth()->id(), 6, '0', STR_PAD_LEFT) }}</dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>

    {{-- QRCode.js client script --}}
    <script src="{{ asset('js/qrcode.min.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cryptoPoolData = @json($cryptoPool ?? []);
            let currentCrypto = '{{ $defaultCrypto }}';
            let currentNetwork = '{{ $defaultNetwork }}';

            const qrBox = document.getElementById('crypto-qrcode-box');
            const addrDisplay = document.getElementById('crypto-address-display');
            const feeDisplay = document.getElementById('crypto-fee-display');
            const explorerLink = document.getElementById('crypto-explorer-link');
            const badgeCrypto = document.getElementById('badge-crypto-name');
            const badgeNet = document.getElementById('badge-network-name');
            const warnCoin = document.getElementById('crypto-warn-coin');
            const warnNet = document.getElementById('crypto-warn-net');
            const formCrypto = document.getElementById('form-crypto-currency');
            const formNet = document.getElementById('form-crypto-network');
            const formAddr = document.getElementById('form-crypto-address');
            const formSym = document.getElementById('form-currency-symbol');
            const copyBtn = document.getElementById('crypto-copy-btn');
            const copyText = document.getElementById('crypto-copy-text');
            const copyIcon = document.getElementById('crypto-copy-icon');

            let qrInstance = null;

            function getActiveInfo() {
                if (cryptoPoolData[currentCrypto] && cryptoPoolData[currentCrypto].networks && cryptoPoolData[currentCrypto].networks[currentNetwork]) {
                    return cryptoPoolData[currentCrypto].networks[currentNetwork];
                }
                return { address: '', fee: '0.00', unit: currentCrypto, explorer_address_url: '#' };
            }

            function renderQr(address) {
                if (!qrBox) return;
                qrBox.innerHTML = '';
                if (!address) {
                    qrBox.innerHTML = '<span class="text-xs text-slate-400 font-medium">No address assigned</span>';
                    return;
                }
                if (typeof window.QRCode === 'function') {
                    try {
                        qrInstance = new window.QRCode(qrBox, {
                            text: address,
                            width: 170,
                            height: 170,
                            colorDark: '#042429',
                            colorLight: '#ffffff',
                            correctLevel: window.QRCode.CorrectLevel.M
                        });
                    } catch (e) {
                        qrBox.innerHTML = '<span class="text-xs text-slate-400 font-mono break-all p-2">' + address + '</span>';
                    }
                } else {
                    qrBox.innerHTML = '<span class="text-xs text-slate-400 font-mono break-all p-2">' + address + '</span>';
                }
            }

            const step1Rail = document.getElementById('step1-rail-summary');
            const step1Fee = document.getElementById('step1-fee-summary');
            const step3Rail = document.getElementById('step3-rail-summary');
            const wizard = document.querySelector('[data-deposit-wizard]');

            function showDepositStep(stepNum) {
                if (!wizard) return;
                wizard.querySelectorAll('[data-deposit-step]').forEach(function (el) {
                    if (Number(el.getAttribute('data-deposit-step')) === stepNum) {
                        el.classList.remove('hidden');
                    } else {
                        el.classList.add('hidden');
                    }
                });
                const stepLabel = wizard.querySelector('[data-deposit-step-label]');
                if (stepLabel) stepLabel.textContent = 'Step ' + stepNum + ' of 3';

                const labels = { 1: 'Asset & Network', 2: 'Send & QR', 3: 'Confirm TXID' };
                [1, 2, 3].forEach(function (n) {
                    const pill = wizard.querySelector('[data-deposit-pill="' + n + '"]');
                    if (!pill) return;
                    if (n < stepNum) {
                        pill.className = 'flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs font-bold text-emerald-800';
                        pill.innerHTML = '<span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-[10px] font-black text-white">✓</span><span class="truncate">' + labels[n] + '</span>';
                    } else if (n === stepNum) {
                        pill.className = 'flex items-center gap-2 rounded-xl border border-desk-teal/40 bg-emerald-50/50 px-3 py-2 text-xs font-bold text-desk-navy';
                        pill.innerHTML = '<span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-desk-teal text-[10px] font-black text-white">' + n + '</span><span class="truncate">' + labels[n] + '</span>';
                    } else {
                        pill.className = 'flex items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-500';
                        pill.innerHTML = '<span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-[10px] font-black text-slate-600">' + n + '</span><span class="truncate">' + labels[n] + '</span>';
                    }
                });

                if (stepNum === 2) {
                    renderQr(getActiveInfo().address);
                }
            }

            if (wizard) {
                wizard.querySelectorAll('[data-deposit-next]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        showDepositStep(Number(this.getAttribute('data-deposit-next')));
                    });
                });
                wizard.querySelectorAll('[data-deposit-prev]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        showDepositStep(Number(this.getAttribute('data-deposit-prev')));
                    });
                });
            }

            function updateUI() {
                const info = getActiveInfo();
                if (addrDisplay) addrDisplay.textContent = info.address;
                if (feeDisplay) feeDisplay.textContent = info.fee + ' ' + (info.unit || currentCrypto);
                if (step1Rail) step1Rail.textContent = currentCrypto + ' · ' + currentNetwork;
                if (step1Fee) step1Fee.textContent = info.fee + ' ' + (info.unit || currentCrypto);
                if (step3Rail) step3Rail.textContent = currentCrypto + ' (' + currentNetwork + ')';
                if (explorerLink) {
                    explorerLink.href = info.explorer_address_url || '#';
                }
                if (badgeCrypto) badgeCrypto.textContent = currentCrypto;
                if (badgeNet) badgeNet.textContent = currentNetwork;
                if (warnCoin) warnCoin.textContent = currentCrypto;
                if (warnNet) warnNet.textContent = currentNetwork;
                if (formCrypto) formCrypto.value = currentCrypto;
                if (formNet) formNet.value = currentNetwork;
                if (formAddr) formAddr.value = info.address;
                if (formSym) formSym.textContent = currentCrypto;

                renderQr(info.address);
            }

            // Asset button clicks
            document.querySelectorAll('[data-crypto-btn]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const crypto = this.getAttribute('data-crypto-btn');
                    if (crypto === currentCrypto) return;
                    currentCrypto = crypto;

                    // Update asset buttons styling
                    document.querySelectorAll('[data-crypto-btn]').forEach(function (b) {
                        const isMatch = b.getAttribute('data-crypto-btn') === currentCrypto;
                        if (isMatch) {
                            b.className = 'crypto-asset-btn group flex flex-col items-start justify-between rounded-2xl border p-4 text-left transition-all border-desk-navy bg-desk-navy text-white shadow-md ring-2 ring-desk-navy/20';
                            const title = b.querySelector('.font-mono');
                            if (title) title.className = 'font-mono text-xs font-black tracking-tight text-emerald-300';
                            const desc = b.querySelector('p');
                            if (desc) desc.className = 'text-[11px] font-semibold text-slate-300';
                        } else {
                            b.className = 'crypto-asset-btn group flex flex-col items-start justify-between rounded-2xl border p-4 text-left transition-all border-slate-200/90 bg-slate-50/60 text-slate-800 hover:border-slate-300 hover:bg-white';
                            const title = b.querySelector('.font-mono');
                            if (title) title.className = 'font-mono text-xs font-black tracking-tight text-slate-900 group-hover:text-desk-teal';
                            const desc = b.querySelector('p');
                            if (desc) desc.className = 'text-[11px] font-semibold text-slate-500';
                        }
                    });

                    // Filter and show network buttons for this crypto
                    let firstNet = null;
                    document.querySelectorAll('[data-net-btn]').forEach(function (nb) {
                        const forCoin = nb.getAttribute('data-net-for');
                        if (forCoin === currentCrypto) {
                            nb.classList.remove('hidden');
                            if (!firstNet) {
                                firstNet = nb.getAttribute('data-net-btn');
                            }
                        } else {
                            nb.classList.add('hidden');
                        }
                    });

                    if (firstNet) {
                        currentNetwork = firstNet;
                    }

                    // Update network buttons styling
                    document.querySelectorAll('[data-net-btn]').forEach(function (nb) {
                        if (nb.getAttribute('data-net-for') === currentCrypto && nb.getAttribute('data-net-btn') === currentNetwork) {
                            nb.className = 'crypto-network-btn inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition-all bg-emerald-600 text-white shadow-xs ring-2 ring-emerald-500/30';
                            const dot = nb.querySelector('span');
                            if (dot) dot.className = 'size-2 rounded-full bg-white';
                        } else if (nb.getAttribute('data-net-for') === currentCrypto) {
                            nb.className = 'crypto-network-btn inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition-all bg-slate-100 text-slate-700 hover:bg-slate-200';
                            const dot = nb.querySelector('span');
                            if (dot) dot.className = 'size-2 rounded-full bg-slate-400';
                        }
                    });

                    updateUI();
                });
            });

            // Network button clicks
            document.querySelectorAll('[data-net-btn]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    currentNetwork = this.getAttribute('data-net-btn');
                    document.querySelectorAll('[data-net-btn]').forEach(function (nb) {
                        if (nb.getAttribute('data-net-for') === currentCrypto && nb.getAttribute('data-net-btn') === currentNetwork) {
                            nb.className = 'crypto-network-btn inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition-all bg-emerald-600 text-white shadow-xs ring-2 ring-emerald-500/30';
                            const dot = nb.querySelector('span');
                            if (dot) dot.className = 'size-2 rounded-full bg-white';
                        } else if (nb.getAttribute('data-net-for') === currentCrypto) {
                            nb.className = 'crypto-network-btn inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition-all bg-slate-100 text-slate-700 hover:bg-slate-200';
                            const dot = nb.querySelector('span');
                            if (dot) dot.className = 'size-2 rounded-full bg-slate-400';
                        }
                    });
                    updateUI();
                });
            });

            // Copy Address
            if (copyBtn) {
                copyBtn.addEventListener('click', function () {
                    const info = getActiveInfo();
                    if (!info.address) return;
                    navigator.clipboard.writeText(info.address).then(function () {
                        if (copyText) copyText.textContent = 'Copied to Clipboard!';
                        if (copyIcon) copyIcon.textContent = '✓';
                        copyBtn.classList.add('bg-emerald-700');
                        setTimeout(function () {
                            if (copyText) copyText.textContent = 'Copy Address';
                            if (copyIcon) copyIcon.textContent = '📋';
                            copyBtn.classList.remove('bg-emerald-700');
                        }, 2500);
                    });
                });
            }

            // Mode switchers
            const secCrypto = document.getElementById('section-crypto-topup');
            const secLegacy = document.getElementById('section-legacy-clearing');
            const btnCrypto = document.getElementById('btn-mode-crypto');
            const btnLegacy = document.getElementById('btn-mode-legacy');

            if (btnCrypto && btnLegacy && secCrypto && secLegacy) {
                btnCrypto.addEventListener('click', function () {
                    secCrypto.classList.remove('hidden');
                    secLegacy.classList.add('hidden');
                    btnCrypto.className = 'rounded-xl px-4 py-2 text-xs font-bold transition bg-desk-navy text-white shadow-xs';
                    btnLegacy.className = 'rounded-xl px-4 py-2 text-xs font-bold transition text-slate-600 hover:text-slate-900';
                });
                btnLegacy.addEventListener('click', function () {
                    secCrypto.classList.add('hidden');
                    secLegacy.classList.remove('hidden');
                    btnLegacy.className = 'rounded-xl px-4 py-2 text-xs font-bold transition bg-desk-navy text-white shadow-xs';
                    btnCrypto.className = 'rounded-xl px-4 py-2 text-xs font-bold transition text-slate-600 hover:text-slate-900';
                });
            }

            // Initial render
            updateUI();
            if (wizard) {
                showDepositStep(Number(wizard.getAttribute('data-initial-step') || '1'));
            }
        });
    </script>
</x-desk-page>
@endsection
