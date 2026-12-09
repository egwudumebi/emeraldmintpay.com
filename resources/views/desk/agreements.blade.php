@extends('layouts.app')

@section('title', 'Agreements — Emerald Mint')

@section('content')
<x-desk-page title="Agreements" :lede="$acceptance
    ? 'Active legal commitments, disclosures, and downloadable copies for your Emerald Mint account.'
    : 'Review, download, and accept the Master Service Agreements to unlock full account access.'">
    @include('partials.desk.flash')

    @php
        $documents = [
            [
                'key' => 'terms',
                'number' => '01',
                'title' => 'Terms of Service',
                'subtitle' => 'Account eligibility, digital asset custody, corporate cards & dual-control transfers.',
                'viewRoute' => route('legal.terms'),
                'downloadRoute' => route('legal.download', 'terms'),
            ],
            [
                'key' => 'privacy',
                'number' => '02',
                'title' => 'Privacy & Data Protection',
                'subtitle' => 'KYC data handling, cryptographic password hashing, card masking & audit logs.',
                'viewRoute' => route('legal.privacy'),
                'downloadRoute' => route('legal.download', 'privacy'),
            ],
            [
                'key' => 'fees',
                'number' => '03',
                'title' => 'Fee Schedule',
                'subtitle' => 'Corporate card issuance fees ($35–$65), crypto network fees & $0.00 Wire/ACH transfers.',
                'viewRoute' => route('legal.fees'),
                'downloadRoute' => route('legal.download', 'fees'),
            ],
        ];
    @endphp

    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Main Column: Documents & Execution --}}
        <div class="space-y-6 lg:col-span-8">
            @if ($acceptance)
                {{-- Executed Banner --}}
                <section class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xs" aria-labelledby="accepted-heading">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 bg-gradient-to-r from-emerald-50/80 via-white to-white px-6 py-5">
                        <div class="flex items-center gap-3.5">
                            <span class="flex size-11 items-center justify-center rounded-2xl bg-emerald-100 text-desk-teal ring-1 ring-emerald-200">
                                @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-6'])
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 id="accepted-heading" class="text-base font-extrabold text-slate-900">Agreements Executed</h2>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-emerald-800 uppercase">Active</span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    Version {{ $version }} · Accepted {{ $acceptance->accepted_at?->format('M j, Y \a\t g:i A') }}
                                </p>
                            </div>
                        </div>

                        <a href="{{ route('desk') }}" class="inline-flex h-10 items-center justify-center rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-600">
                            Go to Dashboard →
                        </a>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach ($documents as $doc)
                            <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-5 transition hover:bg-slate-50/70">
                                <div class="flex min-w-0 flex-1 items-start gap-3.5">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 font-mono text-xs font-bold text-slate-600">
                                        {{ $doc['number'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-bold text-slate-900">{{ $doc['title'] }}</h3>
                                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-600">v{{ $version }}</span>
                                        </div>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $doc['subtitle'] }}</p>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ $doc['viewRoute'] }}" target="_blank" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                                        Read ↗
                                    </a>
                                    <a href="{{ $doc['downloadRoute'] }}" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100">
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                                        PDF
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @else
                {{-- Pending Acceptance Workspace --}}
                <section class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xs" aria-labelledby="review-heading">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-6 py-5">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 id="review-heading" class="text-base font-extrabold text-slate-900">Master Service Agreements</h2>
                                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-amber-800 ring-1 ring-amber-200/80 uppercase">Action Required</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Read or download each document below, then check all three boxes to continue.</p>
                        </div>

                        <button
                            type="button"
                            onclick="document.querySelectorAll('[data-agreement-checkbox]').forEach(cb => cb.checked = true)"
                            class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 transition hover:border-desk-teal hover:bg-emerald-50 hover:text-desk-teal"
                        >
                            Select all
                        </button>
                    </div>

                    <form method="POST" action="{{ route('desk.agreements.store') }}" class="divide-y divide-slate-100">
                        @csrf

                        @foreach ($documents as $doc)
                            <div class="p-5 transition hover:bg-slate-50/50 sm:px-6">
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                    <label class="flex flex-1 cursor-pointer items-start gap-3.5">
                                        <input
                                            type="checkbox"
                                            name="{{ $doc['key'] }}"
                                            value="1"
                                            data-agreement-checkbox
                                            class="mt-0.5 size-5 shrink-0 cursor-pointer rounded-md border-slate-300 text-desk-teal accent-desk-teal focus:ring-desk-teal"
                                            @checked(old($doc['key']))
                                        >
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm font-extrabold text-slate-900">{{ (int) $doc['number'] }}. {{ $doc['title'] }}</span>
                                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-600">v{{ $version }}</span>
                                            </div>
                                            <span class="mt-1 block text-xs leading-relaxed text-slate-500">{{ $doc['subtitle'] }}</span>
                                        </div>
                                    </label>

                                    <div class="flex shrink-0 items-center gap-2 pl-8 sm:pl-0">
                                        <a href="{{ $doc['viewRoute'] }}" target="_blank" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                                            Read ↗
                                        </a>
                                        <a href="{{ $doc['downloadRoute'] }}" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100">
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                                            PDF
                                        </a>
                                    </div>
                                </div>

                                @error($doc['key'])
                                    <p class="mt-2 pl-8 text-xs font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach

                        <div class="bg-slate-50/70 px-6 py-5">
                            <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600 focus:ring-2 focus:ring-desk-teal focus:ring-offset-2">
                                Accept and open the book
                            </button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        {{-- Right Sidebar: Signatory & Compliance Summary --}}
        <aside class="space-y-5 lg:col-span-4">
            <div class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xs">
                <div class="bg-gradient-to-br from-desk-navy via-[#0c262c] to-[#041618] p-5 text-white">
                    <p class="text-[10px] font-bold tracking-[0.16em] text-emerald-300 uppercase">Compliance Record</p>
                    <h3 class="mt-1 text-base font-extrabold text-white">Signatory Summary</h3>
                    <p class="mt-1 text-xs text-slate-300">Framework Version {{ $version }}</p>
                </div>

                <dl class="divide-y divide-slate-100 px-5 py-2 text-xs">
                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <dt class="font-medium text-slate-500">Status</dt>
                        <dd class="font-bold {{ $acceptance ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $acceptance ? 'Executed' : 'Pending Acceptance' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <dt class="font-medium text-slate-500">Signatory</dt>
                        <dd class="truncate font-bold text-slate-900">{{ auth()->user()?->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <dt class="font-medium text-slate-500">Account Email</dt>
                        <dd class="truncate font-medium text-slate-700">{{ auth()->user()?->email }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3.5">
                        <dt class="font-medium text-slate-500">Entity Class</dt>
                        <dd class="font-bold text-emerald-700">{{ auth()->user()?->entity->label() }}</dd>
                    </div>
                    @if ($acceptance)
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <dt class="font-medium text-slate-500">Record Hash</dt>
                            <dd class="font-mono text-[11px] font-bold text-slate-700">
                                SHA256:{{ substr(hash('sha256', 'agreement-'.$version.'-'.auth()->id()), 0, 10) }}
                            </dd>
                        </div>
                    @endif
                </dl>

                <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-4">
                    <p class="text-[11px] leading-relaxed text-slate-500">
                        Acceptances are immutable, timestamped, and logged to your account's compliance audit trail.
                    </p>
                </div>
            </div>
        </aside>
    </div>
</x-desk-page>
@endsection
