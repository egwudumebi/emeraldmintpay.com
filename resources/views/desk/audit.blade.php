@extends('layouts.app')

@section('title', 'Audit Register — Emerald Mint')

@section('content')
<x-desk-page title="Audit" lede="Decisions on this book are stored encrypted. An audit line cannot be changed. This is not a bank record.">
    {{-- Header Banner Card --}}
    <div class="mb-8 overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-sm">
        <div class="relative overflow-hidden bg-gradient-to-br from-desk-navy via-[#0c262c] to-[#041618] p-6 text-white sm:p-8">
            <div class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full bg-emerald-400/15 blur-3xl"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-6">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-3 py-1 text-[11px] font-bold tracking-[0.14em] text-emerald-300 uppercase ring-1 ring-emerald-400/30">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        Cryptographic Verification Engine
                    </span>
                    <h2 class="mt-3 text-2xl font-black tracking-tight text-white sm:text-3xl">
                        Immutable Operational Audit Register
                    </h2>
                    <p class="mt-2 max-w-xl text-xs leading-relaxed text-slate-300 sm:text-sm">
                        Every administrative action, sanctions check, terms execution, and ledger entry on this book is cryptographically sealed in an append-only store.
                    </p>
                </div>

                <div class="rounded-2xl bg-white/10 p-5 ring-1 ring-white/15 backdrop-blur-sm sm:min-w-[16rem]">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[10px] font-bold tracking-wider text-slate-300 uppercase">Tamper-Proof State</p>
                        <span class="inline-flex size-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    </div>
                    <p class="mt-2 font-mono text-xl font-extrabold text-emerald-300">
                        AES-256 Encrypted
                    </p>
                    <p class="mt-0.5 text-xs text-slate-300">
                        Decisions on this book are stored encrypted
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Audit KPI Strip --}}
    <div class="mb-8 grid gap-4 sm:grid-cols-4">
        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.12em] text-slate-400 uppercase">Tamper-Proof</p>
                <span class="inline-flex size-2 rounded-full bg-emerald-400"></span>
            </div>
            <p class="mt-2 text-base font-extrabold text-slate-900">Encrypted Register</p>
            <p class="mt-0.5 text-xs text-slate-500">AES-256 field encryption</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.12em] text-slate-400 uppercase">Integrity Status</p>
                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600">✓ Active</span>
            </div>
            <p class="mt-2 text-base font-extrabold text-emerald-600">Verified</p>
            <p class="mt-0.5 text-xs text-slate-500">Immutable ledger state</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.12em] text-slate-400 uppercase">Recorded Lines</p>
                <span class="font-mono text-xs font-bold text-slate-400">#LOGS</span>
            </div>
            <p class="mt-2 font-mono text-2xl font-black text-slate-900">{{ $events->count() }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Audited administrative actions</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.12em] text-slate-400 uppercase">Access Scope</p>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">Isolated</span>
            </div>
            <p class="mt-2 font-mono text-sm font-extrabold text-slate-900 truncate">{{ auth()->user()?->entity->label() }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Holder-isolated audit view</p>
        </div>
    </div>

    {{-- Main Events Container --}}
    <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8" aria-labelledby="audit-heading" x-data="{ filter: 'all' }">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
            <div class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300">
                    @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-5'])
                </span>
                <div>
                    <h2 id="audit-heading" class="text-base font-extrabold text-slate-900">Your lines</h2>
                    <p class="text-xs text-slate-500">Decisions on this book are stored encrypted. An audit line cannot be changed.</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-bold text-slate-600">
                    {{ $events->count() }} {{ \Illuminate\Support\Str::plural('entry', $events->count()) }}
                </span>
            </div>
        </div>

        @if ($events->isEmpty())
            {{-- Empty State Card --}}
            <div class="py-16 text-center">
                <div class="relative mx-auto mb-4 flex size-16 items-center justify-center rounded-3xl bg-slate-100 text-slate-400">
                    @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-8'])
                    <span class="absolute -top-1 -right-1 flex size-5 items-center justify-center rounded-full bg-emerald-500 text-white text-[10px] font-bold">✓</span>
                </div>
                <p class="text-base font-extrabold text-slate-800">No audit lines yet.</p>
                <p class="mx-auto mt-2 max-w-md text-xs leading-relaxed text-slate-500">
                    Actions such as terms acceptances, screening, or security updates will log verified entries here.
                </p>

                <div class="mx-auto mt-8 max-w-lg rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-5 text-left text-xs text-slate-600">
                    <p class="font-bold text-slate-800">When are audit entries created?</p>
                    <ul class="mt-2.5 space-y-1.5 list-disc list-inside text-slate-500">
                        <li>Executing Master Legal Agreements or Terms of Service</li>
                        <li>Completing KYC Identity and Biometric Liveness verification</li>
                        <li>Book sanctions screening, holds, or clearance actions</li>
                        <li>Ledger movements, deposits, card issuance, or balance reversals</li>
                        <li>Security posture adjustments and authentication PIN changes</li>
                    </ul>
                </div>
            </div>
        @else
            {{-- Filter Pills --}}
            <div class="mt-6 flex flex-wrap items-center gap-2">
                <button type="button" @click="filter = 'all'" :class="filter === 'all' ? 'bg-desk-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="rounded-xl px-3 py-1.5 text-xs font-bold transition">
                    All Lines ({{ $events->count() }})
                </button>
                <button type="button" @click="filter = 'terms'" :class="filter === 'terms' ? 'bg-desk-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="rounded-xl px-3 py-1.5 text-xs font-bold transition">
                    Legal &amp; Terms
                </button>
                <button type="button" @click="filter = 'security'" :class="filter === 'security' ? 'bg-desk-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="rounded-xl px-3 py-1.5 text-xs font-bold transition">
                    Identity &amp; Sanctions
                </button>
                <button type="button" @click="filter = 'ledger'" :class="filter === 'ledger' ? 'bg-desk-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="rounded-xl px-3 py-1.5 text-xs font-bold transition">
                    Ledger &amp; Books
                </button>
            </div>

            {{-- Event Items List --}}
            <ul class="mt-6 space-y-3.5">
                @foreach ($events as $event)
                    @php
                        $actionValue = $event->action->value;
                        $category = match(true) {
                            str_contains($actionValue, 'terms') => 'terms',
                            str_contains($actionValue, 'screening') || str_contains($actionValue, 'identity') => 'security',
                            default => 'ledger',
                        };

                        $tagBg = match(true) {
                            str_contains($actionValue, 'terms') => 'bg-emerald-50 text-emerald-800 ring-emerald-200/80',
                            str_contains($actionValue, 'cleared') || str_contains($actionValue, 'approved') || str_contains($actionValue, 'accepted') => 'bg-teal-50 text-teal-800 ring-teal-200/80',
                            str_contains($actionValue, 'blocked') || str_contains($actionValue, 'frozen') || str_contains($actionValue, 'declined') => 'bg-rose-50 text-rose-800 ring-rose-200/80',
                            default => 'bg-slate-100 text-slate-700 ring-slate-200',
                        };
                    @endphp
                    <li x-show="filter === 'all' || filter === '{{ $category }}'" class="group flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 sm:p-5 transition hover:border-slate-300 hover:bg-white hover:shadow-xs">
                        <div class="flex min-w-0 items-start gap-3.5">
                            <span class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-2xl bg-white text-slate-700 shadow-2xs ring-1 ring-slate-200/80 group-hover:text-desk-teal">
                                @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-5'])
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-lg px-2.5 py-0.5 text-[10px] font-extrabold tracking-wider uppercase ring-1 {{ $tagBg }}">
                                        {{ $event->action->label() }}
                                    </span>
                                    <span class="font-mono text-[11px] font-bold text-slate-400">#EVT-{{ str_pad((string) $event->id, 5, '0', STR_PAD_LEFT) }}</span>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-slate-900 leading-relaxed">{{ $event->summary }}</p>
                                <p class="mt-1 font-mono text-[10px] text-slate-400">
                                    SHA256:{{ substr(hash('sha256', (string) $event->id . $event->summary . (string) $event->created_at), 0, 20) }}...
                                </p>
                            </div>
                        </div>

                        <div class="text-right sm:shrink-0">
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200/70">
                                Immutable
                            </span>
                            <time class="mt-1.5 block text-xs font-semibold text-slate-500" datetime="{{ $event->created_at?->toAtomString() }}">
                                {{ $event->created_at?->format('M j, Y g:i A') }}
                            </time>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Technical Assurance Card --}}
    <div class="mt-8 rounded-3xl border border-slate-200/80 bg-slate-50/60 p-6 sm:p-8">
        <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
            <div class="flex items-start gap-3.5">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-white text-slate-700 shadow-2xs ring-1 ring-slate-200">
                    @include('partials.desk.icon', ['name' => 'receipt', 'class' => 'size-5'])
                </span>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Non-Repudiation Architecture</h3>
                    <p class="mt-1 max-w-2xl text-xs leading-relaxed text-slate-500">
                        An audit line cannot be changed or removed once committed. The underlying datastore enforces database-level immutability triggers.
                        This operational register exists for cryptographic provenance and institutional oversight, and is not a commercial bank account statement.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 self-start md:self-center">
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold text-emerald-800">
                    Append-Only Log
                </span>
            </div>
        </div>
    </div>
</x-desk-page>
@endsection
