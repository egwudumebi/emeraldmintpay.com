@extends('layouts.app')

@section('title', 'Manual Account Crediting — Platform Operations')

@section('content')
<x-desk-page title="Manual Account Crediting" lede="Directly credit USD or cryptocurrency holdings into customer books with full immutable audit tracking.">
    @include('partials.desk.flash')

    @php
        $preselectedAccountId = request()->query('account_id');
    @endphp

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] lg:items-start">
        {{-- Manual Crediting Form Card --}}
        <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8">
            <div class="border-b border-slate-100 pb-5">
                <div class="flex items-center gap-2">
                    <span class="flex size-7 items-center justify-center rounded-lg bg-desk-navy text-emerald-300 text-xs font-black">
                        +
                    </span>
                    <h2 class="text-xl font-black text-slate-900">Credit Customer Account</h2>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    Authorize an institutional deposit or liquidity allocation. Records a double-entry credit ledger line and creates an audit event.
                </p>
            </div>

            <form id="manual-credit-form" method="POST" action="" class="mt-6 space-y-5">
                @csrf

                {{-- Target Account Selector --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Select Customer</label>
                    <select
                        id="credit-account-select"
                        name="account_id"
                        class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-900 outline-none focus:border-desk-teal"
                        required
                    >
                        <option value="">-- Choose Customer Book --</option>
                        @foreach ($accounts as $account)
                            <option
                                value="{{ $account->id }}"
                                data-action="{{ route('operations.accounts.credit', $account) }}"
                                @selected((string) $account->id === (string) $preselectedAccountId)
                            >
                                {{ $account->name }} ({{ $account->email }}) — {{ $account->entity->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    {{-- Currency Selector --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Asset / Currency</label>
                        <select
                            name="currency"
                            id="credit-currency-select"
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-900 outline-none focus:border-desk-teal"
                            required
                        >
                            <option value="USD" selected>USD — United States Dollar</option>
                            <option value="BTC">BTC — Bitcoin</option>
                            <option value="ETH">ETH — Ethereum</option>
                            <option value="USDC">USDC — USD Coin</option>
                            <option value="EUR">EUR — Euro</option>
                            <option value="GBP">GBP — British Pound</option>
                        </select>
                    </div>

                    {{-- Bucket Target --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Target Vault / Bucket</label>
                        <select
                            name="bucket"
                            id="credit-bucket-select"
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-900 outline-none focus:border-desk-teal"
                        >
                            <option value="operating" selected>Operating Balance</option>
                            <option value="reserve">Reserve Vault</option>
                            <option value="payroll">Payroll Account</option>
                            <option value="spot">Spot Crypto Vault</option>
                        </select>
                    </div>
                </div>

                {{-- Amount --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Amount to Credit</label>
                    <div class="relative mt-1.5">
                        <input
                            type="number"
                            step="any"
                            min="0.00000001"
                            name="amount"
                            placeholder="0.00"
                            class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 font-mono text-sm font-bold text-slate-900 outline-none focus:border-desk-teal"
                            required
                        >
                    </div>
                </div>

                {{-- Audit Note --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Internal Reference / Reason</label>
                    <input
                        type="text"
                        name="note"
                        placeholder="e.g. Treasury wire clearance confirmation / liquidity credit"
                        class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs text-slate-900 outline-none focus:border-desk-teal"
                        required
                    >
                </div>

                <div class="pt-3">
                    <button
                        type="submit"
                        id="credit-submit-btn"
                        class="inline-flex h-12 w-full items-center justify-center rounded-full bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600"
                    >
                        Execute Manual Credit
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Side: Recent Staff Manual Credits Log --}}
        <div class="space-y-6">
            <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h3 class="text-base font-extrabold text-slate-900">Recent Manual Credits</h3>
                    <p class="text-xs text-slate-500">History of operator allocations and corrections</p>
                </div>

                @if ($recentCredits->isEmpty())
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-xs text-slate-400">
                        No manual credits executed yet.
                    </div>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($recentCredits as $credit)
                            <li class="rounded-2xl border border-slate-200/70 bg-slate-50/50 p-3.5 transition hover:bg-white hover:border-slate-300">
                                <div class="flex items-center justify-between">
                                    <span class="font-extrabold text-slate-900 text-xs">{{ $credit->user?->name }}</span>
                                    <span class="font-mono text-xs font-bold text-emerald-700">+{{ $credit->to_amount }} {{ $credit->to_currency }}</span>
                                </div>
                                <div class="mt-1 flex items-center justify-between text-[11px] text-slate-400">
                                    <span>Bucket: {{ ucfirst($credit->to_bucket) }}</span>
                                    <span>{{ $credit->created_at?->diffForHumans() }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
                <h3 class="text-sm font-bold text-slate-900">Compliance &amp; Policy</h3>
                <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                    All manual crediting events are permanently written to the tamper-evident audit journal. Reversals can be executed from the Platform Transactions desk.
                </p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selectEl = document.getElementById('credit-account-select');
            const formEl = document.getElementById('manual-credit-form');
            const currSelect = document.getElementById('credit-currency-select');
            const bucketSelect = document.getElementById('credit-bucket-select');

            function syncAction() {
                const opt = selectEl.options[selectEl.selectedIndex];
                if (opt && opt.dataset.action) {
                    formEl.action = opt.dataset.action;
                }
            }

            selectEl.addEventListener('change', syncAction);
            syncAction();

            currSelect.addEventListener('change', function () {
                if (this.value !== 'USD') {
                    bucketSelect.value = 'spot';
                } else {
                    bucketSelect.value = 'operating';
                }
            });
        });
    </script>
</x-desk-page>
@endsection

