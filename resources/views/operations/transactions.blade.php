@extends('layouts.app')

@section('title', 'Platform Transactions & Payments — Platform Operations')

@section('content')
<x-desk-page title="Platform Transactions" lede="Card fee payments, crypto deposit notices, and double-entry ledger settlements across all books.">
    @include('partials.desk.flash')

    {{-- Top Metrics Strip --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Pending Card Fees</p>
            <p class="mt-2 font-mono text-2xl font-black text-amber-600">{{ number_format($pendingCardCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Awaiting fee verification</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Pending Crypto Deposits</p>
            <p class="mt-2 font-mono text-2xl font-black text-amber-600">{{ number_format($pendingDepositCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Awaiting on-chain credit</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Gross Platform Volume</p>
            <p class="mt-2 font-mono text-2xl font-black text-slate-900">${{ number_format($totalVolumeUsd, 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">Cumulative USD ledger settlement</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Total Ledger Entries</p>
            <p class="mt-2 font-mono text-2xl font-black text-emerald-600">{{ number_format($totalTransactions) }}</p>
            <p class="mt-1 text-xs text-slate-500">Immutable ledger records</p>
        </div>
    </div>

    {{-- 1. Card Application Fee Payments --}}
    <section class="mb-6 rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-black text-slate-900">Card Application Fee Payments</h2>
                <p class="text-xs text-slate-500">Crypto transfers submitted by users for corporate card issuance</p>
            </div>
            <a href="{{ route('operations.cards') }}" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-200">
                Open Card Operations →
            </a>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[10px] tracking-wider text-slate-400 uppercase">
                        <th class="pb-3 font-extrabold">Reference</th>
                        <th class="pb-3 font-extrabold">Applicant</th>
                        <th class="pb-3 font-extrabold">Card Tier &amp; Label</th>
                        <th class="pb-3 font-extrabold">Fee Paid</th>
                        <th class="pb-3 font-extrabold">TXID</th>
                        <th class="pb-3 font-extrabold">Status</th>
                        <th class="pb-3 font-extrabold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($cardApplications as $app)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 pr-3 font-mono font-bold text-slate-700">#CARD-{{ str_pad((string) $app->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="py-3.5 px-3">
                                <p class="font-bold text-slate-900">{{ $app->holder?->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $app->holder?->email }}</p>
                            </td>
                            <td class="py-3.5 px-3">
                                <p class="font-bold text-slate-800">{{ $app->card_tier }}</p>
                                <p class="text-[11px] text-slate-500">{{ $app->label }}</p>
                            </td>
                            <td class="py-3.5 px-3 font-mono font-bold text-slate-900">{{ $app->formattedAmount() }}</td>
                            <td class="py-3.5 px-3 font-mono text-[11px]">
                                <span class="text-slate-600">{{ substr($app->txid, 0, 14) }}...</span>
                                @if ($app->explorerUrl())
                                    <a href="{{ $app->explorerUrl() }}" target="_blank" class="ml-1 font-bold text-desk-teal hover:underline">↗</a>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase',
                                    'bg-amber-100 text-amber-800' => $app->status === \App\CardApplicationStatus::Pending,
                                    'bg-emerald-100 text-emerald-800' => $app->status === \App\CardApplicationStatus::Approved,
                                    'bg-rose-100 text-rose-800' => $app->status === \App\CardApplicationStatus::Declined,
                                ])>{{ $app->status->label() }}</span>
                            </td>
                            <td class="py-3.5 pl-3 text-right">
                                @if ($app->status === \App\CardApplicationStatus::Pending && $canOperate)
                                    <form method="POST" action="{{ route('operations.cards.approve', $app) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-desk-teal px-3 py-1 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                                            Confirm &amp; Issue
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">No card fee payments recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- 2. Crypto Deposit Notices --}}
    <section class="mb-6 rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-black text-slate-900">Crypto Deposit Notices</h2>
                <p class="text-xs text-slate-500">Incoming user transfers to Treasury Pool addresses</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-bold text-slate-600">
                Latest {{ $depositRequests->count() }} Requests
            </span>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[10px] tracking-wider text-slate-400 uppercase">
                        <th class="pb-3 font-extrabold">Reference</th>
                        <th class="pb-3 font-extrabold">Account</th>
                        <th class="pb-3 font-extrabold">Amount &amp; Network</th>
                        <th class="pb-3 font-extrabold">TXID</th>
                        <th class="pb-3 font-extrabold">Status</th>
                        <th class="pb-3 font-extrabold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($depositRequests as $dep)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 pr-3 font-mono font-bold text-slate-700">#DEP-{{ str_pad((string) $dep->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="py-3.5 px-3">
                                <p class="font-bold text-slate-900">{{ $dep->holder?->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $dep->holder?->email }}</p>
                            </td>
                            <td class="py-3.5 px-3">
                                <p class="font-mono font-bold text-slate-900">{{ $dep->formattedAmount() }}</p>
                                <p class="text-[11px] text-slate-500">{{ $dep->network ?? $dep->method }}</p>
                            </td>
                            <td class="py-3.5 px-3 font-mono text-[11px]">
                                @if ($dep->txid)
                                    <span class="text-slate-600">{{ substr($dep->txid, 0, 14) }}...</span>
                                    @if ($dep->explorerUrl())
                                        <a href="{{ $dep->explorerUrl() }}" target="_blank" class="ml-1 font-bold text-desk-teal hover:underline">↗</a>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase',
                                    'bg-amber-100 text-amber-800' => $dep->status === \App\DepositStatus::Pending,
                                    'bg-emerald-100 text-emerald-800' => $dep->status === \App\DepositStatus::Credited,
                                    'bg-rose-100 text-rose-800' => $dep->status === \App\DepositStatus::Declined,
                                ])>{{ $dep->status->label() }}</span>
                            </td>
                            <td class="py-3.5 pl-3 text-right">
                                @if ($dep->status === \App\DepositStatus::Pending && $canOperate)
                                    <form method="POST" action="{{ route('operations.deposits.approve', $dep) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-desk-teal px-3 py-1 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                                            Credit Asset
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">No deposit requests recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- 3. Ledger Settlement Stream --}}
    <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-black text-slate-900">Settlement Stream</h2>
                <p class="text-xs text-slate-500">Double-entry transactions across deposits, transfers, conversions, and corrections</p>
            </div>

            <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-bold text-slate-600">
                Latest {{ $entries->count() }} Entries
            </span>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="pb-3 font-extrabold">Transaction ID</th>
                        <th class="pb-3 font-extrabold">Account</th>
                        <th class="pb-3 font-extrabold">Classification</th>
                        <th class="pb-3 font-extrabold">Movement Summary</th>
                        <th class="pb-3 font-extrabold">Timestamp</th>
                        <th class="pb-3 font-extrabold text-right">Operations Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($entries as $entry)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 pr-3 font-mono font-bold text-slate-700">
                                #LEDGER-{{ str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="py-3.5 px-3">
                                <p class="font-bold text-slate-900">{{ $entry->user?->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $entry->user?->entity->label() }}</p>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-extrabold tracking-wider text-slate-700 uppercase">
                                    {{ $entry->kindLabel() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3">
                                <p class="text-xs font-semibold text-slate-800">{{ $entry->summary() }}</p>
                            </td>
                            <td class="py-3.5 px-3 font-mono text-slate-500 text-[11px]">
                                {{ $entry->created_at?->format('M j, Y g:i A') }}
                            </td>
                            <td class="py-3.5 pl-3 text-right">
                                @if ($entry->reversal !== null)
                                    <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-600 uppercase">
                                        Reversed
                                    </span>
                                @elseif ($canOperate)
                                    <form method="POST" action="{{ route('operations.entries.reverse', $entry) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-desk-teal px-3 py-1 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                                            Correct
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                No ledger transactions recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-desk-page>
@endsection
