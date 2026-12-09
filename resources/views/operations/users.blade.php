@extends('layouts.app')

@section('title', 'User Account Governance — Platform Operations')

@section('content')
<x-desk-page title="User Accounts" lede="Comprehensive customer and staff directory, KYC posture, and book freeze controls.">
<x-desk-page title="User Accounts" lede="Customer &amp; staff directory, application approvals, KYC dossier review, and account controls.">
    @include('partials.desk.flash')

    {{-- Top User KPIs Strip --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Total Accounts</p>
    @php
        $pendingApplications = $accounts->filter(fn ($a) => $a->accountApplication?->status === \App\ApplicationStatus::Pending)->count();
        $pendingKyc = $accounts->filter(fn ($a) => $a->identityCheck?->status === \App\IdentityStatus::Submitted)->count();
    @endphp

    {{-- Top KPI Strip (2x2 on mobile, 4-col on desktop) --}}
    <div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs sm:rounded-3xl sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase sm:text-xs">Total Accounts</p>
                <span class="hidden size-8 items-center justify-center rounded-xl bg-slate-100 text-slate-600 sm:inline-flex">
                    @include('partials.desk.icon', ['name' => 'user', 'class' => 'size-4'])
                </span>
            </div>
            <p class="mt-2 font-mono text-2xl font-black text-slate-900">{{ $totalUsers }}</p>
            <p class="mt-1 text-xs text-slate-500">Registered platform records</p>
            <p class="mt-0.5 text-[11px] text-slate-500">{{ $totalClients }} clients · {{ $totalStaff }} staff</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Active Clients</p>
            <p class="mt-2 font-mono text-2xl font-black text-emerald-600">{{ $totalClients }}</p>
            <p class="mt-1 text-xs text-slate-500">Personal &amp; institutional clients</p>
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs sm:rounded-3xl sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase sm:text-xs">Pending Apps</p>
                <span class="hidden size-8 items-center justify-center rounded-xl bg-amber-50 text-amber-600 sm:inline-flex">
                    @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-4'])
                </span>
            </div>
            <p class="mt-2 font-mono text-2xl font-black {{ $pendingApplications > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $pendingApplications }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Awaiting approval</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Staff Operators</p>
            <p class="mt-2 font-mono text-2xl font-black text-sky-600">{{ $totalStaff }}</p>
            <p class="mt-1 text-xs text-slate-500">With administrative access</p>
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs sm:rounded-3xl sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase sm:text-xs">KYC Queue</p>
                <span class="hidden size-8 items-center justify-center rounded-xl bg-sky-50 text-sky-600 sm:inline-flex">
                    @include('partials.desk.icon', ['name' => 'shield', 'class' => 'size-4'])
                </span>
            </div>
            <p class="mt-2 font-mono text-2xl font-black {{ $pendingKyc > 0 ? 'text-sky-600' : 'text-slate-900' }}">{{ $pendingKyc }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Dossiers to review</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Frozen Books</p>
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs sm:rounded-3xl sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase sm:text-xs">Frozen Books</p>
                <span class="hidden size-8 items-center justify-center rounded-xl bg-rose-50 text-rose-600 sm:inline-flex">
                    @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-4'])
                </span>
            </div>
            <p class="mt-2 font-mono text-2xl font-black {{ $totalFrozen > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ $totalFrozen }}</p>
            <p class="mt-1 text-xs text-slate-500">Temporarily paused accounts</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Temporarily paused</p>
        </div>
    </div>

    {{-- Users Table Card --}}
    <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
    {{-- Directory & Approval Console --}}
    <div class="rounded-3xl border border-slate-200/90 bg-white p-4 shadow-xs sm:p-6 lg:p-7" data-users-directory>
        {{-- Top Header & Manual Credit --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-xl font-black text-slate-900">Registered Accounts</h2>
                <p class="text-xs text-slate-500">Manage client and operator books across the platform</p>
                <h2 class="text-lg font-black text-slate-900 sm:text-xl">Registered Accounts &amp; Approvals</h2>
                <p class="text-xs text-slate-500">Approve applications, review biometric KYC dossiers, and manage account balances</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('operations.credit') }}" class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                    + Manual Credit
                </a>
            <a href="{{ route('operations.credit') }}" class="inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600 sm:w-auto">
                + Manual Credit
            </a>
        </div>

        {{-- Search & Filter Controls --}}
        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative flex-1 sm:max-w-xs">
                <input
                    type="search"
                    data-users-search
                    placeholder="Search name or email..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 text-xs font-semibold text-slate-900 outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                >
            </div>

            <div class="flex flex-wrap gap-1.5">
                <button type="button" data-users-filter="all" class="rounded-lg bg-desk-navy px-3 py-1.5 text-[11px] font-bold text-white transition">
                    All ({{ $accounts->count() }})
                </button>
                <button type="button" data-users-filter="pending_app" class="rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-200">
                    Pending Apps ({{ $pendingApplications }})
                </button>
                <button type="button" data-users-filter="pending_kyc" class="rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-200">
                    KYC Queue ({{ $pendingKyc }})
                </button>
                <button type="button" data-users-filter="frozen" class="rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-200">
                    Frozen ({{ $totalFrozen }})
                </button>
            </div>
        </div>

        {{-- Users Table --}}
        <div class="mt-6 overflow-x-auto">
        {{-- MOBILE CARD LIST (< md) --}}
        <div class="mt-5 space-y-3 md:hidden">
            @foreach ($accounts as $account)
                @php
                    $usdHolding = $account->holdings->where('currency', 'USD')->sum('amount');
                    $cryptoCount = $account->holdings->whereIn('currency', ['BTC', 'ETH', 'USDC', 'USDT'])->filter(fn ($h) => (float) $h->amount > 0)->count();
                    $app = $account->accountApplication;
                    $appStatus = $app?->status;
                    $kyc = $account->identityCheck;
                    $kycStatus = $kyc?->status;
                    $initials = strtoupper(substr($account->name, 0, 2));
                @endphp
                <div
                    data-user-row
                    data-search="{{ strtolower($account->name.' '.$account->email) }}"
                    data-pending-app="{{ $appStatus === \App\ApplicationStatus::Pending ? '1' : '0' }}"
                    data-pending-kyc="{{ $kycStatus === \App\IdentityStatus::Submitted ? '1' : '0' }}"
                    data-frozen="{{ $account->isFrozen() ? '1' : '0' }}"
                    class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3.5"
                >
                    {{-- Header: Avatar + Name + Balance --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-desk-navy font-mono text-xs font-black text-emerald-300">
                                {{ $initials }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-extrabold text-slate-900">{{ $account->name }}</p>
                                <p class="truncate font-mono text-[11px] text-slate-500">{{ $account->email }}</p>
                            </div>
                        </div>
                        <div class="shrink-0 text-right font-mono">
                            <p class="text-sm font-black text-slate-900">${{ number_format($usdHolding, 2) }}</p>
                            <p class="text-[10px] text-slate-400">{{ $cryptoCount }} crypto</p>
                        </div>
                    </div>

                    {{-- Status Badges Grid --}}
                    <div class="grid grid-cols-3 gap-2 rounded-xl border border-slate-200/70 bg-white p-2.5 text-[10px]">
                        <div>
                            <p class="font-semibold text-slate-400 uppercase">Entity</p>
                            <p class="mt-0.5 truncate font-bold text-slate-800">{{ $account->entity->label() }}</p>
                        </div>
                        <div>
                            <p class="font-semibold text-slate-400 uppercase">Application</p>
                            <p class="mt-0.5 font-bold {{ $appStatus === \App\ApplicationStatus::Approved ? 'text-emerald-700' : ($appStatus === \App\ApplicationStatus::Declined ? 'text-rose-700' : 'text-amber-700') }}">
                                {{ $appStatus?->label() ?? 'Direct' }}
                            </p>
                        </div>
                        <div>
                            <p class="font-semibold text-slate-400 uppercase">KYC / Book</p>
                            <p class="mt-0.5 font-bold {{ $kycStatus === \App\IdentityStatus::Accepted ? 'text-emerald-700' : ($kycStatus === \App\IdentityStatus::Submitted ? 'text-sky-700' : 'text-slate-600') }}">
                                {{ $kycStatus?->label() ?? 'None' }} · {{ $account->isFrozen() ? 'Frozen' : 'Open' }}
                            </p>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap gap-2 pt-0.5">
                        @if ($canReview && $app && $appStatus === \App\ApplicationStatus::Pending)
                            <form method="POST" action="{{ route('operations.applications.approve', $app) }}" class="flex-1">
                                @csrf
                                <button type="submit" class="h-9 w-full rounded-xl bg-desk-teal px-3 text-xs font-bold text-white transition hover:bg-emerald-600">
                                    Approve App
                                </button>
                            </form>
                            <form method="POST" action="{{ route('operations.applications.decline', $app) }}">
                                @csrf
                                <button type="submit" class="h-9 rounded-xl border border-rose-200 bg-rose-50 px-3 text-xs font-bold text-rose-700 transition hover:bg-rose-100">
                                    Decline
                                </button>
                            </form>
                        @endif

                        @if ($kyc)
                            <button
                                type="button"
                                onclick="document.getElementById('kyc-modal-{{ $account->id }}').classList.remove('hidden'); document.getElementById('kyc-modal-{{ $account->id }}').classList.add('flex');"
                                class="h-9 flex-1 rounded-xl border border-sky-200 bg-sky-50 px-3 text-xs font-bold text-sky-800 transition hover:bg-sky-100"
                            >
                                Review KYC
                            </button>
                        @endif

                        <a
                            href="{{ route('operations.credit') }}?account_id={{ $account->id }}"
                            class="inline-flex h-9 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-xs font-bold text-desk-teal transition hover:bg-emerald-100"
                        >
                            Credit
                        </a>

                        @if ($canOperate && $account->isFrozen())
                            <form method="POST" action="{{ route('operations.accounts.unfreeze', $account) }}">
                                @csrf
                                <button type="submit" class="h-9 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700">
                                    Reopen
                                </button>
                            </form>
                        @elseif ($canOperate)
                            <form method="POST" action="{{ route('operations.accounts.freeze', $account) }}">
                                @csrf
                                <button type="submit" class="h-9 rounded-xl border border-rose-200 bg-rose-50 px-3 text-xs font-bold text-rose-700">
                                    Freeze
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- DESKTOP TABLE (>= md) --}}
        <div class="mt-6 hidden overflow-x-auto md:block">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider text-[10px]">
                    <tr class="border-b border-slate-200 text-[10px] tracking-wider text-slate-400 uppercase">
                        <th class="pb-3 font-extrabold">Account / User</th>
                        <th class="pb-3 font-extrabold">Entity Scope</th>
                        <th class="pb-3 font-extrabold">Entity</th>
                        <th class="pb-3 font-extrabold">Application</th>
                        <th class="pb-3 font-extrabold">KYC Status</th>
                        <th class="pb-3 font-extrabold">Book Status</th>
                        <th class="pb-3 font-extrabold text-right">Holdings Summary</th>
                        <th class="pb-3 font-extrabold text-right">Actions</th>
                        <th class="pb-3 font-extrabold">KYC Verification</th>
                        <th class="pb-3 font-extrabold">Status</th>
                        <th class="pb-3 text-right font-extrabold">Holdings</th>
                        <th class="pb-3 text-right font-extrabold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($accounts as $account)
                        @php
                            $usdHolding = $account->holdings->where('currency', 'USD')->sum('amount');
                            $cryptoCount = $account->holdings->whereIn('currency', ['BTC', 'ETH', 'USDC'])->filter(fn($h) => (float)$h->amount > 0)->count();
                            $cryptoCount = $account->holdings->whereIn('currency', ['BTC', 'ETH', 'USDC', 'USDT'])->filter(fn ($h) => (float) $h->amount > 0)->count();
                            $app = $account->accountApplication;
                            $appStatus = $app?->status;
                            $kyc = $account->identityCheck;
                            $kycStatus = $kyc?->status;
                            $initials = strtoupper(substr($account->name, 0, 2));
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                        <tr
                            data-user-row
                            data-search="{{ strtolower($account->name.' '.$account->email) }}"
                            data-pending-app="{{ $appStatus === \App\ApplicationStatus::Pending ? '1' : '0' }}"
                            data-pending-kyc="{{ $kycStatus === \App\IdentityStatus::Submitted ? '1' : '0' }}"
                            data-frozen="{{ $account->isFrozen() ? '1' : '0' }}"
                            class="transition hover:bg-slate-50/70"
                        >
                            <td class="py-4 pr-3">
                                <p class="font-extrabold text-slate-900 text-sm">{{ $account->name }}</p>
                                <p class="text-slate-400 font-mono text-[11px]">{{ $account->email }}</p>
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-desk-navy font-mono text-[11px] font-black text-emerald-300">
                                        {{ $initials }}
                                    </span>
                                    <div>
                                        <p class="text-sm font-extrabold text-slate-900">{{ $account->name }}</p>
                                        <p class="font-mono text-[11px] text-slate-400">{{ $account->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-3">
                            <td class="px-3 py-4">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-bold text-slate-700">
                                    {{ $account->entity->label() }}
                                </span>
                            </td>
                            <td class="py-4 px-3">
                                @php
                                    $app = $account->accountApplication;
                                    $appStatus = $app?->status;
                                @endphp
                            <td class="px-3 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $appStatus === \App\ApplicationStatus::Approved ? 'bg-emerald-100 text-emerald-800' : ($appStatus === \App\ApplicationStatus::Declined ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ $appStatus?->label() ?? 'Direct' }}
                                    </span>
                                    @if ($canReview && $app && $appStatus === \App\ApplicationStatus::Pending)
                                        <form method="POST" action="{{ route('operations.applications.approve', $app) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-md bg-desk-teal px-2 py-0.5 text-[10px] font-bold text-white transition hover:bg-emerald-600">
                                                Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('operations.applications.decline', $app) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-md border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100">
                                                Decline
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-3">
                                @php
                                    $kyc = $account->identityCheck;
                                    $kycStatus = $kyc?->status;
                                @endphp
                            <td class="px-3 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $kycStatus === \App\IdentityStatus::Accepted ? 'bg-emerald-100 text-emerald-800' : ($kycStatus === \App\IdentityStatus::Submitted ? 'bg-sky-100 text-sky-800' : ($kycStatus === \App\IdentityStatus::Declined ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600')) }}">
                                        {{ $kycStatus?->label() ?? 'Not Submitted' }}
                                    </span>
                                    @if ($kyc)
                                        <button
                                            type="button"
                                            onclick="document.getElementById('kyc-modal-{{ $account->id }}').classList.remove('hidden'); document.getElementById('kyc-modal-{{ $account->id }}').classList.add('flex');"
                                            class="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-[10px] font-bold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal"
                                        >
                                            Review KYC
                                        </button>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-3">
                            <td class="px-3 py-4">
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $account->isFrozen() ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $account->isFrozen() ? 'Frozen' : 'Open' }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-right font-mono">
                            <td class="px-3 py-4 text-right font-mono">
                                <p class="font-extrabold text-slate-900">${{ number_format($usdHolding, 2) }}</p>
                                <p class="text-[10px] text-slate-400">{{ $cryptoCount }} crypto asset{{ $cryptoCount === 1 ? '' : 's' }}</p>
                            </td>
                            <td class="py-4 pl-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    {{-- Quick Credit Link --}}
                                    <a
                                        href="{{ route('operations.credit') }}?account_id={{ $account->id }}"
                                        class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-desk-teal ring-1 ring-emerald-200 transition hover:bg-emerald-100"
                                    >
                                        Credit
                                    </a>

                                    {{-- Freeze / Unfreeze Button --}}
                                    @if ($canOperate && $account->isFrozen())
                                        <form method="POST" action="{{ route('operations.accounts.unfreeze', $account) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                                                Reopen
                                            </button>
                                        </form>
                                    @elseif ($canOperate)
                                        <form method="POST" action="{{ route('operations.accounts.freeze', $account) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 transition hover:bg-rose-100">
                                                Freeze
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- KYC Review Modals --}}
    @foreach ($accounts as $account)
        @if ($account->identityCheck)
            @php $kyc = $account->identityCheck; @endphp
            <div id="kyc-modal-{{ $account->id }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                <div class="w-full max-w-xl rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl">
                <div class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-3xl border border-slate-200 bg-white p-5 shadow-2xl sm:p-6">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                        <div>
                            <p class="text-[10px] font-bold tracking-wider text-desk-teal uppercase">KYC / KYB Verification Dossier</p>
                            <h3 class="mt-0.5 text-lg font-black text-slate-900">{{ $account->name }}</h3>
                            <p class="text-xs text-slate-500">{{ $account->email }} · {{ $account->entity->label() }}</p>
                        </div>
                        <button
                            type="button"
                            onclick="document.getElementById('kyc-modal-{{ $account->id }}').classList.add('hidden'); document.getElementById('kyc-modal-{{ $account->id }}').classList.remove('flex');"
                            class="inline-flex size-8 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-100"
                            class="inline-flex size-8 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-100"
                        >
                            ✕
                        </button>
                    </div>

                    <dl class="mt-4 grid gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 text-xs sm:grid-cols-2">
                        <div>
                            <dt class="font-semibold text-slate-400">Legal Name</dt>
                            <dd class="mt-0.5 font-bold text-slate-900">{{ $kyc->legal_name ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-400">Country</dt>
                            <dd class="mt-0.5 font-bold text-slate-900">{{ $kyc->country ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-400">DOB / Reg #</dt>
                            <dd class="mt-0.5 font-bold text-slate-900">{{ $kyc->date_of_birth?->toDateString() ?? ($kyc->registration_number ?: '—') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-400">Address</dt>
                            <dd class="mt-0.5 font-bold text-slate-900">{{ trim(implode(', ', array_filter([$kyc->address_line, $kyc->address_line_2, $kyc->city, $kyc->state, $kyc->postal_code]))) ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-400">Document</dt>
                            <dd class="mt-0.5 font-mono font-bold text-slate-900">{{ $kyc->document_type ?: '—' }} · {{ $kyc->document_number ?: '—' }}</dd>
                            @if (filled($kyc->document_path) && $canReview)
                                <dd class="mt-1"><a href="{{ route('operations.identity.document', $kyc) }}" target="_blank" rel="noopener" class="font-bold text-emerald-700 hover:underline">View ID document →</a></dd>
                            @endif
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-400">Biometric Liveness</dt>
                            <dd class="mt-0.5 font-bold {{ $kyc->liveness_verified ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $kyc->liveness_verified ? 'Verified ('.$kyc->liveness_reference.')' : 'Not verified' }}
                            </dd>
                        </div>
                    </dl>

                    @if ($canReview)
                        <div class="mt-5 space-y-3 border-t border-slate-100 pt-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('operations.identity.accept', $kyc) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex h-10 items-center rounded-xl bg-desk-teal px-4 text-xs font-bold text-white transition hover:bg-emerald-600">
                                        Accept Verification
                                    </button>
                                </form>
                            </div>
                            <form method="POST" action="{{ route('operations.identity.accept', $kyc) }}">
                                @csrf
                                <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-xl bg-desk-teal px-4 text-xs font-bold text-white transition hover:bg-emerald-600 sm:w-auto">
                                    Accept Verification
                                </button>
                            </form>

                            <form method="POST" action="{{ route('operations.identity.question', $kyc) }}" class="flex gap-2">
                            <form method="POST" action="{{ route('operations.identity.question', $kyc) }}" class="flex flex-col gap-2 sm:flex-row">
                                @csrf
                                <input name="note" placeholder="Note requesting additional info..." class="h-9 flex-1 rounded-xl border border-slate-200 px-3 text-xs outline-none focus:border-desk-teal" required>
                                <button type="submit" class="h-9 rounded-xl border border-amber-300 bg-amber-50 px-3 text-xs font-bold text-amber-800 hover:bg-amber-100">
                                    Request Info
                                </button>
                            </form>

                            <form method="POST" action="{{ route('operations.identity.decline', $kyc) }}" class="flex gap-2">
                            <form method="POST" action="{{ route('operations.identity.decline', $kyc) }}" class="flex flex-col gap-2 sm:flex-row">
                                @csrf
                                <input name="note" placeholder="Reason for declining..." class="h-9 flex-1 rounded-xl border border-slate-200 px-3 text-xs outline-none focus:border-rose-400" required>
                                <button type="submit" class="h-9 rounded-xl border border-rose-200 bg-rose-50 px-3 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                    Decline
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    @endforeach

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const dir = document.querySelector('[data-users-directory]');
            if (!dir) return;

            const searchInput = dir.querySelector('[data-users-search]');
            const filterBtns = dir.querySelectorAll('[data-users-filter]');
            const rows = dir.querySelectorAll('[data-user-row]');
            let activeFilter = 'all';

            function applyFilters() {
                const q = (searchInput?.value || '').trim().toLowerCase();
                rows.forEach(function (row) {
                    const text = row.getAttribute('data-search') || '';
                    const matchesSearch = !q || text.includes(q);
                    let matchesFilter = true;

                    if (activeFilter === 'pending_app') {
                        matchesFilter = row.getAttribute('data-pending-app') === '1';
                    } else if (activeFilter === 'pending_kyc') {
                        matchesFilter = row.getAttribute('data-pending-kyc') === '1';
                    } else if (activeFilter === 'frozen') {
                        matchesFilter = row.getAttribute('data-frozen') === '1';
                    }

                    if (matchesSearch && matchesFilter) {
                        row.classList.remove('hidden');
                    } else {
                        row.classList.add('hidden');
                    }
                });
            }

            if (searchInput) {
                searchInput.addEventListener('input', applyFilters);
            }

            filterBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activeFilter = this.getAttribute('data-users-filter') || 'all';
                    filterBtns.forEach(function (b) {
                        if (b.getAttribute('data-users-filter') === activeFilter) {
                            b.className = 'rounded-lg bg-desk-navy px-3 py-1.5 text-[11px] font-bold text-white transition';
                        } else {
                            b.className = 'rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-200';
                        }
                    });
                    applyFilters();
                });
            });
        });
    </script>
</x-desk-page>
@endsection

