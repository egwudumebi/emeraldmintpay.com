@extends('layouts.app')

@section('title', 'Dashboard — Emerald Mint')

@section('content')
<x-desk-page title="Dashboard">
    @include('partials.desk.flash')

    @php
        $rawTotal = (float) str_replace(',', '', $dollarTotal);
        $accountCount = $dollarAccounts->count();
        $accountDescriptions = [
            'operating' => 'Primary settlement & conversions',
            'reserve' => 'Treasury buffer & vault',
            'payroll' => 'Scheduled team disbursements',
            'partner' => 'Reserved for partner bank clearing',
            'card' => 'Reserved for corporate card spend',
        ];
        $needsTransferPin = ! filled(auth()->user()?->getRawOriginal('transfer_pin'));
    @endphp

    @include('partials.desk.onboarding', ['identityStatus' => $identityStatus ?? null, 'hasPin' => ! $needsTransferPin, 'funded' => $rawTotal > 0])

    @if ($needsTransferPin)
        <section class="mb-6 rounded-3xl border border-desk-teal/35 bg-gradient-to-r from-emerald-50/90 via-white to-emerald-50/50 p-5 shadow-xs sm:p-6" data-dismissible aria-labelledby="setup-pin-heading">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300 shadow-xs">
                        @include('partials.desk.icon', ['name' => 'shield'])
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="setup-pin-heading" class="text-base font-bold text-slate-900">Set up your 4-digit transaction PIN</h2>
                            <span class="rounded-full bg-desk-teal/15 px-2.5 py-0.5 text-[11px] font-bold text-desk-teal">Recommended security step</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">Protect outbound wires, ACH transfers, and internal dollar moves with a dedicated 4-digit transaction PIN.</p>
                    </div>
                </div>
                <button type="button" data-dismiss class="inline-flex size-8 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-200/60 hover:text-slate-700" aria-label="Dismiss PIN setup prompt">
                    @include('partials.desk.icon', ['name' => 'close'])
                </button>
            </div>

            <form method="POST" action="{{ route('desk.security.update') }}" class="mt-4 flex flex-wrap items-end gap-5 border-t border-emerald-200/60 pt-4">
                @csrf
                <input type="hidden" name="kind" value="transfer">
                <x-pin-boxes name="pin" label="New transaction PIN" />
                <x-pin-boxes name="pin_confirmation" label="Confirm transaction PIN" />
                <button type="submit" class="inline-flex h-12 items-center justify-center rounded-full bg-desk-navy px-6 text-sm font-bold text-white shadow-xs transition hover:bg-desk-teal">
                    Save transaction PIN
                </button>
            </form>
        </section>
    @endif

    @if ($frozen || $applicationStatus === \App\ApplicationStatus::Pending || $incomingPayments > 0 || $incomingPurchases > 0 || $heldScreenings > 0 || $unreadAlerts > 0)
        <div class="mb-6 grid gap-3 lg:grid-cols-2" data-dismiss-group>
            @if ($frozen)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50/90 px-4 py-3 text-sm text-red-700 shadow-xs lg:col-span-2" data-dismissible>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600">
                            @include('partials.desk.icon', ['name' => 'lock'])
                        </span>
                        <p class="font-medium">This account is frozen. Conversions and dollar moves are paused.</p>
                    </div>
                    <button type="button" data-dismiss class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-red-500 transition hover:bg-red-100 hover:text-red-700" aria-label="Dismiss notification">
                        @include('partials.desk.icon', ['name' => 'close'])
                    </button>
                </div>
            @endif

            @if ($applicationStatus === \App\ApplicationStatus::Pending)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-amber-200/80 bg-amber-50/70 px-4 py-3 text-sm text-slate-700 shadow-xs" data-dismissible>
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                            @include('partials.desk.icon', ['name' => 'verify'])
                        </span>
                        <p>Your account application is waiting for staff review.</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <a href="{{ route('desk.identity') }}" class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700 shadow-2xs ring-1 ring-slate-200 transition hover:border-desk-teal hover:text-desk-teal">Verification</a>
                        <button type="button" data-dismiss class="inline-flex size-7 items-center justify-center rounded-full text-slate-400 transition hover:bg-amber-100/80 hover:text-slate-700" aria-label="Dismiss notification">
                            @include('partials.desk.icon', ['name' => 'close'])
                        </button>
                    </div>
                </div>
            @endif

            @if ($unreadAlerts > 0)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-desk-teal/25 bg-emerald-50/70 px-4 py-3 text-sm font-semibold text-emerald-900 shadow-xs transition hover:border-desk-teal hover:bg-emerald-50" data-dismissible>
                    <a href="{{ route('desk.alerts') }}" class="flex min-w-0 flex-1 items-center justify-between gap-3">
                        <span class="flex items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-desk-teal text-white">
                                @include('partials.desk.icon', ['name' => 'bell'])
                            </span>
                            <span>You have {{ $unreadAlerts }} unread {{ \Illuminate\Support\Str::plural('alert', $unreadAlerts) }}.</span>
                        </span>
                        <span class="shrink-0 text-xs font-bold text-desk-teal">View alerts →</span>
                    </a>
                    <button type="button" data-dismiss class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-emerald-700/70 transition hover:bg-emerald-100 hover:text-emerald-950" aria-label="Dismiss notification">
                        @include('partials.desk.icon', ['name' => 'close'])
                    </button>
                </div>
            @endif

            @if ($incomingPayments > 0)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-desk-teal/30 bg-desk-teal/10 px-4 py-3 text-sm font-semibold text-desk-navy transition hover:bg-desk-teal/15" data-dismissible>
                    <a href="{{ route('desk.payments') }}" class="flex min-w-0 flex-1 items-center justify-between gap-3">
                        <span class="flex items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-desk-navy text-white">
                                @include('partials.desk.icon', ['name' => 'wire'])
                            </span>
                            <span>A wire or ACH is waiting for a second person.</span>
                        </span>
                        <span class="shrink-0 text-xs font-bold text-desk-teal">Review →</span>
                    </a>
                    <button type="button" data-dismiss class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-slate-500 transition hover:bg-desk-teal/20 hover:text-desk-navy" aria-label="Dismiss notification">
                        @include('partials.desk.icon', ['name' => 'close'])
                    </button>
                </div>
            @endif

            @if ($incomingPurchases > 0)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-desk-teal/30 bg-desk-teal/10 px-4 py-3 text-sm font-semibold text-desk-navy transition hover:bg-desk-teal/15" data-dismissible>
                    <a href="{{ route('desk.cards') }}" class="flex min-w-0 flex-1 items-center justify-between gap-3">
                        <span class="flex items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-desk-navy text-white">
                                @include('partials.desk.icon', ['name' => 'card'])
                            </span>
                            <span>A card purchase is waiting for a second person.</span>
                        </span>
                        <span class="shrink-0 text-xs font-bold text-desk-teal">Review →</span>
                    </a>
                    <button type="button" data-dismiss class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-slate-500 transition hover:bg-desk-teal/20 hover:text-desk-navy" aria-label="Dismiss notification">
                        @include('partials.desk.icon', ['name' => 'close'])
                    </button>
                </div>
            @endif

            @if ($heldScreenings > 0)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-amber-300/60 bg-amber-50 px-4 py-3 text-sm font-semibold text-slate-900 transition hover:bg-amber-100/70" data-dismissible>
                    <a href="{{ route('desk.screening') }}" class="flex min-w-0 flex-1 items-center justify-between gap-3">
                        <span class="flex items-center gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white">
                                @include('partials.desk.icon', ['name' => 'shield'])
                            </span>
                            <span>A counterparty is held on the sanctions screening list.</span>
                        </span>
                        <span class="shrink-0 text-xs font-bold text-amber-800">Inspect →</span>
                    </a>
                    <button type="button" data-dismiss class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-amber-700 transition hover:bg-amber-200/60 hover:text-amber-950" aria-label="Dismiss notification">
                        @include('partials.desk.icon', ['name' => 'close'])
                    </button>
                </div>
            @endif
        </div>
    @endif

    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-desk-navy via-[#0f2544] to-[#0b3b36] p-5 text-white shadow-md sm:p-7" aria-labelledby="book-heading">
        <div class="pointer-events-none absolute -top-24 -right-24 size-80 rounded-full bg-desk-teal/15 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-28 left-1/3 size-72 rounded-full bg-emerald-400/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative grid gap-5 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] lg:items-center lg:gap-6">
            <div>
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    <h2 id="book-heading" class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold tracking-[0.15em] text-emerald-300 uppercase sm:px-3 sm:text-[11px]">
                        <span class="size-1.5 rounded-full bg-desk-teal"></span>
                        Your book
                    </h2>
                    @if (! empty($entityLabel))
                        <span class="rounded-full border border-white/10 bg-white/5 px-2.5 py-1 text-[11px] font-medium text-white/80 sm:px-3 sm:text-xs">{{ $entityLabel }}</span>
                    @endif
                    <span class="rounded-full bg-desk-teal/20 text-emerald-200 border border-desk-teal/30 px-2.5 py-1 text-[11px] font-semibold sm:px-3 sm:text-xs">
                        Live Account
                    </span>
                </div>

                <p class="mt-4 text-[11px] font-semibold tracking-[0.14em] text-white/60 uppercase sm:text-xs">Operating balance</p>
                <div class="mt-1 flex flex-wrap items-baseline gap-2.5 sm:gap-3">
                    <p class="text-3xl font-extrabold tracking-tight text-white tabular-nums sm:text-5xl">${{ $operatingBalance }}</p>
                    <span class="text-xs font-semibold text-emerald-300 sm:text-sm">USD</span>
                </div>
                <p class="mt-2 max-w-xl text-xs text-white/70 sm:mt-2.5 sm:text-sm">Total USD balance: ${{ $dollarTotal }} USD</p>

                <div class="mt-5 grid grid-cols-3 gap-2 sm:mt-6 sm:flex sm:flex-wrap sm:items-center sm:gap-3">
                    <a href="{{ route('desk.deposit') }}" class="inline-flex h-10 items-center justify-center rounded-full bg-desk-teal px-3 text-xs font-semibold whitespace-nowrap text-white shadow-sm transition hover:bg-[#17b889] sm:h-11 sm:px-5 sm:text-sm">+ Add Money</a>
                    <a href="{{ route('desk.activity') }}" class="inline-flex h-10 items-center justify-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 text-xs font-semibold whitespace-nowrap text-white backdrop-blur transition hover:bg-white/15 sm:h-11 sm:gap-2 sm:px-5 sm:text-sm">
                        @include('partials.desk.icon', ['name' => 'transactions'])
                        History
                    </a>
                    <a href="{{ route('desk.statements') }}" class="inline-flex h-10 items-center justify-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3 text-xs font-semibold whitespace-nowrap text-white/85 transition hover:bg-white/10 hover:text-white sm:h-11 sm:gap-2 sm:px-5 sm:text-sm">
                        @include('partials.desk.icon', ['name' => 'statement'])
                        Statement
                    </a>
                </div>
            </div>

            <div class="rounded-2xl border border-white/12 bg-white/[0.07] p-3.5 backdrop-blur-md sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold tracking-[0.16em] text-white/65 uppercase">Quick actions</p>
                    <a href="{{ route('desk.services') }}" class="text-[11px] font-semibold text-emerald-300 transition hover:text-white">All services →</a>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-2.5">
                    <a href="{{ route('desk.deposit') }}" class="group flex items-center gap-3 rounded-2xl border border-desk-teal/35 bg-desk-teal/15 p-3 text-left transition hover:border-desk-teal hover:bg-desk-teal/25">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-desk-teal text-white shadow-xs transition group-hover:scale-105">
                            @include('partials.desk.icon', ['name' => 'add'])
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-xs font-bold text-white sm:text-sm">Top Up</span>
                            <span class="block truncate text-[11px] text-emerald-200/80">Add USD</span>
                        </span>
                    </a>

                    <a href="{{ route('desk.payments') }}" class="group flex items-center gap-3 rounded-2xl border border-white/10 bg-white/6 p-3 text-left transition hover:border-desk-teal/50 hover:bg-white/12">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/12 text-emerald-300 transition group-hover:bg-desk-teal group-hover:text-white">
                            @include('partials.desk.icon', ['name' => 'transfer'])
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-xs font-bold text-white sm:text-sm">Transfer</span>
                            <span class="block truncate text-[11px] text-white/60">Wire & ACH</span>
                        </span>
                    </a>

                    <a href="{{ route('desk.cards') }}" class="group flex items-center gap-3 rounded-2xl border border-white/10 bg-white/6 p-3 text-left transition hover:border-desk-teal/50 hover:bg-white/12">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/12 text-emerald-300 transition group-hover:bg-desk-teal group-hover:text-white">
                            @include('partials.desk.icon', ['name' => 'card'])
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-xs font-bold text-white sm:text-sm">Cards</span>
                            <span class="block truncate text-[11px] text-white/60">Virtual spend</span>
                        </span>
                    </a>

                    <a href="{{ route('desk.services') }}" class="group flex items-center gap-3 rounded-2xl border border-white/10 bg-white/6 p-3 text-left transition hover:border-desk-teal/50 hover:bg-white/12">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/12 text-emerald-300 transition group-hover:bg-desk-teal group-hover:text-white">
                            @include('partials.desk.icon', ['name' => 'grid'])
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-xs font-bold text-white sm:text-sm">Others</span>
                            <span class="block truncate text-[11px] text-white/60">More tools</span>
                        </span>
                    </a>
                </div>

                <div class="mt-3.5 grid grid-cols-3 gap-2 border-t border-white/10 pt-3.5 text-xs">
                    @foreach ($custody as $holding)
                        <div class="rounded-xl border border-white/6 bg-black/25 px-2.5 py-2 sm:px-3">
                            <p class="text-[10px] font-bold tracking-wider text-white/55 uppercase">{{ $holding->currency }}</p>
                            <p class="mt-0.5 truncate font-bold tabular-nums text-white">{{ $holding->formattedAmount() }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="mt-6" aria-labelledby="dollar-accounts-heading">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <h2 id="dollar-accounts-heading" class="text-xs font-bold tracking-[0.14em] text-slate-500 uppercase">Dollar accounts</h2>
                <span class="rounded-full bg-slate-200/70 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">{{ $accountCount }} {{ \Illuminate\Support\Str::plural('bucket', $accountCount) }}</span>
            </div>
            <span class="text-xs font-semibold text-slate-600 tabular-nums">Book total ${{ $dollarTotal }} USD</span>
        </div>

        <div @class([
            'grid gap-4',
            'sm:grid-cols-3' => $accountCount === 3,
            'sm:grid-cols-2 xl:grid-cols-4' => $accountCount !== 3,
        ])>
            @foreach ($dollarAccounts as $index => $account)
                @php
                    $share = $rawTotal > 0 ? min(100, round(((float) $account->amount / $rawTotal) * 100)) : 0;
                    $bucketKey = (string) $account->bucket;
                @endphp
                <article @class([
                    'relative overflow-hidden rounded-2xl border p-5 transition',
                    'border-desk-navy bg-desk-navy text-white shadow-sm' => $index === 0,
                    'border-slate-200/90 bg-white text-slate-900 shadow-xs hover:border-slate-300' => $index !== 0,
                ])>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p @class([
                                'text-xs font-bold uppercase tracking-[0.14em]',
                                'text-emerald-300' => $index === 0,
                                'text-slate-500' => $index !== 0,
                            ])>{{ $account->accountName() }}</p>
                            <p @class([
                                'mt-0.5 text-xs',
                                'text-white/60' => $index === 0,
                                'text-slate-400' => $index !== 0,
                            ])>{{ $accountDescriptions[$bucketKey] ?? 'Dedicated USD sub-account' }}</p>
                        </div>
                        <span @class([
                            'inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold tabular-nums',
                            'bg-white/10 text-white' => $index === 0,
                            'bg-slate-100 text-slate-600' => $index !== 0,
                        ])>{{ $share }}%</span>
                    </div>

                    <div class="mt-4 flex items-baseline gap-1.5">
                        <span @class(['text-lg font-bold', 'text-white/60' => $index === 0, 'text-slate-400' => $index !== 0])>$</span>
                        <p class="text-2xl font-extrabold tracking-tight tabular-nums">{{ $account->formattedAmount() }}</p>
                        <span @class(['ml-1 text-xs font-semibold', 'text-white/55' => $index === 0, 'text-slate-400' => $index !== 0])>USD</span>
                    </div>

                    <div @class([
                        'mt-4 h-1.5 w-full overflow-hidden rounded-full',
                        'bg-white/10' => $index === 0,
                        'bg-slate-100' => $index !== 0,
                    ])>
                        <div
                            class="h-full rounded-full bg-desk-teal transition-all"
                            style="width: {{ max($share, 4) }}%"
                        ></div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
        <div class="space-y-6">
            <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
                @php
                    $bucketBalances = $dollarAccounts->keyBy('bucket');
                @endphp
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300 shadow-xs">
                            @include('partials.desk.icon', ['name' => 'exchange'])
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900">Move dollars</h2>
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-desk-teal ring-1 ring-emerald-200/80">Instant book transfer</span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">Transfers between your internal USD buckets. Moves of {{ $approvalThreshold }} USD or more wait for a second person.</p>
                        </div>
                    </div>
                    <a href="{{ route('desk.payments') }}" class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-desk-navy transition hover:border-desk-teal hover:bg-white hover:text-desk-teal">
                        External wire / ACH →
                    </a>
                </div>

                <form method="POST" action="{{ route('desk.transfer') }}" class="mt-5 space-y-4" data-move-form>
                    @csrf
                    <div class="relative grid gap-2.5 sm:grid-cols-[1fr_auto_1fr] sm:items-center">
                        <label class="block rounded-2xl border border-slate-200/90 bg-slate-50/70 p-3.5 transition focus-within:border-desk-teal focus-within:bg-white focus-within:ring-4 focus-within:ring-desk-teal/12">
                            <span class="flex items-center justify-between text-[11px] font-bold tracking-[0.12em] text-slate-400 uppercase">
                                <span>From account</span>
                                <span class="text-emerald-600">Debit</span>
                            </span>
                            <select name="from" data-move-from class="mt-1.5 w-full bg-transparent text-sm font-bold text-slate-900 outline-none">
                                @foreach ($accounts as $account)
                                    @php
                                        $bal = $bucketBalances->get($account->value)?->formattedAmount();
                                    @endphp
                                    <option value="{{ $account->value }}" @selected(old('from', 'operating') === $account->value)>
                                        {{ $account->label() }}{{ $bal ? ' — $'.$bal : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <div class="flex justify-center sm:pt-1">
                            <button
                                type="button"
                                data-swap-accounts
                                class="inline-flex size-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-2xs transition hover:border-desk-teal hover:bg-emerald-50 hover:text-desk-teal active:scale-95"
                                aria-label="Swap accounts"
                                title="Swap From and To accounts"
                            >
                                @include('partials.desk.icon', ['name' => 'exchange'])
                            </button>
                        </div>

                        <label class="block rounded-2xl border border-slate-200/90 bg-slate-50/70 p-3.5 transition focus-within:border-desk-teal focus-within:bg-white focus-within:ring-4 focus-within:ring-desk-teal/12">
                            <span class="flex items-center justify-between text-[11px] font-bold tracking-[0.12em] text-slate-400 uppercase">
                                <span>To account</span>
                                <span class="text-desk-navy">Credit</span>
                            </span>
                            <select name="to" data-move-to class="mt-1.5 w-full bg-transparent text-sm font-bold text-slate-900 outline-none">
                                @foreach ($accounts as $account)
                                    @php
                                        $bal = $bucketBalances->get($account->value)?->formattedAmount();
                                    @endphp
                                    <option value="{{ $account->value }}" @selected(old('to', 'reserve') === $account->value)>
                                        {{ $account->label() }}{{ $bal ? ' — $'.$bal : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="rounded-2xl border border-slate-200/90 bg-slate-50/70 p-3.5 transition focus-within:border-desk-teal focus-within:bg-white focus-within:ring-4 focus-within:ring-desk-teal/12">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="move-amount-input" class="text-[11px] font-bold tracking-[0.12em] text-slate-400 uppercase">Amount (USD)</label>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach (['500.00' => '$500', '1000.00' => '$1,000', '2500.00' => '$2,500', '5000.00' => '$5,000'] as $rawVal => $chipLabel)
                                    <button
                                        type="button"
                                        data-quick-amount="{{ $rawVal }}"
                                        class="rounded-full border border-slate-200/90 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 transition hover:border-desk-teal hover:bg-emerald-50 hover:text-desk-teal"
                                    >{{ $chipLabel }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-2.5 flex flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="flex flex-1 items-baseline gap-2 rounded-xl border border-slate-200/80 bg-white px-3.5 py-2.5">
                                <span class="text-lg font-extrabold text-slate-400">$</span>
                                <input
                                    id="move-amount-input"
                                    name="amount"
                                    data-move-amount
                                    value="{{ old('amount') }}"
                                    inputmode="decimal"
                                    placeholder="0.00"
                                    class="w-full bg-transparent text-xl font-extrabold tracking-tight text-slate-900 tabular-nums outline-none placeholder:font-semibold placeholder:text-slate-300"
                                >
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-500">USD</span>
                            </div>

                            <button type="submit" class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-desk-navy px-6 text-sm font-bold text-white shadow-xs transition hover:bg-desk-teal">
                                <span>Move</span>
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5-5 5 5-5 5" />
                                </svg>
                            </button>
                        </div>
                        @if (auth()->user()?->hasTransferPin())
                            <div class="mt-3 flex items-center gap-3">
                                <label class="text-xs font-bold text-slate-600 uppercase tracking-wider" for="move-pin-input">Transaction PIN</label>
                                <input
                                    id="move-pin-input"
                                    type="password"
                                    name="transaction_pin"
                                    inputmode="numeric"
                                    maxlength="4"
                                    pattern="[0-9]{4}"
                                    placeholder="••••"
                                    autocomplete="off"
                                    class="h-10 w-28 rounded-xl border bg-white px-3 text-center font-mono text-sm font-bold tracking-[0.35em] text-slate-900 outline-none focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('transaction_pin') ? 'border-red-400' : 'border-slate-200/90' }}"
                                >
                            </div>
                        @endif
                    </div>
                </form>
            </section>

            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs" aria-labelledby="sample-heading">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span @class([
                            'inline-flex size-8 items-center justify-center rounded-xl',
                            'bg-desk-teal text-white' => $liveCleared,
                            'bg-slate-100 text-slate-700' => ! $liveCleared,
                        ])>
                            @include('partials.desk.icon', ['name' => 'verify'])
                        </span>
                        <div>
                            <h2 id="sample-heading" class="text-base font-bold text-slate-900">Account clearance</h2>
                            <p class="text-xs text-slate-500">Verification &amp; operational readiness</p>
                        </div>
                    </div>
                    <span @class([
                        'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $liveCleared,
                        'bg-amber-50 text-amber-800 ring-1 ring-amber-200' => ! $liveCleared,
                    ])>
                        <span @class(['size-1.5 rounded-full', 'bg-emerald-500' => $liveCleared, 'bg-amber-500' => ! $liveCleared])></span>
                        {{ $liveCleared ? 'Live' : 'Pending clearance' }}
                    </span>
                </div>

                <div class="mt-4 grid gap-2.5 sm:grid-cols-3">
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-500">1. Agreements</span>
                            <span class="font-bold text-emerald-600">Accepted</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">Current legal pack signed</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-500">2. Application</span>
                            <span @class([
                                'font-bold',
                                'text-emerald-600' => $applicationStatus === \App\ApplicationStatus::Approved,
                                'text-amber-600' => $applicationStatus !== \App\ApplicationStatus::Approved,
                            ])>{{ $applicationStatus?->label() ?? 'Pending' }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">Staff account review</p>
                    </div>
                    <a href="{{ route('desk.identity') }}" class="rounded-2xl border border-slate-100 bg-slate-50/70 p-3 transition hover:border-desk-teal/40 hover:bg-white">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-500">3. Verification</span>
                            <span @class([
                                'font-bold',
                                'text-emerald-600' => ($identityStatus ?? null) === \App\IdentityStatus::Accepted,
                                'text-desk-teal' => ($identityStatus ?? null) !== \App\IdentityStatus::Accepted,
                            ])>{{ ($identityStatus ?? null)?->label() ?? 'Submit →' }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600">Questionnaire review</p>
                    </a>
                </div>

                @if ($liveCleared)
                    <p class="mt-4 rounded-2xl bg-emerald-50/70 px-4 py-3 text-sm text-slate-700">Your account is cleared for full live operations, including external wires, ACH, and corporate card issuance.</p>
                @elseif ($sampleGate)
                    <p class="mt-4 rounded-2xl bg-slate-50 px-4 py-3 text-sm text-slate-600">{{ $sampleGate }}</p>
                @else
                    <p class="mt-4 rounded-2xl bg-emerald-50/70 px-4 py-3 text-sm text-slate-700">Your identity verification and account application are approved. Activate live operations below.</p>
                @endif

                @if (! $liveCleared && $sampleGate === null)
                    <form method="POST" action="{{ route('desk.live') }}" class="mt-4">
                        @csrf
                        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-full bg-desk-teal px-5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#17b889]">Activate live account</button>
                    </form>
                @endif
                @error('live')
                    <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </section>

            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">All services</h2>
                        <p class="text-xs text-slate-500">Direct shortcuts across your book</p>
                    </div>
                    <a href="{{ route('desk.services') }}" class="text-sm font-semibold text-desk-teal hover:underline">View all</a>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ([
                        ['Wires and ACH', route('desk.payments'), 'wire'],
                        ['Buy Crypto', route('convert'), 'exchange'],
                        ['Yield', route('desk.yield'), 'yield'],
                        ['Alerts', route('desk.alerts'), 'bell'],
                        ['Agreements', route('desk.agreements'), 'check'],
                        ['Support', route('desk.support'), 'support'],
                    ] as [$label, $href, $icon])
                        <a href="{{ $href }}" class="group flex flex-col items-center gap-2.5 rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 text-center text-xs font-semibold text-slate-700 transition hover:border-desk-teal/40 hover:bg-white hover:shadow-xs">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-desk-navy text-white transition group-hover:bg-desk-teal">
                                @include('partials.desk.icon', ['name' => $icon])
                            </span>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">My Cards</h2>
                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold tracking-wider text-slate-600 uppercase">Visa &amp; Mastercard</span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">Virtual commercial cards linked to USD buckets</p>
                    </div>
                    <a href="{{ route('desk.cards') }}" class="text-sm font-semibold text-desk-teal hover:underline">Manage</a>
                </div>

                @if ($previewCard)
                    <div class="mt-4 flex flex-col items-center sm:items-start">
                        @include('partials.desk.bank-card', [
                            'network' => $previewCard->network ?: 'visa',
                            'mask' => $previewCard->mask(),
                            'last4' => $previewCard->last4,
                            'label' => $previewCard->label,
                            'status' => $previewCard->status->label(),
                            'subtitle' => $previewCard->accountLabel().' · Available limit',
                            'amount' => '$'.$previewCard->formattedRemaining().' USD',
                        ])
                    </div>
                @else
                    <div class="mt-4 flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-8 text-center">
                        <span class="inline-flex size-10 items-center justify-center rounded-full bg-slate-200/70 text-slate-500">
                            @include('partials.desk.icon', ['name' => 'card'])
                        </span>
                        <p class="mt-3 text-sm font-semibold text-slate-700">No cards issued yet.</p>
                        <p class="mt-1 text-xs text-slate-500">Apply for a corporate Visa or Mastercard funded via crypto transfer.</p>
                        <a href="{{ route('desk.cards') }}" class="mt-4 inline-flex h-9 items-center justify-center rounded-full bg-desk-navy px-4 text-xs font-semibold text-white shadow-xs transition hover:bg-desk-teal">
                            Apply / Manage Cards
                        </a>
                    </div>
                @endif
            </section>

            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Recent transactions</h2>
                        <p class="text-xs text-slate-500">Latest settled ledger entries</p>
                    </div>
                    <a href="{{ route('desk.activity') }}" class="text-sm font-semibold text-desk-teal hover:underline">View all</a>
                </div>
                @if ($entries->isEmpty())
                    <div class="mt-4 flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-8 text-center">
                        <span class="inline-flex size-10 items-center justify-center rounded-full bg-slate-200/70 text-slate-500">
                            @include('partials.desk.icon', ['name' => 'transactions'])
                        </span>
                        <p class="mt-3 text-sm font-medium text-slate-600">No activity yet.</p>
                        <p class="mt-1 text-xs text-slate-400">Move dollars between buckets or execute a conversion to record ledger lines.</p>
                    </div>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($entries as $entry)
                            <li class="flex items-start justify-between gap-3 py-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                                        @include('partials.desk.icon', ['name' => 'exchange'])
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900">{{ $entry->kindLabel() }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $entry->summary() }}</p>
                                    </div>
                                </div>
                                <time class="shrink-0 text-[11px] font-medium text-slate-400" datetime="{{ $entry->created_at?->toAtomString() }}">{{ $entry->created_at?->format('M j') }}</time>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>

    @if ($outgoingApprovals->isNotEmpty() || $incomingApprovals->isNotEmpty())
        <section class="mt-6 space-y-3">
            <h2 class="text-base font-bold text-slate-900">Approvals</h2>
            @foreach ($outgoingApprovals as $approval)
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs font-semibold tracking-[0.14em] text-slate-400 uppercase">Waiting for a second person</p>
                    <p class="mt-2 text-sm text-slate-800">{{ $approval->summary() }}</p>
                    <form method="POST" action="{{ route('desk.approvals.decline', $approval) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full border border-slate-200 px-4 text-sm font-semibold text-slate-700">Cancel</button>
                    </form>
                </article>
            @endforeach
            @foreach ($incomingApprovals as $approval)
                <article class="rounded-2xl border border-desk-teal/30 bg-desk-teal/5 p-4">
                    <p class="text-xs font-semibold tracking-[0.14em] text-desk-teal uppercase">Needs your approval</p>
                    <p class="mt-2 text-sm text-slate-800">{{ $approval->requester?->name }} requested {{ $approval->summary() }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('desk.approvals.approve', $approval) }}">
                            @csrf
                            <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full bg-desk-teal px-4 text-sm font-semibold text-white">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('desk.approvals.decline', $approval) }}">
                            @csrf
                            <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full border border-slate-200 px-4 text-sm font-semibold text-slate-700">Decline</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    <section class="mt-6 grid gap-6 lg:grid-cols-2">
        @php
            $currencyNames = [
                'BTC' => 'Bitcoin',
                'ETH' => 'Ethereum',
                'USDC' => 'USD Coin',
                'EUR' => 'Euro',
                'GBP' => 'British Pound',
                'USD' => 'US Dollar',
            ];
        @endphp
        <article class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Markets &amp; Insights</h2>
                    <p class="text-xs text-slate-500">Reference institutional USD conversion rates</p>
                </div>
                <a href="{{ route('convert') }}" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-desk-teal ring-1 ring-emerald-200/70 transition hover:bg-desk-teal hover:text-white">
                    Conversion desk →
                </a>
            </div>
            <ul class="mt-4 grid gap-2.5">
                @foreach ($markets as $market)
                    @php
                        $code = strtoupper((string) $market['currency']);
                        $fullName = $currencyNames[$code] ?? $code;
                    @endphp
                    <li class="flex items-center justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 px-3.5 py-3 transition hover:border-slate-200 hover:bg-white">
                        <div class="flex min-w-0 items-center gap-3">
                            @include('partials.desk.currency-logo', ['currency' => $code, 'size' => 'size-10'])
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <p class="truncate text-sm font-bold text-slate-900">{{ $fullName }}</p>
                                    <span class="rounded-md bg-slate-200/75 px-1.5 py-0.5 text-[10px] font-bold text-slate-600">{{ $code }}/USD</span>
                                </div>
                                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500">
                                    <span @class([
                                        'size-1.5 rounded-full',
                                        'bg-emerald-500' => $market['source'] === 'coinbase',
                                        'bg-slate-400' => $market['source'] !== 'coinbase',
                                    ])></span>
                                    {{ $market['source'] === 'coinbase' ? 'Live desk feed' : 'Reference desk book' }}
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-extrabold tabular-nums text-slate-900">${{ rtrim(rtrim(number_format($market['rate'], 8, '.', ','), '0'), '.') }}</p>
                            <p class="text-[11px] font-medium text-emerald-600">1 {{ $code }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </article>

        <article class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-bold text-slate-900">Custody</h2>
                <a href="{{ route('desk.yield') }}" class="text-xs font-semibold text-desk-teal hover:underline">Preview yield →</a>
            </div>
            <p class="mt-2 text-sm text-slate-500">{{ \App\CustodyPartner::notice() }}</p>
            <ul class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach ($custody as $holding)
                    <li class="rounded-2xl border border-slate-100 bg-desk-canvas p-3.5">
                        <div class="flex items-center gap-2.5">
                            @include('partials.desk.currency-logo', ['currency' => $holding->currency, 'size' => 'size-8'])
                            <div>
                                <p class="text-xs font-bold text-slate-700 uppercase">{{ $holding->currency }}</p>
                                <p class="text-[11px] text-slate-400">{{ $currencyNames[$holding->currency] ?? 'Digital asset' }}</p>
                            </div>
                        </div>
                        <p class="mt-3 text-lg font-extrabold tabular-nums text-slate-900">{{ $holding->formattedAmount() }}</p>
                    </li>
                @endforeach
            </ul>
            @if ($holdings->isNotEmpty())
                <h3 class="mt-5 text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Spot currencies</h3>
                <ul class="mt-2.5 grid gap-3 sm:grid-cols-2">
                    @foreach ($holdings as $holding)
                        <li class="flex items-center justify-between rounded-2xl border border-slate-100 bg-desk-canvas px-4 py-3">
                            <span class="flex items-center gap-2.5">
                                @include('partials.desk.currency-logo', ['currency' => $holding->currency, 'size' => 'size-8'])
                                <span class="text-xs font-bold text-slate-700 uppercase">{{ $holding->currency }}</span>
                            </span>
                            <span class="text-base font-extrabold tabular-nums text-slate-900">{{ $holding->formattedAmount() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>
    </section>
</x-desk-page>
@endsection
