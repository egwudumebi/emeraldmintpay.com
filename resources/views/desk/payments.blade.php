@extends('layouts.app')

@section('title', 'Transfer — Emerald Mint')

@section('content')
<x-desk-page title="Transfer" lede="Send or receive USD via ACH, Wire, or Internal transfer.">
    @include('partials.desk.flash')

    @php
        $requestedTab = request('tab');
        $tab = match (true) {
            old('rail') === 'ach' => 'local',
            old('rail') === 'wire' => 'international',
            in_array($requestedTab, ['internal', 'local', 'international'], true) => $requestedTab,
            default => 'international',
        };
        $partnerHoldFormatted = $partnerHold && bccomp((string) $partnerHold->amount, '0', 8) === 1
            ? $partnerHold->formattedAmount()
            : '0.00';
        $preparedCount = $instructions->where('status', \App\PaymentStatus::Prepared)->count();
    @endphp

    @if ($blocked)
        <div class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-amber-200/90 bg-amber-50/80 px-4 py-3 text-sm text-slate-700 shadow-2xs" data-dismissible>
            <div class="flex items-center gap-3">
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    @include('partials.desk.icon', ['name' => 'lock'])
                </span>
                <p class="font-medium">{{ $blocked }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('desk') }}" class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:border-desk-teal hover:text-desk-teal">View readiness →</a>
                <button type="button" data-dismiss class="inline-flex size-7 items-center justify-center rounded-full text-slate-400 transition hover:bg-amber-100/80 hover:text-slate-700" aria-label="Dismiss notification">
                    @include('partials.desk.icon', ['name' => 'close'])
                </button>
            </div>
        </div>
    @endif

    {{-- Top KPI Summary Strip --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Clearing partner</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                    @include('partials.desk.icon', ['name' => 'wire'])
                </span>
            </div>
            <p class="mt-3 text-lg font-extrabold tracking-tight text-slate-900">{{ $partner }}</p>
            <p class="mt-1 text-xs text-slate-500">Fedwire &amp; Nacha ACH settlement rails</p>
            <p class="mt-1 text-xs text-slate-500">ACH &amp; Fedwire settlement</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Partner hold</p>
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">In Transit</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-emerald-50 text-desk-teal">
                    @include('partials.desk.icon', ['name' => 'transfer'])
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="text-sm font-bold text-slate-400">$</span>
                <p class="text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums">{{ $partnerHoldFormatted }}</p>
                <span class="text-xs font-semibold text-slate-400">USD</span>
            </div>
            @if ($partnerHold && bccomp((string) $partnerHold->amount, '0', 8) === 1)
                <p class="mt-1 text-xs text-slate-500">{{ $partnerHold->formattedAmount() }} USD is in Partner hold. It is still on this book.</p>
                <p class="mt-1 text-xs text-slate-500">{{ $partnerHold->formattedAmount() }} USD is in Partner hold.</p>
            @else
                <p class="mt-1 text-xs text-slate-500">{{ $preparedCount }} prepared {{ \Illuminate\Support\Str::plural('instruction', $preparedCount) }} on book</p>
                <p class="mt-1 text-xs text-slate-500">{{ $preparedCount }} pending {{ \Illuminate\Support\Str::plural('transfer', $preparedCount) }}</p>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Dual-control queue</p>
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Approvals</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    @include('partials.desk.icon', ['name' => 'shield'])
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <p class="text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums">{{ $incoming->count() }}</p>
                <span class="text-xs font-semibold text-slate-500">waiting for approval</span>
                <span class="text-xs font-semibold text-slate-500">pending</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Sends ≥ $5,000.00 require a second person</p>
            <p class="mt-1 text-xs text-slate-500">≥ $5,000 requires sign-off</p>
        </div>
    </div>

    {{-- Segmented Rail Switcher Bar --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/90 bg-white p-2 shadow-2xs">
        <div class="grid flex-1 grid-cols-3 gap-1.5 sm:flex sm:flex-initial">
            <a href="{{ route('desk.payments', ['tab' => 'internal']) }}" @class([
                'inline-flex h-10 items-center justify-center gap-2 rounded-xl px-4 text-xs font-bold transition sm:text-sm',
                'bg-desk-navy text-white shadow-xs' => $tab === 'internal',
                'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => $tab !== 'internal',
            ])>
                <span>Internal</span>
                <span @class(['hidden rounded-md px-1.5 py-0.5 text-[10px] font-semibold md:inline-block', 'bg-white/15 text-emerald-300' => $tab === 'internal', 'bg-slate-100 text-slate-500' => $tab !== 'internal'])>Book</span>
            </a>

            <a href="{{ route('desk.payments', ['tab' => 'local']) }}" @class([
                'inline-flex h-10 items-center justify-center gap-2 rounded-xl px-4 text-xs font-bold transition sm:text-sm',
                'bg-desk-navy text-white shadow-xs' => $tab === 'local',
                'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => $tab !== 'local',
            ])>
                <span>Local</span>
                <span @class(['hidden rounded-md px-1.5 py-0.5 text-[10px] font-semibold md:inline-block', 'bg-white/15 text-emerald-300' => $tab === 'local', 'bg-slate-100 text-slate-500' => $tab !== 'local'])>ACH</span>
            </a>

            <a href="{{ route('desk.payments', ['tab' => 'international']) }}" @class([
                'inline-flex h-10 items-center justify-center gap-2 rounded-xl px-4 text-xs font-bold transition sm:text-sm',
                'bg-desk-navy text-white shadow-xs' => $tab === 'international',
                'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => $tab !== 'international',
            ])>
                <span>International</span>
                <span @class(['hidden rounded-md px-1.5 py-0.5 text-[10px] font-semibold md:inline-block', 'bg-white/15 text-emerald-300' => $tab === 'international', 'bg-slate-100 text-slate-500' => $tab !== 'international'])>Wire</span>
            </a>
        </div>

        <a href="{{ route('desk.beneficiaries') }}" class="hidden items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:bg-white hover:text-desk-teal sm:inline-flex">
            @include('partials.desk.icon', ['name' => 'people'])
            <span>Saved beneficiaries ({{ $beneficiaries->count() }})</span>
        </a>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)] xl:items-start">
        {{-- Left Column: Instruction Composer --}}
        <div>
            @if ($tab === 'internal')
                <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
                    <div class="flex items-start gap-3.5">
                        <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300">
                            @include('partials.desk.icon', ['name' => 'exchange'])
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Internal transfer</h2>
                            <p class="mt-1 text-sm text-slate-500">Move dollars between your USD accounts from the Dashboard.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        @foreach ($accounts as $account)
                            @php
                                $bal = ($bucketBalances ?? collect())->get($account->value)?->formattedAmount() ?? '0.00';
                            @endphp
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                                <p class="text-[11px] font-bold tracking-[0.12em] text-slate-400 uppercase">{{ $account->label() }}</p>
                                <p class="mt-1.5 text-lg font-extrabold tabular-nums text-slate-900">${{ $bal }}</p>
                                <p class="text-[11px] text-slate-400">Available USD</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <p class="text-xs text-slate-500">Instant internal settlement · Dual-control threshold $5,000.00 USD</p>
                        <a href="{{ route('desk') }}" class="inline-flex h-11 items-center justify-center rounded-full bg-desk-teal px-5 text-sm font-bold text-white shadow-xs transition hover:bg-[#17b889]">Open Dashboard move</a>
                    </div>
                </section>
            @else
                <form method="POST" action="{{ route('desk.payments.store') }}" class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" data-payment-form>
                    @csrf
                    <input type="hidden" name="rail" value="{{ $tab === 'local' ? 'ach' : 'wire' }}">

                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300">
                                @include('partials.desk.icon', ['name' => 'wire'])
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-slate-900">{{ $tab === 'local' ? 'Local transfer (ACH)' : 'International transfer (Wire)' }}</h2>
                                    <h2 class="text-base font-bold text-slate-900">{{ $tab === 'local' ? 'ACH Transfer' : 'Wire Transfer' }}</h2>
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-desk-teal ring-1 ring-emerald-200/80">
                                        {{ $tab === 'local' ? 'Nacha ACH' : 'Fedwire / SWIFT' }}
                                        {{ $tab === 'local' ? 'NACHA ACH' : 'Fedwire / SWIFT' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ $tab === 'local' ? 'Prepare an ACH instruction for our clearing partner bank.' : 'Prepare a wire instruction for our clearing partner bank.' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $tab === 'local' ? 'Domestic US bank transfer' : 'Domestic & international wire' }}</p>
                            </div>
                        </div>
                    </div>

                    @if ($beneficiaries->isNotEmpty())
                        <div class="mt-5 rounded-2xl border border-emerald-200/70 bg-emerald-50/40 p-4">
                            <label class="block text-xs font-bold tracking-[0.1em] text-slate-600 uppercase">
                                Saved beneficiary
                                <select id="beneficiary-picker" class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none">
                                    <option value="">Enter details manually</option>
                                    @foreach ($beneficiaries as $beneficiary)
                                        <option
                                            value="{{ $beneficiary->id }}"
                                            data-name="{{ $beneficiary->account_name }}"
                                            data-bank="{{ $beneficiary->bank_name }}"
                                            data-last4="{{ $beneficiary->account_last4 }}"
                                        >{{ $beneficiary->label }} · ****{{ $beneficiary->account_last4 }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <p class="mt-2 text-xs text-slate-500">Choosing a beneficiary fills the name and bank. Enter the full account number again — only last 4 digits are stored on beneficiaries.</p>
                        </div>
                    @endif

                    {{-- Step 1: Route & Amount --}}
                    <div class="mt-5">
                        <p class="text-[11px] font-bold tracking-[0.14em] text-slate-400 uppercase">1. Settlement route &amp; amount</p>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <label class="block text-xs font-semibold text-slate-600">
                                Direction
                                <select name="direction" class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none {{ $errors->has('direction') ? 'border-red-400' : 'border-slate-200/90' }}">
                                    <option value="send" @selected(old('direction', 'send') === 'send')>Send — Outbound</option>
                                    <option value="receive" @selected(old('direction') === 'receive')>Receive — Inbound</option>
                                </select>
                            </label>

                            <label class="block text-xs font-semibold text-slate-600">
                                Dollar account
                                <select name="bucket" class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none {{ $errors->has('bucket') ? 'border-red-400' : 'border-slate-200/90' }}">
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
                        </div>

                        <div class="mt-4 rounded-2xl border bg-slate-50/70 p-3.5 transition focus-within:border-desk-teal focus-within:bg-white focus-within:ring-4 focus-within:ring-desk-teal/12 {{ $errors->has('amount') ? 'border-red-400' : 'border-slate-200/90' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="payment-amount-input" class="text-xs font-semibold text-slate-600">Amount</label>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach (['500.00' => '$500', '1000.00' => '$1,000', '5000.00' => '$5,000', '10000.00' => '$10,000'] as $rawVal => $chipLabel)
                                        <button
                                            type="button"
                                            data-payment-preset="{{ $rawVal }}"
                                            class="rounded-full border border-slate-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 transition hover:border-desk-teal hover:bg-emerald-50 hover:text-desk-teal"
                                        >{{ $chipLabel }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="mt-2 flex items-baseline gap-2 rounded-xl border border-slate-200/80 bg-white px-3.5 py-2.5">
                                <span class="text-lg font-extrabold text-slate-400">$</span>
                                <input
                                    id="payment-amount-input"
                                    name="amount"
                                    data-payment-amount
                                    value="{{ old('amount') }}"
                                    inputmode="decimal"
                                    placeholder="0.00"
                                    class="w-full bg-transparent text-xl font-extrabold tracking-tight text-slate-900 tabular-nums outline-none placeholder:font-semibold placeholder:text-slate-300"
                                >
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-500">USD</span>
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Counterparty & Bank Details --}}
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <p class="text-[11px] font-bold tracking-[0.14em] text-slate-400 uppercase">2. Counterparty &amp; receiving bank</p>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <label class="block text-xs font-semibold text-slate-600">
                                Counterparty
                                <input
                                    id="counterparty_name"
                                    name="counterparty_name"
                                    value="{{ old('counterparty_name') }}"
                                    placeholder="e.g., Northstar Logistics LLC"
                                    class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-medium text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('counterparty_name') ? 'border-red-400' : 'border-slate-200/90' }}"
                                >
                            </label>

                            <label class="block text-xs font-semibold text-slate-600">
                                Their bank
                                <input
                                    id="bank_name"
                                    name="bank_name"
                                    value="{{ old('bank_name') }}"
                                    placeholder="e.g., JPMorgan Chase Bank, N.A."
                                    class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-medium text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('bank_name') ? 'border-red-400' : 'border-slate-200/90' }}"
                                >
                            </label>

                            <label class="block text-xs font-semibold text-slate-600">
                                Routing number
                                <input
                                    name="routing_number"
                                    value="{{ old('routing_number') }}"
                                    inputmode="numeric"
                                    placeholder="9-digit ABA routing number"
                                    class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 font-mono text-sm font-medium text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('routing_number') ? 'border-red-400' : 'border-slate-200/90' }}"
                                >
                            </label>

                            <label class="block text-xs font-semibold text-slate-600">
                                Account number
                                <input
                                    id="account_number"
                                    name="account_number"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    placeholder="Full beneficiary account number"
                                    class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 font-mono text-sm font-medium text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('account_number') ? 'border-red-400' : 'border-slate-200/90' }}"
                                >
                            </label>

                            @if ($tab === 'local')
                                <label class="block text-xs font-semibold text-slate-600">
                                    ACH account type
                                    <select name="account_type" class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none {{ $errors->has('account_type') ? 'border-red-400' : 'border-slate-200/90' }}">
                                        <option value="checking" @selected(old('account_type', 'checking') === 'checking')>Checking</option>
                                        <option value="savings" @selected(old('account_type') === 'savings')>Savings</option>
                                    </select>
                                </label>
                            @endif

                            <label @class(['block text-xs font-semibold text-slate-600', 'sm:col-span-2' => $tab !== 'local'])>
                                Reference
                                <input
                                    name="reference"
                                    value="{{ old('reference') }}"
                                    placeholder="Optional invoice number or payment memo"
                                    class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-medium text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('reference') ? 'border-red-400' : 'border-slate-200/90' }}"
                                >
                            </label>
                        </div>
                    </div>

                    <p class="mt-5 rounded-2xl bg-slate-50 p-3.5 text-xs leading-relaxed text-slate-500">
                        Sends of 5,000.00 USD or more wait for a second person on this entity. The counterparty is checked against our sanctions screening list.
                    </p>

                    @if (auth()->user()?->hasTransferPin())
                        <div class="mt-4 rounded-2xl border border-slate-200/90 bg-slate-50/70 p-4">
                            <label class="block text-xs font-bold tracking-[0.12em] text-slate-600 uppercase">
                                Transaction PIN (4 digits)
                                <input
                                    type="password"
                                    name="transaction_pin"
                                    inputmode="numeric"
                                    maxlength="4"
                                    pattern="[0-9]{4}"
                                    placeholder="••••"
                                    autocomplete="off"
                                    class="mt-1.5 h-11 w-40 rounded-xl border bg-white px-3.5 font-mono text-base font-bold tracking-[0.4em] text-slate-900 outline-none focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('transaction_pin') ? 'border-red-400' : 'border-slate-200/90' }}"
                                >
                            </label>
                            @error('transaction_pin')
                                <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-full bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-[#17b889]">
                            <span>Prepare instruction</span>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5-5 5 5-5 5" />
                            </svg>
                        </button>
                        <a href="{{ route('desk.beneficiaries') }}" class="inline-flex h-11 items-center justify-center rounded-full border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Manage beneficiaries</a>
                    </div>
                </form>
            @endif
        </div>

        {{-- Right Column: Dual-Control Queue & Prepared Instructions --}}
        <div class="space-y-6">
            <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" aria-labelledby="incoming-payments-heading">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 id="incoming-payments-heading" class="text-base font-bold text-slate-900">Waiting for you</h2>
                        <p class="text-xs text-slate-500">Dual-control wire &amp; ACH sign-off</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-600">{{ $incoming->count() }}</span>
                </div>

                @if ($incoming->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center">
                        <p class="text-sm text-slate-500">No wires or ACH are waiting for your approval.</p>
                    </div>
                @else
                    <ul class="mt-4 grid gap-3">
                        @foreach ($incoming as $payment)
                            <li class="rounded-2xl border border-desk-teal/35 bg-emerald-50/70 p-4">
                                <p class="text-sm font-medium text-slate-900">{{ $payment->requester?->name }} asked to prepare {{ $payment->summary() }}</p>
                                <div class="mt-3 flex flex-wrap gap-2.5">
                                    <form method="POST" action="{{ route('desk.payments.approve', $payment) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full bg-desk-teal px-4 text-xs font-bold text-white transition hover:bg-[#17b889]">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('desk.payments.decline', $payment) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Decline</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" aria-labelledby="payments-heading">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 id="payments-heading" class="text-base font-bold text-slate-900">Your instructions</h2>
                        <p class="text-xs text-slate-500">Recent wire &amp; ACH instructions on this book</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-600">{{ $instructions->count() }}</span>
                </div>

                @if ($instructions->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center">
                        <p class="text-sm text-slate-500">No wires or ACH are prepared.</p>
                    </div>
                @else
                    <ul class="mt-4 grid gap-3">
                        @foreach ($instructions as $payment)
                            <li class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold tracking-[0.14em] uppercase',
                                        'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $payment->status === \App\PaymentStatus::Prepared,
                                        'bg-amber-50 text-amber-800 ring-1 ring-amber-200' => $payment->status === \App\PaymentStatus::Pending,
                                        'bg-slate-200/70 text-slate-600' => ! in_array($payment->status, [\App\PaymentStatus::Prepared, \App\PaymentStatus::Pending], true),
                                    ])>{{ $payment->status->label() }}</span>

                                    @if ($payment->status === \App\PaymentStatus::Prepared)
                                        <form method="POST" action="{{ route('desk.payments.cancel', $payment) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-8 items-center justify-center rounded-full border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Cancel</button>
                                        </form>
                                    @elseif ($payment->status === \App\PaymentStatus::Pending)
                                        <form method="POST" action="{{ route('desk.payments.decline', $payment) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-8 items-center justify-center rounded-full border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Cancel</button>
                                        </form>
                                    @endif
                                </div>
                                <p class="mt-2 text-sm font-semibold text-slate-900">{{ $payment->summary() }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $payment->bank_name }} · routing {{ $payment->routing_number }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-desk-page>
@endsection

@push('scripts')
<script>
const picker = document.getElementById('beneficiary-picker');
picker?.addEventListener('change', () => {
    const option = picker.selectedOptions[0];
    if (! option || ! option.value) {
        return;
    }
    const name = document.getElementById('counterparty_name');
    const bank = document.getElementById('bank_name');
    if (name instanceof HTMLInputElement) {
        name.value = option.dataset.name ?? '';
    }
    if (bank instanceof HTMLInputElement) {
        bank.value = option.dataset.bank ?? '';
    }
});
</script>
@endpush
