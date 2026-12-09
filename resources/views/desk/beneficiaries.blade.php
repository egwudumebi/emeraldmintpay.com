@extends('layouts.app')

@section('title', 'Beneficiaries — Emerald Mint')

@section('content')
<x-desk-page title="Beneficiaries" lede="Manage approved wire and ACH counterparties for rapid settlement instruction preparation.">
    @include('partials.desk.flash')

    {{-- Top KPI Summary Strip --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Saved counterparties</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                    @include('partials.desk.icon', ['name' => 'people'])
                </span>
            </div>
            <p class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums">{{ $beneficiaries->count() }}</p>
            <p class="mt-1 text-xs text-slate-500">Available in Transfer quick-fill</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Supported currencies</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-emerald-50 text-desk-teal">
                    @include('partials.desk.icon', ['name' => 'exchange'])
                </span>
            </div>
            <p class="mt-3 text-lg font-extrabold tracking-tight text-slate-900">USD · EUR · GBP</p>
            <p class="mt-1 text-xs text-slate-500">Multi-currency IBAN &amp; ABA profiles</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Data privacy</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    @include('partials.desk.icon', ['name' => 'lock'])
                </span>
            </div>
            <p class="mt-3 text-lg font-extrabold tracking-tight text-slate-900">Last-4 Tokenized</p>
            <p class="mt-1 text-xs text-slate-500">Full account numbers are never stored</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] lg:items-start">
        {{-- Left Column: Add Beneficiary Form --}}
        <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300">
                    @include('partials.desk.icon', ['name' => 'people'])
                </span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Add beneficiary</h2>
                    <p class="text-xs text-slate-500">Register a trusted recipient bank profile</p>
                </div>
            </div>

            <form method="POST" action="{{ route('desk.beneficiaries.store') }}" class="mt-5 space-y-4">
                @csrf

                <label class="block text-xs font-semibold text-slate-600">
                    Label
                    <input
                        name="label"
                        value="{{ old('label') }}"
                        placeholder="e.g., Northstar Operating — JPMorgan"
                        class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-medium text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                    >
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-slate-600">
                        Account name
                        <input
                            name="account_name"
                            value="{{ old('account_name') }}"
                            placeholder="Legal beneficiary name"
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-medium text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-600">
                        Bank name
                        <input
                            name="bank_name"
                            value="{{ old('bank_name') }}"
                            placeholder="e.g., Citibank N.A."
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-medium text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                        >
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-slate-600">
                        Account number / IBAN
                        <input
                            name="account_number"
                            autocomplete="off"
                            placeholder="Account or IBAN"
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 font-mono text-sm font-medium text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-600">
                        Preferred currency
                        <select name="currency" class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none">
                            @foreach (['USD' => 'USD — US Dollar', 'EUR' => 'EUR — Euro', 'GBP' => 'GBP — British Pound'] as $currency => $currencyLabel)
                                <option value="{{ $currency }}" @selected(old('currency', 'USD') === $currency)>{{ $currencyLabel }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <p class="rounded-2xl bg-slate-50 p-3 text-xs text-slate-500">
                    Only the last 4 digits of the account number are stored.
                </p>

                <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-full bg-desk-navy px-6 text-sm font-bold text-white shadow-xs transition hover:bg-desk-teal">
                    Save beneficiary
                </button>
            </form>
        </section>

        {{-- Right Column: Saved Beneficiaries Directory --}}
        <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Saved beneficiaries</h2>
                    <p class="text-xs text-slate-500">Verified counterparty directory</p>
                </div>
                <a href="{{ route('desk.payments') }}" class="text-xs font-semibold text-desk-teal hover:underline">New transfer →</a>
            </div>

            @if ($beneficiaries->isEmpty())
                <div class="mt-5 flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-12 text-center">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-slate-200/70 text-slate-500">
                        @include('partials.desk.icon', ['name' => 'people'])
                    </span>
                    <p class="mt-3 text-sm font-semibold text-slate-700">No beneficiaries yet.</p>
                    <p class="mt-1 max-w-xs text-xs text-slate-400">Add a counterparty on the left to speed up future wire and ACH transfers.</p>
                </div>
            @else
                <ul class="mt-5 grid gap-3">
                    @foreach ($beneficiaries as $beneficiary)
                        <li class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:border-slate-300 hover:bg-white">
                            <div class="flex min-w-0 items-center gap-3.5">
                                @include('partials.desk.currency-logo', ['currency' => $beneficiary->currency, 'size' => 'size-10'])
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="truncate font-bold text-slate-900">{{ $beneficiary->label }}</p>
                                        <span class="rounded-md bg-slate-200/75 px-2 py-0.5 text-[10px] font-bold text-slate-700">{{ $beneficiary->currency }}</span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $beneficiary->summary() }} · {{ $beneficiary->currency }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <a href="{{ route('desk.payments') }}" class="inline-flex h-9 items-center justify-center rounded-full border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Send</a>
                                <form method="POST" action="{{ route('desk.beneficiaries.destroy', $beneficiary) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full border border-red-200 bg-red-50/60 px-3.5 text-xs font-semibold text-red-600 transition hover:bg-red-100">Remove</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-desk-page>
@endsection
