@extends('layouts.app')

@section('title', 'Transactions — Emerald Mint')

@section('content')
<x-desk-page title="Transactions" lede="Every settled conversion and dollar move on this book. Search by currency, account, amount, or kind.">
    @php
        $kindLabels = [
            '' => 'All activity',
            'conversion' => 'Conversions — FX & Crypto',
            'transfer' => 'Transfers — Book moves',
            'payment' => 'Payments — Wire & ACH',
            'card' => 'Cards — Virtual spend',
            'settlement' => 'Settlements — Custody',
            'yield' => 'Yield — Accruals',
            'correction' => 'Corrections — Reversals',
        ];
        $quickKinds = [
            '' => 'All',
            'transfer' => 'Transfers',
            'conversion' => 'Conversions',
            'payment' => 'Payments',
            'card' => 'Cards',
            'yield' => 'Yield',
        ];
    @endphp

    {{-- Top KPI Summary Strip --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Settled entries</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                    @include('partials.desk.icon', ['name' => 'transactions'])
                </span>
            </div>
            <p class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums">{{ $entries->total() }}</p>
            <p class="mt-1 text-xs text-slate-500">Immutable book ledger lines</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Active filter</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-emerald-50 text-desk-teal">
                    @include('partials.desk.icon', ['name' => 'exchange'])
                </span>
            </div>
            <p class="mt-3 truncate text-lg font-extrabold tracking-tight text-slate-900">{{ $kind !== '' ? ucfirst($kind) : 'All categories' }}</p>
            <p class="mt-1 truncate text-xs text-slate-500">{{ $term !== '' ? 'Query: "'.$term.'"' : 'Showing full ledger stream' }}</p>
        </div>

        <div class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Official statement</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    @include('partials.desk.icon', ['name' => 'statement'])
                </span>
            </div>
            <div class="mt-3 flex items-center justify-between gap-2">
                <p class="text-xs text-slate-500">Export or email date-ranged statements</p>
                <a href="{{ route('desk.statements') }}" class="shrink-0 rounded-full bg-desk-navy px-3.5 py-1.5 text-xs font-bold text-white transition hover:bg-desk-teal">Account statement</a>
            </div>
        </div>
    </div>

    {{-- Search & Filter Panel --}}
    <form method="GET" action="{{ route('desk.activity') }}" class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
        <div class="grid gap-4 sm:grid-cols-[1fr_16rem_auto] sm:items-end">
            <label class="block text-xs font-semibold text-slate-600">
                Search
                <span class="mt-1.5 flex h-11 items-center rounded-xl border bg-slate-50/70 px-3.5 transition focus-within:border-desk-teal focus-within:bg-white focus-within:ring-4 focus-within:ring-desk-teal/15 {{ $errors->has('q') ? 'border-red-400' : 'border-slate-200/90' }}">
                    <svg class="size-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                    </svg>
                    <input
                        name="q"
                        value="{{ $term }}"
                        placeholder="Search by BTC, payroll, 500, reference..."
                        class="ml-2.5 w-full bg-transparent text-sm font-medium text-slate-900 outline-none placeholder:font-normal placeholder:text-slate-400"
                    >
                </span>
            </label>

            <label class="block text-xs font-semibold text-slate-600">
                Kind
                <select name="kind" class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none {{ $errors->has('kind') ? 'border-red-400' : 'border-slate-200/90' }}">
                    @foreach ($kindLabels as $val => $label)
                        <option value="{{ $val }}" @selected($kind === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-full bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-[#17b889]">Search</button>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3.5">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($quickKinds as $qKind => $qLabel)
                    <a
                        href="{{ route('desk.activity', array_filter(['q' => $term, 'kind' => $qKind])) }}"
                        @class([
                            'rounded-full px-3 py-1 text-xs font-semibold transition',
                            'bg-desk-navy text-white shadow-2xs' => $kind === $qKind,
                            'bg-slate-100 text-slate-600 hover:bg-slate-200/70 hover:text-slate-900' => $kind !== $qKind,
                        ])
                    >{{ $qLabel }}</a>
                @endforeach
            </div>

            @if ($term !== '' || $kind !== '')
                <a href="{{ route('desk.activity') }}" class="text-xs font-bold text-desk-teal hover:underline">Clear search ×</a>
            @endif
        </div>
    </form>

    <section class="mt-6 rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" aria-labelledby="history-heading">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="history-heading" class="text-base font-bold text-slate-900">Settled activity</h2>
                <p class="text-xs text-slate-500">Chronological double-entry book movements</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">{{ $entries->total() }} {{ \Illuminate\Support\Str::plural('record', $entries->total()) }}</span>
        </div>

        @if ($entries->isEmpty())
            <div class="mt-5 flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-12 text-center">
                <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-slate-200/70 text-slate-500">
                    @include('partials.desk.icon', ['name' => 'transactions'])
                </span>
                <p class="mt-3 text-sm font-semibold text-slate-700">{{ ($term !== '' || $kind !== '') ? 'No activity matches that search.' : 'No activity yet.' }}</p>
                <p class="mt-1 max-w-md text-xs text-slate-400">Move dollars between buckets on the Dashboard, execute a conversion, or post a card purchase to populate settled ledger lines.</p>
                <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                    <a href="{{ route('desk') }}" class="inline-flex h-9 items-center justify-center rounded-full bg-desk-navy px-4 text-xs font-semibold text-white transition hover:bg-desk-teal">Move dollars</a>
                    <a href="{{ route('convert') }}" class="inline-flex h-9 items-center justify-center rounded-full border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Conversion desk</a>
                </div>
            </div>
        @else
            <ul class="mt-5 grid gap-3">
                @foreach ($entries as $entry)
                    <li class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:border-slate-300 hover:bg-white">
                        <div class="flex min-w-0 items-start gap-3.5">
                            @include('partials.desk.currency-logo', ['currency' => $entry->to_currency ?? $entry->from_currency ?? 'USD', 'size' => 'size-10'])
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-slate-900">{{ $entry->kindLabel() }}</span>
                                    <span class="rounded-md bg-slate-200/70 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-600">REF-{{ str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT) }}</span>
                                </div>
                                <span class="mt-1 block text-sm text-slate-600">{{ $entry->summary() }}</span>
                            </div>
                        </div>

                        <div class="text-right">
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">Settled</span>
                            <time class="mt-1 block text-xs font-medium text-slate-400" datetime="{{ $entry->created_at?->toAtomString() }}">{{ $entry->created_at?->format('M j, Y g:i A') }}</time>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($entries->hasPages())
            <nav class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-sm" aria-label="History pages">
                @if ($entries->onFirstPage())
                    <span class="rounded-full border border-slate-100 px-4 py-1.5 text-xs font-semibold text-slate-300">← Previous</span>
                @else
                    <a href="{{ $entries->previousPageUrl() }}" class="rounded-full border border-slate-200 bg-white px-4 py-1.5 text-xs font-semibold text-desk-teal transition hover:border-desk-teal hover:bg-emerald-50">← Previous</a>
                @endif
                @if ($entries->hasMorePages())
                    <a href="{{ $entries->nextPageUrl() }}" class="rounded-full border border-slate-200 bg-white px-4 py-1.5 text-xs font-semibold text-desk-teal transition hover:border-desk-teal hover:bg-emerald-50">Next →</a>
                @else
                    <span class="rounded-full border border-slate-100 px-4 py-1.5 text-xs font-semibold text-slate-300">Next →</span>
                @endif
            </nav>
        @endif
    </section>
</x-desk-page>
@endsection
