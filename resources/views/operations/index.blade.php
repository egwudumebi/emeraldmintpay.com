@extends('layouts.app')

@section('title', 'Platform Operations & Administration — Emerald Mint')

@section('content')
<x-desk-page title="Platform Administration" lede="Executive administrative desk for account approvals, KYC biometric compliance, sanctions clearance, and immutable ledger governance.">
    @include('partials.desk.flash')

    <div class="space-y-8">
        {{-- High-Level Executive Banner --}}
        <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-sm">
            <div class="relative overflow-hidden bg-gradient-to-br from-desk-navy via-[#0d2a33] to-[#081f23] p-6 text-white sm:p-8">
                <div class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full bg-emerald-400/15 blur-3xl"></div>
                <div class="relative flex flex-wrap items-center justify-between gap-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-3 py-1 text-[11px] font-bold tracking-[0.14em] text-emerald-300 uppercase ring-1 ring-emerald-400/30">
                                <span class="size-1.5 rounded-full bg-emerald-400"></span>
                                Platform Management Console
                            </span>
                            <span class="rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15">
                                Authority: {{ auth()->user()?->staff_role?->label() ?? 'Administrator' }}
                            </span>
                        </div>
                        <h2 class="mt-3 text-2xl font-black tracking-tight text-white sm:text-3xl">
                            Emerald Mint Core Banking Operations
                        </h2>
                        <p class="mt-2 max-w-xl text-xs leading-relaxed text-slate-300 sm:text-sm">
                            Real-time platform aggregates, custody reserves, user book governance, manual crediting, and ledger integrity.
                        </p>
                    </div>

                    {{-- Primary Operational KPI Ribbon --}}
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-3.5">
                        <div class="rounded-2xl bg-white/10 p-3.5 ring-1 ring-white/15 backdrop-blur-xs text-center">
                            <p class="text-[10px] font-bold tracking-wider text-slate-300 uppercase">Pending Apps</p>
                            <p class="mt-1 font-mono text-2xl font-black text-amber-300">{{ $applications->count() }}</p>
                        </div>
                        <div class="rounded-2xl bg-white/10 p-3.5 ring-1 ring-white/15 backdrop-blur-xs text-center">
                            <p class="text-[10px] font-bold tracking-wider text-slate-300 uppercase">KYC Reviews</p>
                            <p class="mt-1 font-mono text-2xl font-black text-sky-300">{{ $identityChecks->count() }}</p>
                        </div>
                        <div class="rounded-2xl bg-white/10 p-3.5 ring-1 ring-white/15 backdrop-blur-xs text-center">
                            <p class="text-[10px] font-bold tracking-wider text-slate-300 uppercase">Sanctions Holds</p>
                            <p class="mt-1 font-mono text-2xl font-black text-rose-300">{{ $screenings->count() }}</p>
                        </div>
                        <div class="rounded-2xl bg-white/10 p-3.5 ring-1 ring-white/15 backdrop-blur-xs text-center">
                            <p class="text-[10px] font-bold tracking-wider text-slate-300 uppercase">Crypto Deposits</p>
                            <p class="mt-1 font-mono text-2xl font-black text-emerald-300">{{ $pendingDeposits->count() }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Platform Aggregates Ribbon (With Direct Page Links) --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {{-- Transactions Aggregate Card --}}
            <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs transition hover:border-slate-300">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Total Transactions</p>
                    <span class="rounded-md bg-emerald-50 px-2 py-0.5 font-mono text-[11px] font-bold text-emerald-700">Gross</span>
                </div>
                <p class="mt-3 font-mono text-2xl font-black text-slate-900">${{ number_format($totalVolumeUsd, 2) }}</p>
                <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                    <span>{{ number_format($totalTransactions) }} ledger entries</span>
                    <a href="{{ route('operations.transactions') }}" class="font-bold text-desk-teal hover:underline">View page →</a>
                </div>
            </div>

            {{-- Crypto Custody Reserves Card --}}
            <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs transition hover:border-slate-300">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Crypto Reserves</p>
                    <span class="rounded-md bg-sky-50 px-2 py-0.5 font-mono text-[11px] font-bold text-sky-700">Custody</span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <p class="font-mono text-xl font-black text-slate-900">{{ number_format((float) ($cryptoTotals['BTC'] ?? 0), 4) }} <span class="text-xs font-bold text-slate-500">BTC</span></p>
                    <span class="text-slate-300">·</span>
                    <p class="font-mono text-sm font-bold text-slate-700">{{ number_format((float) ($cryptoTotals['ETH'] ?? 0), 2) }} <span class="text-xs font-normal text-slate-400">ETH</span></p>
                </div>
                <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                    <span>${{ number_format((float) ($cryptoTotals['USDC'] ?? 0), 2) }} USDC</span>
                    <a href="{{ route('operations.cryptos') }}" class="font-bold text-desk-teal hover:underline">View pools →</a>
                </div>
            </div>

            {{-- User Management Aggregate Card --}}
            <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs transition hover:border-slate-300">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">User Accounts</p>
                    <span class="rounded-md bg-purple-50 px-2 py-0.5 font-mono text-[11px] font-bold text-purple-700">{{ $totalClients }} Clients</span>
                </div>
                <p class="mt-3 font-mono text-2xl font-black text-slate-900">{{ $totalUsers }} <span class="text-xs font-bold text-slate-400">Total</span></p>
                <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                    <span>{{ $totalFrozen }} frozen / {{ $totalUsers - $totalFrozen }} active</span>
                    <a href="{{ route('operations.users') }}" class="font-bold text-desk-teal hover:underline">Manage users →</a>
                </div>
            </div>

            {{-- Operations Quick Actions Card --}}
            <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs transition hover:border-slate-300">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Management Tools</p>
                    <span class="size-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <a href="{{ route('operations.credit') }}" class="inline-flex h-9 flex-1 items-center justify-center rounded-xl bg-desk-teal px-3 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                        + Manual Credit
                    </a>
                    <a href="{{ route('operations.fees') }}" class="inline-flex h-9 items-center justify-center rounded-xl border border-slate-200 px-3 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                        Fees
                    </a>
                </div>
                <p class="mt-2 text-[11px] text-slate-400">Instant book credits &amp; fee configs</p>
            </div>
        </div>

        {{-- Pending Crypto Deposits Queue Card --}}
        <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7" aria-labelledby="deposits-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                        @include('partials.desk.icon', ['name' => 'coins', 'class' => 'size-4'])
                    </span>
                    <div>
                        <h2 id="deposits-heading" class="text-base font-extrabold text-slate-900">Pending Crypto Deposits (Treasury Pool)</h2>
                        <p class="text-xs text-slate-500">User transfers into treasury addresses waiting for on-chain receipt verification</p>
                    </div>
                </div>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-800 ring-1 ring-emerald-200">
                    {{ $pendingDeposits->count() }} awaiting clearance
                </span>
            </div>

            @if ($pendingDeposits->isEmpty())
                <div class="py-12 text-center">
                    <span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                        @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-5'])
                    </span>
                    <p class="mt-2 text-sm font-semibold text-slate-700">No crypto deposits are waiting.</p>
                    <p class="mt-0.5 text-xs text-slate-400">New user transfers submitted with TXID will appear here immediately for credit.</p>
                </div>
            @else
                <ul class="mt-5 space-y-4">
                    @foreach ($pendingDeposits as $deposit)
                        <li class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:border-slate-300 hover:bg-white">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-base font-black text-slate-900">{{ $deposit->formattedAmount() }}</span>
                                        <span class="rounded-md bg-desk-navy px-2 py-0.5 text-[10px] font-bold text-emerald-300 uppercase">{{ $deposit->currency }}</span>
                                        <span class="rounded-md bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700">{{ $deposit->network }}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">
                                        User: <strong class="text-slate-900">{{ $deposit->holder?->name }}</strong> ({{ $deposit->holder?->email }}) · Target: <span class="font-bold text-emerald-700">{{ $deposit->accountLabel() }}</span>
                                    </p>
                                    <time class="mt-1 block text-[11px] text-slate-400">Submitted {{ $deposit->created_at?->diffForHumans() }}</time>
                                </div>

                                <div class="text-right">
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold text-amber-800 uppercase">
                                        Pending Receipt Check
                                    </span>
                                </div>
                            </div>

                            <div class="mt-3 grid gap-2 rounded-xl bg-white p-3 text-xs ring-1 ring-slate-200/80">
                                <div class="flex flex-wrap items-center justify-between gap-1">
                                    <span class="text-slate-500">Assigned Treasury Address:</span>
                                    <span class="font-mono font-bold text-slate-800 break-all">{{ $deposit->assigned_address }}</span>
                                </div>
                                @if ($deposit->txid)
                                    <div class="flex flex-wrap items-center justify-between gap-1 border-t border-slate-100 pt-1.5">
                                        <span class="text-slate-500">Submitted TXID:</span>
                                        <span class="font-mono font-bold text-slate-900 break-all">{{ $deposit->txid }}</span>
                                        @if ($deposit->explorerUrl())
                                            <a href="{{ $deposit->explorerUrl() }}" target="_blank" class="font-bold text-desk-teal hover:underline ml-auto">
                                                Check on Block Explorer ↗
                                            </a>
                                        @endif
                                    </div>
                                @endif
                                @if ((float) $deposit->fee_amount > 0)
                                    <div class="flex items-center justify-between border-t border-slate-100 pt-1.5 text-slate-500">
                                        <span>Network Fee Deducted:</span>
                                        <span class="font-mono font-bold text-slate-700">{{ $deposit->fee_amount }} {{ $deposit->currency }}</span>
                                    </div>
                                @endif
                            </div>

                            @if ($canOperate)
                                <div class="mt-4 flex flex-wrap items-center gap-2.5 border-t border-slate-100 pt-3">
                                    <form method="POST" action="{{ route('operations.deposits.approve', $deposit) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                                            ✓ Transfer Received — Credit Asset
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('operations.deposits.decline', $deposit) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <input name="note" placeholder="Decline reason (e.g. invalid hash)" class="h-9 w-52 rounded-xl border border-slate-200 bg-white px-3 text-xs text-slate-900 outline-none focus:border-red-400">
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-bold text-red-700 transition hover:bg-red-100">
                                            Decline
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Pending Card Applications Queue Card (Crypto Fee Paid) --}}
        <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7" aria-labelledby="card-applications-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                        @include('partials.desk.icon', ['name' => 'card', 'class' => 'size-4'])
                    </span>
                    <div>
                        <h2 id="card-applications-heading" class="text-base font-extrabold text-slate-900">Pending Card Applications (Crypto Fee Paid)</h2>
                        <p class="text-xs text-slate-500">Corporate &amp; executive card requests funded via custodial crypto transfer</p>
                    </div>
                </div>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-800 ring-1 ring-emerald-200">
                    {{ $pendingCardApplications->count() }} awaiting issuance
                </span>
            </div>

            @if ($pendingCardApplications->isEmpty())
                <div class="py-12 text-center">
                    <span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                        @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-5'])
                    </span>
                    <p class="mt-2 text-sm font-semibold text-slate-700">No card applications are waiting.</p>
                    <p class="mt-0.5 text-xs text-slate-400">Applications submitted with crypto fee and TXID will appear here for 1-click issuance.</p>
                </div>
            @else
                <ul class="mt-5 space-y-4">
                    @foreach ($pendingCardApplications as $app)
                        <li class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:border-slate-300 hover:bg-white">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-base font-black text-slate-900">{{ $app->card_tier }}</span>
                                        <span class="rounded-md bg-desk-navy px-2 py-0.5 text-[10px] font-bold text-emerald-300 uppercase">{{ $app->network }}</span>
                                        <span class="rounded-md bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700">{{ $app->card_type }}</span>
                                        <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">${{ number_format((float) $app->spend_limit, 2) }} Limit</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Card Label: <strong class="text-slate-900">{{ $app->label }}</strong> · Applicant: <strong class="text-slate-900">{{ $app->holder?->name }}</strong> ({{ $app->holder?->email }}) · Target Account: <span class="font-bold text-emerald-700">{{ $app->accountLabel() }}</span>
                                    </p>
                                    <time class="mt-1 block text-[11px] text-slate-400">Submitted {{ $app->created_at?->diffForHumans() }}</time>
                                </div>
                                <div class="text-right">
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold text-amber-800 uppercase">
                                        Fee Payment Pending Verification
                                    </span>
                                </div>
                            </div>

                            <div class="mt-3 grid gap-2 rounded-xl bg-white p-3 text-xs ring-1 ring-slate-200/80">
                                <div class="flex flex-wrap items-center justify-between gap-1">
                                    <span class="text-slate-500">Issuance Fee Paid:</span>
                                    <span class="font-mono font-bold text-slate-900">{{ $app->formattedAmount() }}</span>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-1 border-t border-slate-100 pt-1.5">
                                    <span class="text-slate-500">Assigned Treasury Address:</span>
                                    <span class="font-mono font-bold text-slate-800 break-all">{{ $app->assigned_address }}</span>
                                </div>
                                @if ($app->txid)
                                    <div class="flex flex-wrap items-center justify-between gap-1 border-t border-slate-100 pt-1.5">
                                        <span class="text-slate-500">Blockchain TXID:</span>
                                        <span class="font-mono font-bold text-slate-900 break-all">{{ $app->txid }}</span>
                                        @if ($app->explorerUrl())
                                            <a href="{{ $app->explorerUrl() }}" target="_blank" class="font-bold text-desk-teal hover:underline ml-auto">
                                                Check on Block Explorer ↗
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @if ($canOperate)
                                <div class="mt-4 flex flex-wrap items-center gap-2.5 border-t border-slate-100 pt-3">
                                    <form method="POST" action="{{ route('operations.cards.approve', $app) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                                            ✓ Confirm Fee &amp; Issue Card
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('operations.cards.decline', $app) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <input name="note" placeholder="Decline note (e.g. fee not received)" class="h-9 w-52 rounded-xl border border-slate-200 bg-white px-3 text-xs text-slate-900 outline-none focus:border-red-400">
                                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-bold text-red-700 transition hover:bg-red-100">
                                            Decline
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Applications & KYC Reviews Grid --}}
        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Account Applications --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7" aria-labelledby="applications-heading">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                            @include('partials.desk.icon', ['name' => 'people', 'class' => 'size-4'])
                        </span>
                        <div>
                            <h2 id="applications-heading" class="text-base font-extrabold text-slate-900">Applications</h2>
                            <p class="text-xs text-slate-500">New corporate and client onboarding queue</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-800 ring-1 ring-amber-200">
                        {{ $applications->count() }} pending
                    </span>
                </div>

                @if ($applications->isEmpty())
                    <div class="py-12 text-center">
                        <span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                            @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-5'])
                        </span>
                        <p class="mt-2 text-sm font-semibold text-slate-700">No applications are waiting.</p>
                        <p class="mt-0.5 text-xs text-slate-400">All submitted account files are processed.</p>
                    </div>
                @else
                    <ul class="mt-5 space-y-3.5">
                        @foreach ($applications as $application)
                            <li class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:border-slate-300 hover:bg-white">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="font-extrabold text-slate-900">{{ $application->user?->name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ $application->user?->email }} · <span class="font-bold text-slate-700">{{ $application->user?->entity->label() }}</span>
                                        </p>
                                        <time class="mt-1 block text-[11px] text-slate-400">Submitted {{ $application->created_at?->diffForHumans() }}</time>
                                    </div>
                                    <span class="rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800 uppercase">
                                        Review Required
                                    </span>
                                </div>

                                @if ($canReview)
                                    <div class="mt-4 flex flex-wrap gap-2.5 border-t border-slate-100 pt-3">
                                        <form method="POST" action="{{ route('operations.applications.approve', $application) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                                                Approve Application
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('operations.applications.decline', $application) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-xs font-bold text-slate-700 shadow-2xs transition hover:border-red-300 hover:bg-red-50 hover:text-red-700">
                                                Decline
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Identity & Biometric Checks --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7" aria-labelledby="identity-heading">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                            @include('partials.desk.icon', ['name' => 'verify', 'class' => 'size-4'])
                        </span>
                        <div>
                            <h2 id="identity-heading" class="text-base font-extrabold text-slate-900">Identity &amp; Biometric Checks</h2>
                            <p class="text-xs text-slate-500">Government ID &amp; 3D face liveness dossiers</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-800 ring-1 ring-sky-200">
                        {{ $identityChecks->count() }} submitted
                    </span>
                </div>

                @if ($identityChecks->isEmpty())
                    <div class="py-12 text-center">
                        <span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                            @include('partials.desk.icon', ['name' => 'shield', 'class' => 'size-5'])
                        </span>
                        <p class="mt-2 text-sm font-semibold text-slate-700">No identity checks are waiting.</p>
                        <p class="mt-0.5 text-xs text-slate-400">Dossiers awaiting staff verification will appear here.</p>
                    </div>
                @else
                    <ul class="mt-5 space-y-4">
                        @foreach ($identityChecks as $check)
                            <li class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:border-slate-300 hover:bg-white">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="font-extrabold text-slate-900">{{ $check->legal_name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            Account: {{ $check->user?->name }} · {{ $check->user?->entity->label() }} · <strong class="text-slate-800">{{ $check->country }}</strong>
                                        </p>
                                    </div>
                                    <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800 uppercase">
                                        {{ $check->liveness_verified ? '3D Biometrics OK' : 'Pending Verification' }}
                                    </span>
                                </div>

                                <div class="mt-3 grid gap-2 rounded-xl bg-white p-3 text-xs ring-1 ring-slate-200/80">
                                    @if ($check->date_of_birth)
                                        <p class="text-slate-600">Date of Birth: <strong class="text-slate-900">Born {{ $check->date_of_birth->format('M j, Y') }}</strong></p>
                                    @endif
                                    @if (filled($check->business_structure))
                                        <p class="text-slate-600">Business Structure: <strong class="text-slate-900">{{ \App\BusinessStructure::tryFrom($check->business_structure)?->label() ?? $check->business_structure }}</strong></p>
                                    @endif
                                    @if (filled($check->registration_number))
                                        <p class="text-slate-600">EIN / Registration: <strong class="font-mono text-slate-900">{{ $check->registration_number }}</strong></p>
                                    @endif
                                    @if (!empty($check->owners))
                                        <p class="text-slate-600">Beneficial Owners:
                                            <span class="font-semibold text-slate-900">
                                                {{ collect($check->owners)->map(fn($o) => is_array($o) ? ($o['name'] . (isset($o['role']) ? ', ' . $o['role'] : '')) : (string)$o)->implode('; ') }}
                                            </span>
                                        </p>
                                    @endif
                                    @if (filled($check->document_type))
                                        <p class="text-slate-600">Document: <span class="font-mono text-slate-900">{{ $check->document_type }}{{ $check->document_number ? ' · '.$check->document_number : '' }}</span>@if ($check->document_expires_at) <span class="text-slate-500">(expires {{ $check->document_expires_at->format('M j, Y') }})</span>@endif</p>
                                    @endif
                                    @if (filled($check->nationality))
                                        <p class="text-slate-600">Nationality: <strong class="text-slate-900">{{ $check->nationality }}</strong>@if ($check->occupation) · Occupation: <strong class="text-slate-900">{{ $check->occupation }}</strong>@endif</p>
                                    @endif
                                    @if ($check->employment_status)
                                        <p class="text-slate-600">Employment: <strong class="text-slate-900">{{ $check->employment_status->label() }}</strong>@if ($check->expected_monthly_activity) · Expected monthly activity: <strong class="text-slate-900">{{ $check->expected_monthly_activity->label() }}</strong>@endif</p>
                                    @endif
                                    @if (! empty($check->source_of_funds))
                                        <p class="text-slate-600">Source of funds: <strong class="text-slate-900">{{ collect($check->source_of_funds)->map(fn (string $source): string => \App\SourceOfFunds::tryFrom($source)?->label() ?? $source)->implode(', ') }}</strong></p>
                                    @endif
                                    @if ($check->maskedTaxId())
                                        <p class="text-slate-600">{{ strtoupper((string) $check->tax_id_type) === 'FOREIGN' ? 'Foreign tax ID' : strtoupper((string) $check->tax_id_type) }}: <span class="font-mono text-slate-900">{{ $check->maskedTaxId() }}</span>@if ($check->tax_certified_at) <span class="text-slate-500">· W-9 certified {{ $check->tax_certified_at->format('M j, Y') }}</span>@endif</p>
                                    @endif
                                    @if (blank($check->document_path))
                                        <p class="text-slate-600">ID document: <span class="text-slate-500">Not requested. Use "Question" to ask for one if the details cannot be confirmed.</span></p>
                                    @endif
                                    @if (filled($check->address_line))
                                        <p class="text-slate-600">Address: <span class="text-slate-800">{{ implode(', ', array_filter([$check->address_line, $check->address_line_2, $check->city, $check->state, $check->postal_code, $check->country])) }}</span></p>
                                    @endif
                                    @if ($check->user?->phone)
                                        <p class="text-slate-600">Phone: <span class="font-mono text-slate-900">{{ $check->user->phone }}</span></p>
                                    @endif
                                    @if (filled($check->document_path) && $canReview)
                                        <p><a href="{{ route('operations.identity.document', $check) }}" target="_blank" rel="noopener" class="font-bold text-emerald-700 hover:underline">View uploaded ID document →</a></p>
                                    @endif
                                    @if (filled($check->tax_id))
                                        <p class="text-slate-600">Tax ID: <span class="font-mono text-slate-900">{{ $check->tax_id }}</span></p>
                                    @endif
                                    @if (filled($check->residential_address))
                                        <p class="text-slate-600">Address: <span class="text-slate-800">{{ $check->residential_address }}</span></p>
                                    @endif
                                    @if (filled($check->notes))
                                        <p class="text-amber-800 bg-amber-50 rounded-lg p-2 mt-1">Note: {{ $check->notes }}</p>
                                    @endif
                                </div>

                                @if ($canReview)
                                    <div class="mt-4 flex flex-wrap gap-2.5 border-t border-slate-100 pt-3">
                                        <form method="POST" action="{{ route('operations.identity.accept', $check) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                                                Accept KYC
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('operations.identity.question', $check) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            <input name="notes" placeholder="Clarification note..." class="h-9 w-44 rounded-xl border border-slate-200 bg-white px-3 text-xs text-slate-900 outline-none focus:border-amber-400">
                                            <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl border border-amber-300 bg-amber-50 px-3 text-xs font-bold text-amber-800 transition hover:bg-amber-100">
                                                Question
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('operations.identity.decline', $check) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            <input name="notes" placeholder="Decline reason..." class="h-9 w-44 rounded-xl border border-slate-200 bg-white px-3 text-xs text-slate-900 outline-none focus:border-red-400">
                                            <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-bold text-red-700 transition hover:bg-red-100">
                                                Decline
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Sanctions Surveillance & Immutable Audit Events --}}
        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Sanctions Clearance Holds --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7" aria-labelledby="sanctions-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-200">
                            @include('partials.desk.icon', ['name' => 'shield', 'class' => 'size-4'])
                        </span>
                        <div>
                            <h2 id="sanctions-heading" class="text-base font-extrabold text-slate-900">Sanctions Holds</h2>
                            <p class="text-xs text-slate-500">{{ \App\PreviewSanctions::notice() }}</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                        {{ $screenings->count() }} active holds
                    </span>
                </div>

                @if ($screenings->isEmpty())
                    <div class="py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">No sanctions holds are waiting.</p>
                        <p class="mt-0.5 text-xs text-slate-400">All scanned wire and transfer counterparties cleared automated checks.</p>
                    </div>
                @else
                    <ul class="mt-5 space-y-3">
                        @foreach ($screenings as $screening)
                            <li class="flex flex-col justify-between rounded-2xl border border-rose-200/80 bg-rose-50/30 p-4 transition hover:bg-white">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-extrabold text-slate-900">{{ $screening->name }}</p>
                                        <span class="rounded-md bg-rose-100 px-2 py-0.5 font-mono text-[10px] font-bold text-rose-800 uppercase">Held</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Holder: <strong class="text-slate-800">{{ $screening->holder?->name }}</strong> · Source: {{ $screening->source->label() }}
                                    </p>
                                </div>

                                @if ($canReview)
                                    <div class="mt-4 flex items-center gap-2 border-t border-rose-100 pt-3">
                                        <form method="POST" action="{{ route('operations.screenings.clear', $screening) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-8 items-center justify-center rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white transition hover:bg-emerald-700">
                                                Clear Hold
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('operations.screenings.block', $screening) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-8 items-center justify-center rounded-lg border border-rose-300 bg-white px-3 text-xs font-bold text-rose-700 transition hover:bg-rose-50">
                                                Block Counterparty
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Immutable Audit Events Stream --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7" aria-labelledby="audit-heading">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                            @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-4'])
                        </span>
                        <div>
                            <h2 id="audit-heading" class="text-base font-extrabold text-slate-900">Audit Journal</h2>
                            <p class="text-xs text-slate-500">Recent administrative operations recorded immutably</p>
                        </div>
                    </div>
                    <a href="{{ route('desk.audit') }}" class="font-bold text-xs text-desk-teal hover:underline">
                        Full audit →
                    </a>
                </div>

                @if ($events->isEmpty())
                    <div class="py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">No staff audit actions logged yet.</p>
                    </div>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($events as $event)
                            <li class="py-3 first:pt-0 last:pb-0">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-xs font-bold text-slate-900">{{ $event->summary }}</p>
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[9px] font-bold text-slate-600 shrink-0">
                                        {{ $event->action->label() }}
                                    </span>
                                </div>
                                <div class="mt-1 flex items-center justify-between text-[11px] text-slate-400">
                                    <span>Operator: {{ $event->actor?->name ?? 'System' }}</span>
                                    <time>{{ $event->created_at?->diffForHumans() }}</time>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
        {{-- Book Governance & Account Freeze Controls --}}
        @if ($canOperate)
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7" aria-labelledby="accounts-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                            @include('partials.desk.icon', ['name' => 'profile', 'class' => 'size-4'])
                        </span>
                        <div>
                            <h2 id="accounts-heading" class="text-base font-extrabold text-slate-900">Account Governance &amp; Book Controls</h2>
                            <p class="text-xs text-slate-500">Emergency freeze and reopen controls across client books</p>
                        </div>
                    </div>
                    <a href="{{ route('operations.users') }}" class="font-bold text-xs text-desk-teal hover:underline">
                        Manage all {{ $accounts->count() }} accounts →
                    </a>
                </div>

                <div class="mt-4 divide-y divide-slate-100">
                    @foreach ($accounts as $account)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $account->name }} <span class="font-mono text-[11px] text-slate-400">({{ $account->email }})</span></p>
                                <p class="text-[11px] text-slate-500">{{ $account->entity->label() }} · <span class="{{ $account->isFrozen() ? 'text-rose-600 font-bold' : 'text-emerald-600 font-bold' }}">{{ $account->isFrozen() ? 'Frozen' : 'Open' }}</span></p>
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($account->isFrozen())
                                    <form method="POST" action="{{ route('operations.accounts.unfreeze', $account) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-8 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                                            Reopen
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('operations.accounts.freeze', $account) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex h-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-bold text-rose-700 transition hover:bg-rose-100">
                                            Freeze
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-desk-page>
@endsection
