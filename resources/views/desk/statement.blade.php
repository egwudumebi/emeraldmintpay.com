@extends('layouts.app')

@section('title', $label.' statement — Emerald Mint')

@section('content')
<x-desk-page title="{{ $label }}" lede="Official statement summarizing the account book for {{ $accountName }} ({{ $entityLabel }}). Select a monthly cycle or custom date range to view, download, or email your statement.">
    @if (session('statement_status'))
        <div data-dismissible class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm font-semibold text-desk-teal shadow-2xs">
            <span>{{ session('statement_status') }}</span>
            <button type="button" data-dismiss class="inline-flex size-7 items-center justify-center rounded-lg text-desk-teal/70 transition hover:bg-emerald-100 hover:text-desk-teal" aria-label="Dismiss notification">
                @include('partials.desk.icon', ['name' => 'close', 'class' => 'size-4'])
            </button>
        </div>
    @endif
    @if ($errors->any())
        <div data-dismissible class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-600 shadow-2xs">
            <span>{{ $errors->first() }}</span>
            <button type="button" data-dismiss class="inline-flex size-7 items-center justify-center rounded-lg text-red-500 transition hover:bg-red-100" aria-label="Dismiss error">
                @include('partials.desk.icon', ['name' => 'close', 'class' => 'size-4'])
            </button>
        </div>
    @endif

    {{-- Top Statement Header & Date-Ranged Email / Download Composer --}}
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] xl:items-stretch">
        {{-- Left Card: Statement Metadata & Month Switcher --}}
        <section class="flex flex-col justify-between rounded-3xl bg-gradient-to-br from-desk-navy via-[#0f2544] to-[#0b3b36] p-6 text-white shadow-md">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-bold tracking-[0.16em] text-emerald-300 uppercase">
                        <span class="size-1.5 rounded-full bg-desk-teal"></span>
                        Emerald Mint Bank Statement
                    </span>
                    <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-medium text-white/80">{{ $entityLabel }}</span>
                </div>

                <h2 class="mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ $label }}</h2>
                <p class="mt-1 text-sm font-medium text-emerald-200/90">{{ $period }}</p>
                <p class="mt-2 text-xs text-white/65">Account holder: <strong class="font-semibold text-white">{{ $accountName }}</strong> · {{ count($lines) }} tracked {{ \Illuminate\Support\Str::plural('account', count($lines)) }}</p>
            </div>

            <div class="mt-6 border-t border-white/12 pt-4">
                <p class="text-[11px] font-bold tracking-[0.14em] text-white/55 uppercase">Statement cycles</p>
                <nav class="mt-2.5 flex flex-wrap gap-2" aria-label="Statement months">
                    @foreach ($months as $month)
                        <a
                            href="{{ route('desk.statements', $month) }}"
                            @class([
                                'rounded-full px-3.5 py-1.5 text-xs font-bold transition',
                                'bg-desk-teal text-white shadow-xs' => $month === $selected,
                                'border border-white/15 bg-white/8 text-white/80 hover:bg-white/15 hover:text-white' => $month !== $selected,
                            ])
                        >{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $month)?->format('M Y') }}</a>
                    @endforeach
                </nav>
            </div>
        </section>

        {{-- Right Card: Date-Ranged Statement Download & Email Delivery --}}
        <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" aria-labelledby="statement-delivery-heading">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-desk-teal">
                        @include('partials.desk.icon', ['name' => 'statement'])
                    </span>
                    <div>
                        <h2 id="statement-delivery-heading" class="text-base font-bold text-slate-900">Download or email statement</h2>
                        <p class="text-xs text-slate-500">Choose any custom date range to send to your email or download as CSV</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5" data-statement-presets>
                    <button
                        type="button"
                        data-range-from="{{ now()->startOfMonth()->toDateString() }}"
                        data-range-to="{{ now()->toDateString() }}"
                        class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:border-desk-teal hover:bg-emerald-50 hover:text-desk-teal"
                    >This month</button>
                    <button
                        type="button"
                        data-range-from="{{ now()->subDays(30)->toDateString() }}"
                        data-range-to="{{ now()->toDateString() }}"
                        class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:border-desk-teal hover:bg-emerald-50 hover:text-desk-teal"
                    >Last 30 days</button>
                    <button
                        type="button"
                        data-range-from="{{ now()->startOfYear()->toDateString() }}"
                        data-range-to="{{ now()->toDateString() }}"
                        class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:border-desk-teal hover:bg-emerald-50 hover:text-desk-teal"
                    >YTD</button>
                </div>
            </div>

            <form method="POST" action="{{ route('desk.statements.deliver') }}" class="mt-4 space-y-4" data-statement-form>
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-slate-600">
                        From date
                        <input
                            type="date"
                            name="from_date"
                            data-statement-from
                            value="{{ old('from_date', $fromDate ?? now()->startOfMonth()->toDateString()) }}"
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-600">
                        To date
                        <input
                            type="date"
                            name="to_date"
                            data-statement-to
                            value="{{ old('to_date', $toDate ?? now()->toDateString()) }}"
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                        >
                    </label>
                </div>

                <label class="block text-xs font-semibold text-slate-600">
                    Recipient email address
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email', $accountEmail ?? auth()->user()?->email) }}"
                        placeholder="treasury@firm.com"
                        class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-medium text-slate-900 outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                    >
                </label>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <button
                        type="submit"
                        name="action"
                        value="email"
                        class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-full bg-desk-teal px-5 text-xs font-bold text-white shadow-xs transition hover:bg-[#17b889] sm:text-sm"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 7 9 6 9-6" />
                        </svg>
                        <span>Email statement</span>
                    </button>

                    <button
                        type="submit"
                        name="action"
                        value="download"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-5 text-xs font-bold text-desk-navy transition hover:border-desk-teal hover:text-desk-teal sm:text-sm"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0-4-4m4 4 4-4M4 20h16" />
                        </svg>
                        <span>Download CSV</span>
                    </button>
                </div>
            </form>
        </section>
    </div>

    {{-- Account & Asset Balances Section --}}
    <section class="mt-6 rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" aria-labelledby="balances-heading">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="balances-heading" class="text-base font-bold text-slate-900">Balances</h2>
                <p class="text-xs text-slate-500">Opening, period inflows, period outflows, and closing positions</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $period }}</span>
        </div>

        <ul class="mt-5 grid gap-3.5">
            @foreach ($lines as $line)
                @php
                    $lineCurrency = $line['currency'] ?? (in_array($line['name'], ['BTC', 'ETH', 'USDC', 'EUR', 'GBP'], true) ? $line['name'] : 'USD');
                @endphp
                <li class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:border-slate-300 hover:bg-white">
                    <div class="grid gap-4 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-center">
                        <div class="flex items-center gap-3">
                            @include('partials.desk.currency-logo', ['currency' => $lineCurrency, 'size' => 'size-10'])
                            <div>
                                <p class="text-xs font-extrabold tracking-[0.12em] text-slate-900 uppercase">{{ $line['name'] }}</p>
                                <p class="text-[11px] font-medium text-slate-400">{{ $lineCurrency === 'USD' ? 'USD Treasury Bucket' : $lineCurrency.' Custody / Spot' }}</p>
                            </div>
                        </div>

                        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-xl border border-slate-100 bg-white px-3.5 py-2.5">
                                <dt class="text-[11px] font-semibold text-slate-400">Opening</dt>
                                <dd class="mt-1 text-sm font-bold text-slate-900 tabular-nums">{{ $line['opening'] }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-white px-3.5 py-2.5">
                                <dt class="text-[11px] font-semibold text-slate-400">In</dt>
                                <dd class="mt-1 text-sm font-bold text-emerald-600 tabular-nums">+{{ $line['received'] }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-white px-3.5 py-2.5">
                                <dt class="text-[11px] font-semibold text-slate-400">Out</dt>
                                <dd class="mt-1 text-sm font-bold text-slate-700 tabular-nums">-{{ $line['sent'] }}</dd>
                            </div>
                            <div class="rounded-xl border border-emerald-200/70 bg-emerald-50/50 px-3.5 py-2.5">
                                <dt class="text-[11px] font-bold text-emerald-800">Closing</dt>
                                <dd class="mt-1 text-sm font-extrabold text-desk-teal tabular-nums">{{ $line['closing'] }}</dd>
                            </div>
                        </dl>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Activity in Period Section --}}
    <section class="mt-6 rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6" aria-labelledby="period-activity-heading">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="period-activity-heading" class="text-base font-bold text-slate-900">Activity in this period</h2>
                <p class="text-xs text-slate-500">Settled ledger movements between {{ $period }}</p>
            </div>
            <a href="{{ route('desk.activity') }}" class="inline-flex h-9 items-center justify-center rounded-full border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">Full history</a>
        </div>

        @if ($entries->isEmpty())
            <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-10 text-center">
                <p class="text-sm font-medium text-slate-500">No movements in this period.</p>
            </div>
        @else
            <ul class="mt-4 grid gap-3">
                @foreach ($entries as $entry)
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/50 px-4 py-3 text-sm text-slate-600">
                        <div class="flex items-center gap-3">
                            @include('partials.desk.currency-logo', ['currency' => $entry->to_currency ?? $entry->from_currency ?? 'USD', 'size' => 'size-9'])
                            <div>
                                <span class="font-bold text-slate-900">{{ $entry->kindLabel() }}</span>
                                <span class="mt-0.5 block text-xs text-slate-600">{{ $entry->summary() }}</span>
                            </div>
                        </div>
                        <time class="text-xs font-medium text-slate-400" datetime="{{ $entry->created_at?->toAtomString() }}">{{ $entry->created_at?->format('M j, Y g:i A') }}</time>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-desk-page>
@endsection
