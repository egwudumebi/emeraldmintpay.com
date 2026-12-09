@extends('layouts.app')

@section('title', 'My Cards & Corporate Card Applications — Emerald Mint')

@section('content')
<x-desk-page title="My Cards" lede="Manage corporate cards and monthly spend limits.">
    @php
        $shouldOpenCardModal = $errors->hasAny(['card_tier', 'card_type', 'payment_method', 'transaction_pin', 'currency', 'crypto_network', 'assigned_address', 'amount_paid', 'txid', 'label', 'spend_limit', 'bucket']);
    @endphp

    @if (! $shouldOpenCardModal)
        @include('partials.desk.flash')
    @elseif (session('status'))
        <div class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm font-semibold text-emerald-900 shadow-xs" data-dismissible>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @php
        $openCardsCount = $cards->where('status', \App\CardStatus::Open)->count();
        $totalLimit = $cards->reduce(fn (float $carry, \App\Models\PreviewCard $card): float => $carry + (float) $card->spend_limit, 0.0);
        $cardSpendFormatted = $cardSpend && bccomp((string) $cardSpend->amount, '0', 8) === 1
            ? $cardSpend->formattedAmount()
            : '0.00';

        $defaultCrypto = 'USDT';
        $defaultNetwork = 'Tron (TRC-20)';
        $defaultAddress = $cryptoPool['USDT']['networks']['Tron (TRC-20)']['address'] ?? '';
        $defaultFee = $cryptoPool['USDT']['networks']['Tron (TRC-20)']['card_fee'] ?? '35.00';
        $defaultExplorerUrl = $cryptoPool['USDT']['networks']['Tron (TRC-20)']['explorer_address_url'] ?? '#';
        $operatingUsdFormatted = ($bucketBalances ?? collect())->get('operating')?->formattedAmount() ?? '0.00';
    @endphp

    @if ($blocked)
        <div class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-amber-200/90 bg-amber-50/80 px-4 py-3 text-sm text-slate-700 shadow-2xs" data-dismissible>
            <div class="flex items-center gap-3">
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    @include('partials.desk.icon', ['name' => 'lock'])
                </span>
                <p class="font-medium">{{ $blocked }}</p>
            </div>
            <a href="{{ route('desk') }}" class="shrink-0 rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:border-desk-teal hover:text-desk-teal">View readiness →</a>
        </div>
    @endif

    {{-- Top KPI Summary Strip --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Issued cards</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                    @include('partials.desk.icon', ['name' => 'card'])
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <p class="text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums">{{ $cards->count() }}</p>
                <span class="text-xs font-semibold text-emerald-600">{{ $openCardsCount }} active</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Total spend limit ${{ number_format($totalLimit, 2, '.', ',') }} USD</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Card spend bucket</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-emerald-50 text-desk-teal">
                    @include('partials.desk.icon', ['name' => 'transactions'])
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="text-sm font-bold text-slate-400">$</span>
                <p class="text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums">{{ $cardSpendFormatted }}</p>
                <span class="text-xs font-semibold text-slate-400">USD</span>
            </div>
            @if ($cardSpend && bccomp((string) $cardSpend->amount, '0', 8) === 1)
                <p class="mt-1 text-xs text-slate-500">{{ $cardSpend->formattedAmount() }} USD is in Card spend. It is still on this book.</p>
            @else
                <p class="mt-1 text-xs text-slate-500">Settled card purchases stay on your book</p>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Applications Queue</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    @include('partials.desk.icon', ['name' => 'shield'])
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <p class="text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums">{{ $applications->count() }}</p>
                <span class="text-xs font-semibold text-amber-600">{{ $applications->where('status', \App\CardApplicationStatus::Pending)->count() }} pending</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Corporate card applications paid via crypto</p>
        </div>
    </div>

    {{-- Main Layout Grid --}}
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1.05fr)] xl:items-start">
        {{-- Left Column: Active Cards & Card Applications History --}}
        <div class="space-y-6">
            {{-- Pending Card Applications Queue Banner --}}
            @if ($applications->isNotEmpty())
                <section class="rounded-3xl border border-emerald-200/90 bg-white p-5 shadow-xs sm:p-6" aria-labelledby="applications-queue-heading">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="flex size-8 items-center justify-center rounded-xl bg-emerald-50 text-desk-teal">
                                @include('partials.desk.icon', ['name' => 'card', 'class' => 'size-4'])
                            </span>
                            <div>
                                <h2 id="applications-queue-heading" class="text-base font-extrabold text-slate-900">Card Applications &amp; Issuance Status</h2>
                                <p class="text-xs text-slate-500">On-chain crypto issuance fee verification tracking</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-600">{{ $applications->count() }}</span>
                    </div>

                    <ul class="mt-4 space-y-3">
                        @foreach ($applications as $app)
                            <li class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 transition hover:bg-white hover:border-slate-300">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-extrabold text-slate-900 text-sm">{{ $app->label }}</span>
                                            <span class="rounded-md bg-desk-navy px-2 py-0.5 text-[10px] font-bold text-emerald-300">{{ $app->card_tier }}</span>
                                            <span class="text-xs text-slate-400">· ${{ number_format((float) $app->spend_limit, 2) }} limit</span>
                                        </div>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Linked to <span class="font-bold text-slate-700">{{ $app->accountLabel() }}</span> · Fee: <strong class="font-mono text-slate-800">{{ $app->formattedAmount() }}</strong>
                                        </p>
                                    </div>
                                    <div>
                                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $app->status === \App\CardApplicationStatus::Approved ? 'bg-emerald-100 text-emerald-800' : ($app->status === \App\CardApplicationStatus::Declined ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ $app->status->label() }}
                                        </span>
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/60 pt-2 text-[11px]">
                                    <span class="font-mono text-slate-500 truncate max-w-[14rem]">TXID: {{ substr($app->txid, 0, 18) }}...</span>
                                    @if ($app->explorerUrl())
                                        <a href="{{ $app->explorerUrl() }}" target="_blank" class="font-bold text-desk-teal hover:underline">
                                            View On-Chain Receipt ↗
                                        </a>
                                    @endif
                                </div>

                                @if ($app->status === \App\CardApplicationStatus::Pending)
                                    <p class="mt-2 text-[11px] text-amber-700 bg-amber-50 rounded-xl p-2.5">
                                        ⏳ Awaiting Treasury confirmation. Once verified, your card will be issued immediately.
                                    </p>
                                @elseif ($app->status === \App\CardApplicationStatus::Approved)
                                    <p class="mt-2 text-[11px] text-emerald-700 bg-emerald-50 rounded-xl p-2.5">
                                        ✓ Fee payment confirmed. Card issued and available below!
                                    </p>
                                @elseif ($app->status === \App\CardApplicationStatus::Declined && $app->admin_note)
                                    <p class="mt-2 text-[11px] text-rose-700 bg-rose-50 rounded-xl p-2.5">
                                        ✕ Declined: {{ $app->admin_note }}
                                    </p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Issued Cards Showcase --}}
            <section aria-labelledby="cards-heading" class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 id="cards-heading" class="text-base font-bold text-slate-900">Your cards</h2>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-slate-600 uppercase">Visa &amp; Mastercard</span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">Click any card to reveal or copy details</p>
                    </div>
                    <button
                        type="button"
                        data-open-card-modal
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-full bg-desk-teal px-4 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-600"
                    >
                        <span>+ Apply for Corporate Card</span>
                    </button>
                </div>

                @if ($cards->isEmpty())
                    <div class="mt-5 flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-6 py-12 text-center">
                        <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-desk-navy/10 text-desk-navy">
                            @include('partials.desk.icon', ['name' => 'card'])
                        </span>
                        <h3 class="mt-4 text-sm font-bold text-slate-900">No cards issued yet</h3>
                        <p class="mt-1 max-w-sm text-xs text-slate-500">
                            You have not applied for or issued any cards yet. Apply for a corporate Visa or Mastercard and pay the issuance fee via crypto transfer.
                        </p>
                        <button
                            type="button"
                            data-open-card-modal
                            class="mt-5 inline-flex h-10 items-center justify-center gap-2 rounded-full bg-desk-navy px-5 text-xs font-bold text-white shadow-xs transition hover:bg-desk-teal"
                        >
                            + Apply for Corporate Card
                        </button>
                    </div>
                @else
                    <ul class="mt-5 grid gap-6">
                        @foreach ($cards as $index => $card)
                            @php
                                $limitFloat = (float) $card->spend_limit;
                                $remFloat = (float) $card->remainingCeiling();
                                $usedPct = $limitFloat > 0 ? min(100, max(0, round((($limitFloat - $remFloat) / $limitFloat) * 100))) : 0;
                            @endphp
                            <li class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 sm:p-5">
                                <div class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)] lg:items-start">
                                    <div class="flex justify-center lg:justify-start">
                                        @include('partials.desk.bank-card', [
                                            'network' => $card->network ?: ($index % 2 === 0 ? 'visa' : 'mastercard'),
                                            'mask' => $card->mask(),
                                            'last4' => $card->last4,
                                            'label' => $card->label,
                                            'status' => $card->status->label(),
                                            'subtitle' => $card->accountLabel().' · Available limit',
                                            'amount' => '$'.$card->formattedRemaining().' USD',
                                        ])
                                    </div>

                                    <div class="min-w-0 space-y-4">
                                        <div class="flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white p-4">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span @class([
                                                        'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider',
                                                        'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $card->status === \App\CardStatus::Open,
                                                        'bg-amber-50 text-amber-800 ring-1 ring-amber-200' => $card->status !== \App\CardStatus::Open,
                                                    ])>{{ $card->status->label() }}</span>
                                                    @if ($card->card_tier)
                                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">{{ $card->card_tier }}</span>
                                                    @endif
                                                    <span class="font-mono text-xs font-semibold text-slate-400">{{ $card->mask() }}</span>
                                                </div>
                                                <p class="mt-1.5 text-lg font-bold text-slate-900">{{ $card->label }}</p>
                                                <p class="mt-0.5 text-xs text-slate-500">{{ $card->accountLabel() }} · limit ${{ $card->formattedLimit() }} · ${{ $card->formattedRemaining() }} available</p>
                                            </div>

                                            <div class="flex flex-wrap gap-2">
                                                @if ($card->status === \App\CardStatus::Open)
                                                    <form method="POST" action="{{ route('desk.cards.freeze', $card) }}">
                                                        @csrf
                                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full border border-slate-200 bg-slate-50 px-3.5 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:bg-white hover:text-desk-teal">Freeze card</button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('desk.cards.unfreeze', $card) }}">
                                                        @csrf
                                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full bg-desk-teal px-3.5 text-xs font-semibold text-white transition hover:bg-[#17b889]">Open card</button>
                                                    </form>
                                                @endif
                                            </div>

                                            <div class="w-full border-t border-slate-100 pt-3">
                                                <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500">
                                                    <span>Available limit: ${{ $card->formattedRemaining() }} USD</span>
                                                    <span>{{ $usedPct }}% used</span>
                                                </div>
                                                <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                                    <div class="h-full rounded-full bg-desk-teal transition-all" style="width: {{ max(100 - $usedPct, 4) }}%"></div>
                                                </div>
                                            </div>
                                        </div>

                                        @if ($card->purchases->isNotEmpty())
                                            <ul class="grid gap-2.5">
                                                @foreach ($card->purchases->sortByDesc('id')->take(8) as $purchase)
                                                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3">
                                                        <div>
                                                            <p class="text-[10px] font-bold tracking-[0.14em] text-slate-400 uppercase">{{ $purchase->status->label() }}</p>
                                                            <p class="mt-0.5 text-sm font-medium text-slate-900">{{ $purchase->summary() }}</p>
                                                        </div>
                                                        @if ($purchase->status === \App\PurchaseStatus::Posted)
                                                            <form method="POST" action="{{ route('desk.purchases.cancel', $purchase) }}">
                                                                @csrf
                                                                <button type="submit" class="inline-flex h-8 items-center justify-center rounded-full border border-slate-200 px-3 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Return to the account</button>
                                                            </form>
                                                        @elseif ($purchase->status === \App\PurchaseStatus::Pending)
                                                            <form method="POST" action="{{ route('desk.purchases.decline', $purchase) }}">
                                                                @csrf
                                                                <button type="submit" class="inline-flex h-8 items-center justify-center rounded-full border border-slate-200 px-3 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Decline</button>
                                                            </form>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Right Column: Card Application Trigger & Waiting Approvals --}}
        <div class="space-y-6">
            <section class="rounded-3xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50/60 via-white to-slate-50/50 p-5 shadow-xs sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300 font-bold">
                        ₮
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Corporate Card Issuance</h2>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Request a Visa Infinite, World Elite Mastercard, or Commercial Virtual card. Pay the issuance fee via crypto transfer to Emerald Mint Treasury.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    data-open-card-modal
                    class="mt-4 inline-flex h-11 w-full items-center justify-center gap-2 rounded-full bg-desk-teal px-5 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600 active:scale-[0.99]"
                >
                    + Apply for Corporate Card
                </button>
            </section>

            {{-- POPUP MODAL: Corporate Card Application & Quick Direct Issue --}}
            <div
                id="card-apply-modal"
                class="{{ $shouldOpenCardModal ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center p-4 sm:p-6"
                role="dialog"
                aria-modal="true"
                aria-labelledby="card-apply-modal-title"
            >
                <div id="card-apply-backdrop" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity"></div>

                <div class="relative z-10 max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl border border-slate-200 bg-white p-5 shadow-2xl sm:p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-1 rounded-xl bg-slate-100 p-1">
                            <button
                                type="button"
                                id="tab-btn-apply"
                                class="rounded-lg px-3 py-1.5 text-xs font-bold transition bg-desk-navy text-white shadow-2xs"
                            >
                                Apply &amp; Pay Crypto
                            </button>
                            <button
                                type="button"
                                id="tab-btn-sandbox"
                                class="rounded-lg px-3 py-1.5 text-xs font-bold transition text-slate-600 hover:text-slate-900"
                            >
                                Quick Direct Issue
                            </button>
                        </div>

                        <button
                            type="button"
                            id="card-apply-close"
                            class="inline-flex size-9 items-center justify-center rounded-full border border-slate-200 bg-slate-50 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
                            aria-label="Close modal"
                        >
                            @include('partials.desk.icon', ['name' => 'close'])
                        </button>
                    </div>

                    @if ($errors->any())
                        <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                            <p class="font-bold">Could not submit application:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div id="card-apply-station" data-card-wizard data-initial-step="{{ $errors->hasAny(['txid', 'transaction_pin']) ? 3 : 1 }}">
                <div id="card-apply-modal-title" class="border-b border-slate-100 pb-4">
                    <div class="flex items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex size-9 items-center justify-center rounded-xl bg-desk-navy font-bold text-emerald-300">
                                ₮
                            </span>
                            <div>
                                <h2 class="text-base font-extrabold text-slate-900">Apply for Corporate Card</h2>
                                <p class="text-xs text-slate-500">Complete each step in order to request your card</p>
                            </div>
                        </div>
                        <span class="font-mono text-[11px] font-bold text-slate-400" data-card-step-label>Step 1 of 3</span>
                    </div>

                    {{-- 3-Step Progress Bar --}}
                    <div class="mt-4 grid grid-cols-3 gap-2">
                        <div data-card-pill="1" class="flex items-center gap-2 rounded-xl border border-desk-teal/40 bg-emerald-50/50 px-2.5 py-2 text-[11px] font-bold text-desk-navy">
                            <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-desk-teal text-[10px] font-black text-white">1</span>
                            <span class="truncate">Card &amp; Label</span>
                        </div>
                        <div data-card-pill="2" class="flex items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50 px-2.5 py-2 text-[11px] font-semibold text-slate-500">
                            <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-[10px] font-black text-slate-600">2</span>
                            <span class="truncate">Payment</span>
                        </div>
                        <div data-card-pill="3" class="flex items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50 px-2.5 py-2 text-[11px] font-semibold text-slate-500">
                            <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-[10px] font-black text-slate-600">3</span>
                            <span class="truncate">Confirm</span>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('desk.cards.apply') }}" class="mt-5" id="form-card-apply">
                    @csrf
                    <input type="hidden" name="card_tier" id="app-card-tier" value="Visa Infinite Business">
                    <input type="hidden" name="card_type" id="app-card-type" value="physical_metal">
                    <input type="hidden" name="payment_method" id="app-payment-method" value="{{ old('payment_method', 'crypto') }}">
                    <input type="hidden" name="currency" id="app-crypto-currency" value="{{ $defaultCrypto }}">
                    <input type="hidden" name="crypto_network" id="app-crypto-network" value="{{ $defaultNetwork }}">
                    <input type="hidden" name="assigned_address" id="app-crypto-address" value="{{ $defaultAddress }}">
                    <input type="hidden" name="amount_paid" id="app-amount-paid" value="{{ $defaultFee }}">

                    {{-- STEP 1: Card Tier & Label --}}
                    <div data-card-step="1" class="space-y-5">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-400">Select Card Tier</label>
                            <div class="mt-2 grid gap-2.5 sm:grid-cols-3" id="card-tier-options">
                                @foreach ($cardTiers ?? \App\CardTier::cases() as $i => $tier)
                                    <button
                                        type="button"
                                        data-tier="{{ $tier->value }}"
                                        data-tier-fee="{{ number_format($tier->feeUsd(), 2, '.', '') }}"
                                        data-tier-type="{{ $tier->cardType() }}"
                                        data-tier-max="{{ (int) $tier->maxLimit() }}"
                                        class="card-tier-btn flex flex-col justify-between rounded-2xl border-2 p-3 text-left transition {{ $i === 0 ? 'border-desk-navy bg-desk-navy text-white shadow-xs' : 'border-slate-200 bg-slate-50/60 text-slate-800 hover:bg-white' }}"
                                    >
                                        <div>
                                            <span class="rounded px-1.5 py-0.5 font-mono text-[9px] font-bold uppercase {{ $i === 0 ? 'bg-emerald-400/20 text-emerald-300' : 'bg-slate-200 text-slate-700' }}">{{ $tier->badge() }}</span>
                                            <h4 class="mt-1 text-xs font-bold">{{ $tier->shortLabel() }}</h4>
                                            <p class="text-[10px] {{ $i === 0 ? 'text-slate-300' : 'text-slate-500' }}">{{ $tier->specs() }}</p>
                                        </div>
                                        <p class="mt-2 font-mono text-xs font-extrabold {{ $i === 0 ? 'text-emerald-300' : 'text-slate-700' }}">${{ number_format($tier->feeUsd(), 0) }} Fee</p>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Cardholder / Card Label
                                <input
                                    name="label"
                                    id="app-card-label"
                                    value="{{ old('label') }}"
                                    placeholder="e.g. Executive Card, Travel &amp; SaaS"
                                    class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-bold text-slate-900 outline-none focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15"
                                    required
                                >
                            </label>
                            <p data-card-error="1" class="mt-2 hidden text-xs font-semibold text-red-600"></p>
                        </div>

                        <div class="flex justify-end border-t border-slate-100 pt-4">
                            <button
                                type="button"
                                data-card-next="2"
                                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600 sm:w-auto"
                            >
                                <span>Continue to Payment</span>
                                @include('partials.desk.icon', ['name' => 'arrow-right', 'class' => 'size-4'])
                            </button>
                        </div>
                    </div>

                    {{-- STEP 2: Payment Method & Treasury Address / Balance --}}
                    <div data-card-step="2" class="hidden space-y-5">
                        <div class="rounded-2xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50/40 via-white to-slate-50/60 p-4 ring-1 ring-emerald-300/30">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Payment Method</label>
                                <div class="inline-flex rounded-xl bg-slate-100 p-1">
                                    <button
                                        type="button"
                                        data-pay-method="crypto"
                                        class="app-pay-method-btn rounded-lg bg-desk-navy px-3 py-1 text-xs font-bold text-white shadow-2xs transition"
                                    >
                                        Crypto Transfer
                                    </button>
                                    <button
                                        type="button"
                                        data-pay-method="balance"
                                        class="app-pay-method-btn rounded-lg px-3 py-1 text-xs font-bold text-slate-600 transition hover:text-slate-900"
                                    >
                                        Account Balance
                                    </button>
                                </div>
                            </div>

                            <div id="app-pay-balance-panel" class="mt-4 hidden space-y-3 rounded-xl border border-slate-200 bg-white p-4">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-500">Operating USD Balance</span>
                                    <span class="font-mono font-extrabold text-slate-900">${{ $operatingUsdFormatted }} USD</span>
                                </div>
                                <div class="flex items-center justify-between border-t border-slate-100 pt-2.5 text-xs">
                                    <span class="font-semibold text-slate-500">Card Issuance Fee</span>
                                    <span class="font-mono font-extrabold text-emerald-700" id="app-balance-fee">$65.00 USD</span>
                                </div>
                                <p class="rounded-lg bg-emerald-50 p-2.5 text-[11px] font-medium text-emerald-800">
                                    Instant issuance: the fee is deducted from your Operating balance and your card activates immediately.
                                </p>
                            </div>

                            <div id="app-pay-crypto-panel" class="mt-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold text-slate-500">Select Asset</span>
                                    <span class="rounded-full bg-desk-navy px-2.5 py-0.5 font-mono text-[11px] font-bold text-emerald-300" id="app-fee-badge">
                                        {{ $defaultFee }} USDT
                                    </span>
                                </div>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($cryptoPool as $coin => $data)
                                        <button
                                            type="button"
                                            data-app-crypto="{{ $coin }}"
                                            class="app-crypto-btn rounded-xl px-3 py-1.5 text-xs font-bold transition {{ $coin === $defaultCrypto ? 'bg-desk-navy text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                                        >
                                            {{ $coin }}
                                        </button>
                                    @endforeach
                                </div>

                                <div class="mt-4 flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                                    <div class="relative shrink-0 rounded-xl border border-slate-200 bg-white p-2 shadow-2xs">
                                        <div id="app-qrcode-box" class="flex size-[130px] items-center justify-center rounded bg-white">
                                            <span class="animate-pulse text-[10px] font-medium text-slate-400">Generating QR...</span>
                                        </div>
                                    </div>

                                    <div class="min-w-0 flex-1 space-y-2 text-center sm:text-left">
                                        <p class="text-[11px] font-bold text-slate-500">Send fee to Treasury Custodial Address:</p>
                                        <div id="app-address-display" class="break-all rounded-xl border border-slate-200 bg-white p-2.5 font-mono text-[11px] font-extrabold text-slate-900 shadow-2xs select-all">
                                            {{ $defaultAddress }}
                                        </div>

                                        <div class="flex flex-wrap items-center justify-center gap-2 pt-1 sm:justify-start">
                                            <button
                                                type="button"
                                                id="app-copy-btn"
                                                class="inline-flex h-8 items-center justify-center gap-1.5 rounded-lg bg-desk-teal px-3 text-[11px] font-bold text-white shadow-2xs transition hover:bg-emerald-600"
                                            >
                                                <span id="app-copy-text">📋 Copy Address</span>
                                            </button>

                                            <a
                                                href="{{ $defaultExplorerUrl }}"
                                                target="_blank"
                                                id="app-explorer-link"
                                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 text-[11px] font-bold text-slate-700 shadow-2xs transition hover:bg-slate-50 hover:text-desk-teal"
                                            >
                                                Explorer ↗
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                            <button
                                type="button"
                                data-card-prev="1"
                                class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                            >
                                ← Back
                            </button>
                            <button
                                type="button"
                                data-card-next="3"
                                class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600"
                            >
                                <span id="card-step2-next-label">I've Sent the Fee →</span>
                            </button>
                        </div>
                    </div>

                    {{-- STEP 3: Confirm Payment & Submit --}}
                    <div data-card-step="3" class="hidden space-y-5">
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Card Tier</span>
                                <strong class="text-slate-900" id="card-summary-tier">Visa Infinite Business</strong>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Card Label</span>
                                <strong class="text-slate-900" id="card-summary-label">—</strong>
                            </div>
                            <div class="flex items-center justify-between border-t border-slate-200/60 pt-2">
                                <span class="text-slate-500">Issuance Fee</span>
                                <strong class="font-mono text-desk-teal" id="card-summary-fee">{{ $defaultFee }} {{ $defaultCrypto }}</strong>
                            </div>
                        </div>

                        <div id="app-step3-crypto-box">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Payment Blockchain Transaction Hash (TXID)
                                <input
                                    name="txid"
                                    id="app-txid-input"
                                    value="{{ old('txid') }}"
                                    placeholder="Paste TXID from your wallet receipt (e.g. 0x819fb...)"
                                    class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 font-mono text-xs text-slate-900 outline-none focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15"
                                    required
                                >
                            </label>
                            @error('txid')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div id="app-step3-balance-box" class="hidden">
                            @if (auth()->user()?->hasTransferPin())
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                    Transaction PIN (4 digits)
                                    <input
                                        type="password"
                                        name="transaction_pin"
                                        id="app-balance-pin"
                                        inputmode="numeric"
                                        maxlength="4"
                                        pattern="[0-9]{4}"
                                        placeholder="••••"
                                        autocomplete="off"
                                        class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 font-mono text-sm font-bold tracking-[0.4em] text-slate-900 outline-none focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15"
                                    >
                                </label>
                            @else
                                <p class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-medium text-emerald-800">
                                    Your Operating USD balance will be debited immediately upon submission.
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                            <button
                                type="button"
                                data-card-prev="2"
                                class="inline-flex h-12 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                            >
                                ← Back
                            </button>
                            <button
                                type="submit"
                                class="inline-flex h-12 flex-1 items-center justify-center rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600 active:scale-[0.99]"
                            >
                                Submit Card Application &amp; Confirm Payment
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- 2. DIRECT PREVIEW ISSUE FORM (Preserved for Instant Sandbox & Test Compatibility) --}}
            <form method="POST" action="{{ route('desk.cards.store') }}" id="card-sandbox-station" class="hidden rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" data-issue-card-form>
                @csrf
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex size-9 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                            @include('partials.desk.icon', ['name' => 'add'])
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Issue a corporate card</h2>
                            <p class="text-xs text-slate-500">Instant virtual commercial card</p>
                        </div>
                    </div>
                </div>

                <div class="mt-5 space-y-4">
                    <label class="block text-xs font-semibold text-slate-600">
                        Card name
                        <input
                            name="label"
                            value="{{ old('label') }}"
                            placeholder="e.g., Cloud Infrastructure, Travel Desk"
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-medium text-slate-900 outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('label') ? 'border-red-400' : 'border-slate-200' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-600">
                        Dollar account
                        <select
                            name="bucket"
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('bucket') ? 'border-red-400' : 'border-slate-200' }}"
                        >
                            @foreach ($accounts as $account)
                                @php
                                    $bal = ($bucketBalances ?? collect())->get($account->value)?->formattedAmount();
                                @endphp
                                <option value="{{ $account->value }}" @selected(old('bucket', 'operating') === $account->value)>
                                    {{ $account->label() }}{{ $bal ? ' — $'.$bal : '' }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="card-ceiling-input" class="text-xs font-semibold text-slate-600">Ceiling</label>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach (['1000.00' => '$1k', '2500.00' => '$2.5k', '5000.00' => '$5k', '10000.00' => '$10k'] as $presetVal => $presetLabel)
                                    <button
                                        type="button"
                                        data-ceiling-preset="{{ $presetVal }}"
                                        class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 transition hover:border-desk-teal hover:bg-emerald-50 hover:text-desk-teal"
                                    >{{ $presetLabel }}</button>
                                @endforeach
                            </div>
                        </div>
                        <span class="mt-1.5 flex h-11 items-center rounded-xl border bg-slate-50/70 px-3.5 focus-within:border-desk-teal focus-within:bg-white focus-within:ring-4 focus-within:ring-desk-teal/15 {{ $errors->has('spend_limit') ? 'border-red-400' : 'border-slate-200' }}">
                            <span class="text-sm font-bold text-slate-400">$</span>
                            <input
                                id="card-ceiling-input"
                                name="spend_limit"
                                data-ceiling-input
                                value="{{ old('spend_limit') }}"
                                inputmode="decimal"
                                placeholder="0.00"
                                class="ml-1.5 w-full bg-transparent text-sm font-bold text-slate-900 tabular-nums outline-none placeholder:font-normal placeholder:text-slate-400"
                            >
                            <span class="text-xs font-bold text-slate-400">USD</span>
                        </span>
                    </div>
                </div>

                <p class="mt-4 rounded-2xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                    The ceiling is the most this card can post. Purchases of 5,000.00 USD or more wait for a second person on this entity. The merchant is checked against our sanctions screening list.
                </p>

                <button type="submit" class="mt-4 inline-flex h-11 w-full items-center justify-center rounded-full bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-[#17b889]">
                    Issue corporate card
                </button>
            </form>
                </div>
            </div>

            {{-- Dual Control Sign-Off Queue --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" aria-labelledby="incoming-purchases-heading">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 id="incoming-purchases-heading" class="text-base font-bold text-slate-900">Waiting for you</h2>
                        <p class="text-xs text-slate-500">Dual-control card purchase sign-off</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-600">{{ $incoming->count() }}</span>
                </div>

                @if ($incoming->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center">
                        <p class="text-sm text-slate-500">No card purchases are waiting for your approval.</p>
                    </div>
                @else
                    <ul class="mt-4 grid gap-3">
                        @foreach ($incoming as $purchase)
                            <li class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
                                <p class="text-sm font-medium text-slate-900">{{ $purchase->holder?->name }} asked to post {{ $purchase->summary() }}</p>
                                <div class="mt-3 flex flex-wrap gap-2.5">
                                    <form method="POST" action="{{ route('desk.purchases.approve', $purchase) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full bg-desk-teal px-4 text-xs font-bold text-white transition hover:bg-[#17b889]">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('desk.purchases.decline', $purchase) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Decline</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>

    {{-- QRCode.js client script --}}
    <script src="{{ asset('js/qrcode.min.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Card application modal open / close
            const cardModal = document.getElementById('card-apply-modal');
            const cardBackdrop = document.getElementById('card-apply-backdrop');
            const cardClose = document.getElementById('card-apply-close');

            function openCardModal() {
                if (!cardModal) return;
                cardModal.classList.remove('hidden');
                cardModal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                if (typeof updateAppUI === 'function') {
                    updateAppUI();
                }
            }

            function closeCardModal() {
                if (!cardModal) return;
                cardModal.classList.add('hidden');
                cardModal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }

            document.querySelectorAll('[data-open-card-modal]').forEach(function (trigger) {
                trigger.addEventListener('click', openCardModal);
            });

            if (cardClose) {
                cardClose.addEventListener('click', closeCardModal);
            }

            if (cardBackdrop) {
                cardBackdrop.addEventListener('click', closeCardModal);
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && cardModal && !cardModal.classList.contains('hidden')) {
                    closeCardModal();
                }
            });

            // Mode toggle between Application with Crypto Fee and Sandbox direct issue
            const btnApply = document.getElementById('tab-btn-apply');
            const btnSandbox = document.getElementById('tab-btn-sandbox');
            const stationApply = document.getElementById('card-apply-station');
            const stationSandbox = document.getElementById('card-sandbox-station');

            if (btnApply && btnSandbox && stationApply && stationSandbox) {
                btnApply.addEventListener('click', function () {
                    stationApply.classList.remove('hidden');
                    stationSandbox.classList.add('hidden');
                    btnApply.className = 'rounded-lg px-3 py-1.5 text-xs font-bold transition bg-desk-navy text-white shadow-2xs';
                    btnSandbox.className = 'rounded-lg px-3 py-1.5 text-xs font-bold transition text-slate-600 hover:text-slate-900';
                });
                btnSandbox.addEventListener('click', function () {
                    stationSandbox.classList.remove('hidden');
                    stationApply.classList.add('hidden');
                    btnSandbox.className = 'rounded-lg px-3 py-1.5 text-xs font-bold transition bg-desk-navy text-white shadow-2xs';
                    btnApply.className = 'rounded-lg px-3 py-1.5 text-xs font-bold transition text-slate-600 hover:text-slate-900';
                });
            }

            // Crypto pool data
            const cryptoPoolData = @json($cryptoPool ?? []);
            let selectedTier = 'Visa Infinite Business';
            let selectedTierFee = 65.00;
            let selectedTierMax = 250000;
            let selectedCrypto = '{{ $defaultCrypto }}';
            let selectedNetwork = '{{ $defaultNetwork }}';

            const appQrBox = document.getElementById('app-qrcode-box');
            const appAddrDisplay = document.getElementById('app-address-display');
            const appFeeBadge = document.getElementById('app-fee-badge');
            const appExplorerLink = document.getElementById('app-explorer-link');
            const appCopyBtn = document.getElementById('app-copy-btn');
            const appCopyText = document.getElementById('app-copy-text');
            const appSpendLimitInput = document.getElementById('app-spend-limit-input');
            const appSpendLimitHint = document.getElementById('app-spend-limit-hint');

            const hiddenTier = document.getElementById('app-card-tier');
            const hiddenType = document.getElementById('app-card-type');
            const hiddenCurrency = document.getElementById('app-crypto-currency');
            const hiddenNetwork = document.getElementById('app-crypto-network');
            const hiddenAddress = document.getElementById('app-crypto-address');
            const hiddenAmountPaid = document.getElementById('app-amount-paid');
            const hiddenPaymentMethod = document.getElementById('app-payment-method');
            const payCryptoPanel = document.getElementById('app-pay-crypto-panel');
            const payBalancePanel = document.getElementById('app-pay-balance-panel');
            const appBalanceFee = document.getElementById('app-balance-fee');
            const appTxidInput = document.getElementById('app-txid-input');
            let selectedPaymentMethod = (hiddenPaymentMethod && hiddenPaymentMethod.value) ? hiddenPaymentMethod.value : 'crypto';

            function applyPaymentMethodUI() {
                if (hiddenPaymentMethod) hiddenPaymentMethod.value = selectedPaymentMethod;
                document.querySelectorAll('.app-pay-method-btn').forEach(function (b) {
                    if (b.getAttribute('data-pay-method') === selectedPaymentMethod) {
                        b.className = 'app-pay-method-btn rounded-lg px-3 py-1 text-xs font-bold transition bg-desk-navy text-white shadow-2xs';
                    } else {
                        b.className = 'app-pay-method-btn rounded-lg px-3 py-1 text-xs font-bold transition text-slate-600 hover:text-slate-900';
                    }
                });
                if (selectedPaymentMethod === 'balance') {
                    if (payCryptoPanel) payCryptoPanel.classList.add('hidden');
                    if (payBalancePanel) payBalancePanel.classList.remove('hidden');
                    if (appTxidInput) appTxidInput.required = false;
                } else {
                    if (payCryptoPanel) payCryptoPanel.classList.remove('hidden');
                    if (payBalancePanel) payBalancePanel.classList.add('hidden');
                    if (appTxidInput) appTxidInput.required = true;
                }
            }

            document.querySelectorAll('.app-pay-method-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    selectedPaymentMethod = this.getAttribute('data-pay-method') || 'crypto';
                    applyPaymentMethodUI();
                });
            });

            function getRates(usd) {
                return {
                    'USDT': usd.toFixed(2),
                    'USDC': usd.toFixed(2),
                    'BTC': (usd / 95000).toFixed(6),
                    'ETH': (usd / 3200).toFixed(5)
                };
            }

            function getActiveCryptoInfo() {
                if (cryptoPoolData[selectedCrypto] && cryptoPoolData[selectedCrypto].networks) {
                    const nets = cryptoPoolData[selectedCrypto].networks;
                    if (nets[selectedNetwork]) {
                        return nets[selectedNetwork];
                    }
                    const firstKey = Object.keys(nets)[0];
                    if (firstKey) {
                        selectedNetwork = firstKey;
                        return nets[firstKey];
                    }
                }
                return { address: '', explorer_address_url: '#' };
            }

            function renderAppQr(address) {
                if (!appQrBox) return;
                appQrBox.innerHTML = '';
                if (!address) {
                    appQrBox.innerHTML = '<span class="text-[10px] text-slate-400">No address</span>';
                    return;
                }
                if (typeof window.QRCode === 'function') {
                    try {
                        new window.QRCode(appQrBox, {
                            text: address,
                            width: 130,
                            height: 130,
                            colorDark: '#042429',
                            colorLight: '#ffffff',
                            correctLevel: window.QRCode.CorrectLevel.M
                        });
                    } catch (e) {
                        appQrBox.innerHTML = '<span class="text-[9px] font-mono break-all p-1 text-slate-400">' + address + '</span>';
                    }
                } else {
                    appQrBox.innerHTML = '<span class="text-[9px] font-mono break-all p-1 text-slate-400">' + address + '</span>';
                }
            }

            function updateAppUI() {
                const info = getActiveCryptoInfo();
                const rates = getRates(selectedTierFee);
                const feeInCrypto = rates[selectedCrypto] || selectedTierFee.toFixed(2);

                if (appAddrDisplay) appAddrDisplay.textContent = info.address;
                if (appFeeBadge) appFeeBadge.textContent = feeInCrypto + ' ' + selectedCrypto;
                if (appBalanceFee) appBalanceFee.textContent = '$' + selectedTierFee.toFixed(2) + ' USD';
                if (appExplorerLink) appExplorerLink.href = info.explorer_address_url || '#';
                applyPaymentMethodUI();

                if (hiddenTier) hiddenTier.value = selectedTier;
                if (hiddenCurrency) hiddenCurrency.value = selectedCrypto;
                if (hiddenNetwork) hiddenNetwork.value = selectedNetwork;
                if (hiddenAddress) hiddenAddress.value = info.address;
                if (hiddenAmountPaid) hiddenAmountPaid.value = feeInCrypto;

                renderAppQr(info.address);
            }

            // Tier selection
            document.querySelectorAll('.card-tier-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    selectedTier = this.getAttribute('data-tier');
                    selectedTierFee = parseFloat(this.getAttribute('data-tier-fee') || '35.00');
                    selectedTierMax = parseInt(this.getAttribute('data-tier-max') || '50000', 10);
                    const tierType = this.getAttribute('data-tier-type') || 'virtual';
                    if (hiddenType) hiddenType.value = tierType;
                    if (appSpendLimitInput) {
                        appSpendLimitInput.max = String(selectedTierMax);
                        if (parseFloat(appSpendLimitInput.value || '0') > selectedTierMax) {
                            appSpendLimitInput.value = String(selectedTierMax);
                        }
                    }
                    if (appSpendLimitHint) {
                        appSpendLimitHint.textContent = 'Max $' + selectedTierMax.toLocaleString() + ' for ' + selectedTier;
                    }

                    document.querySelectorAll('.card-tier-btn').forEach(function (b) {
                        if (b.getAttribute('data-tier') === selectedTier) {
                            b.className = 'card-tier-btn flex flex-col justify-between rounded-2xl border-2 p-3 text-left transition border-desk-navy bg-desk-navy text-white shadow-xs';
                            const feeP = b.querySelector('.font-mono.text-xs');
                            if (feeP) feeP.className = 'mt-2 font-mono text-xs font-extrabold text-emerald-300';
                        } else {
                            b.className = 'card-tier-btn flex flex-col justify-between rounded-2xl border-2 p-3 text-left transition border-slate-200 bg-slate-50/60 text-slate-800 hover:bg-white';
                            const feeP = b.querySelector('.font-mono.text-xs');
                            if (feeP) feeP.className = 'mt-2 font-mono text-xs font-extrabold text-slate-700';
                        }
                    });

                    updateAppUI();
                });
            });

            // Crypto currency selection
            document.querySelectorAll('.app-crypto-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    selectedCrypto = this.getAttribute('data-app-crypto');

                    document.querySelectorAll('.app-crypto-btn').forEach(function (b) {
                        if (b.getAttribute('data-app-crypto') === selectedCrypto) {
                            b.className = 'app-crypto-btn rounded-xl px-3 py-1.5 text-xs font-bold transition bg-desk-navy text-white shadow-2xs';
                        } else {
                            b.className = 'app-crypto-btn rounded-xl px-3 py-1.5 text-xs font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200';
                        }
                    });

                    updateAppUI();
                });
            });

            // Copy Address
            if (appCopyBtn) {
                appCopyBtn.addEventListener('click', function () {
                    const info = getActiveCryptoInfo();
                    if (!info.address) return;
                    navigator.clipboard.writeText(info.address).then(function () {
                        if (appCopyText) appCopyText.textContent = '✓ Copied!';
                        setTimeout(function () {
                            if (appCopyText) appCopyText.textContent = '📋 Copy Address';
                        }, 2000);
                    });
                });
            }

            // Ceiling quick presets for sandbox form
            document.querySelectorAll('[data-ceiling-preset]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const input = document.querySelector('[data-ceiling-input]');
                    if (input) {
                        input.value = this.getAttribute('data-ceiling-preset');
                    }
                });
            });

            // Card Application Stepper Wizard
            const cardWizard = document.querySelector('[data-card-wizard]');
            const step3CryptoBox = document.getElementById('app-step3-crypto-box');
            const step3BalanceBox = document.getElementById('app-step3-balance-box');
            const step2NextLabel = document.getElementById('card-step2-next-label');
            const summaryTier = document.getElementById('card-summary-tier');
            const summaryLabel = document.getElementById('card-summary-label');
            const summaryFee = document.getElementById('card-summary-fee');
            const cardLabelInput = document.getElementById('app-card-label');

            function showCardStep(stepNum) {
                if (!cardWizard) return;
                cardWizard.querySelectorAll('[data-card-step]').forEach(function (el) {
                    if (Number(el.getAttribute('data-card-step')) === stepNum) {
                        el.classList.remove('hidden');
                    } else {
                        el.classList.add('hidden');
                    }
                });
                const stepLabel = cardWizard.querySelector('[data-card-step-label]');
                if (stepLabel) stepLabel.textContent = 'Step ' + stepNum + ' of 3';

                const labels = { 1: 'Card & Label', 2: 'Payment', 3: 'Confirm' };
                [1, 2, 3].forEach(function (n) {
                    const pill = cardWizard.querySelector('[data-card-pill="' + n + '"]');
                    if (!pill) return;
                    if (n < stepNum) {
                        pill.className = 'flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-2.5 py-2 text-[11px] font-bold text-emerald-800';
                        pill.innerHTML = '<span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-[10px] font-black text-white">✓</span><span class="truncate">' + labels[n] + '</span>';
                    } else if (n === stepNum) {
                        pill.className = 'flex items-center gap-2 rounded-xl border border-desk-teal/40 bg-emerald-50/50 px-2.5 py-2 text-[11px] font-bold text-desk-navy';
                        pill.innerHTML = '<span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-desk-teal text-[10px] font-black text-white">' + n + '</span><span class="truncate">' + labels[n] + '</span>';
                    } else {
                        pill.className = 'flex items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50 px-2.5 py-2 text-[11px] font-semibold text-slate-500';
                        pill.innerHTML = '<span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-[10px] font-black text-slate-600">' + n + '</span><span class="truncate">' + labels[n] + '</span>';
                    }
                });

                if (stepNum === 2) {
                    renderAppQr(getActiveCryptoInfo().address);
                }

                if (stepNum === 3) {
                    if (summaryTier) summaryTier.textContent = selectedTier;
                    if (summaryLabel && cardLabelInput) summaryLabel.textContent = cardLabelInput.value.trim() || '—';
                    const rates = getRates(selectedTierFee);
                    const feeInCrypto = rates[selectedCrypto] || selectedTierFee.toFixed(2);
                    if (summaryFee) {
                        summaryFee.textContent = selectedPaymentMethod === 'balance'
                            ? '$' + selectedTierFee.toFixed(2) + ' USD (Operating Balance)'
                            : feeInCrypto + ' ' + selectedCrypto + ' (' + selectedNetwork + ')';
                    }
                    if (selectedPaymentMethod === 'balance') {
                        if (step3CryptoBox) step3CryptoBox.classList.add('hidden');
                        if (step3BalanceBox) step3BalanceBox.classList.remove('hidden');
                    } else {
                        if (step3CryptoBox) step3CryptoBox.classList.remove('hidden');
                        if (step3BalanceBox) step3BalanceBox.classList.add('hidden');
                    }
                }
            }

            if (cardWizard) {
                cardWizard.querySelectorAll('[data-card-next]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const target = Number(this.getAttribute('data-card-next'));
                        const err1 = cardWizard.querySelector('[data-card-error="1"]');
                        if (target === 2 && cardLabelInput && !cardLabelInput.value.trim()) {
                            if (err1) {
                                err1.textContent = 'Please enter a cardholder or card label.';
                                err1.classList.remove('hidden');
                            }
                            return;
                        }
                        if (err1) err1.classList.add('hidden');
                        showCardStep(target);
                    });
                });
                cardWizard.querySelectorAll('[data-card-prev]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        showCardStep(Number(this.getAttribute('data-card-prev')));
                    });
                });
            }

            // Initial render
            updateAppUI();
            if (cardWizard) {
                showCardStep(Number(cardWizard.getAttribute('data-initial-step') || '1'));
            }
        });
    </script>
</x-desk-page>
@endsection
