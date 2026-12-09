@extends('layouts.app')

@section('title', 'Verification — Emerald Mint')

@section('content')
@php
    $isAccepted = $check?->status === \App\IdentityStatus::Accepted;
    $isSubmitted = $check?->status === \App\IdentityStatus::Submitted;
    $isQuestioned = $check?->status === \App\IdentityStatus::NeedsInformation;
    $hasLiveness = (bool) old('liveness_verified', $check?->liveness_verified ?? false);
    $livenessRef = old('liveness_reference', $check?->liveness_reference ?? '');
    $selectedDocType = old('document_type', $check?->document_type ?? 'passport');
@endphp

<x-desk-page title="Verification" :lede="$organization
        ? 'Complete corporate KYB verification, beneficial ownership disclosure, and authorized representative biometric liveness check.'
        : 'Complete personal KYC identity verification, government document details, and biometric face & liveness verification.'">
    @include('partials.desk.flash')

    @if ($check)
        <p class="sr-only">Status: {{ $check->status->label() }}</p>
    @endif

    <div class="mb-6 overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-sm">
        <div class="relative overflow-hidden bg-gradient-to-br from-desk-navy via-[#0b272a] to-[#0d3538] p-5 text-white sm:p-6">
            <div class="pointer-events-none absolute -top-16 -right-12 h-48 w-48 rounded-full bg-emerald-400/15 blur-2xl"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-3 py-1 text-[11px] font-bold tracking-[0.14em] text-emerald-300 uppercase ring-1 ring-emerald-400/30">
                            <span class="size-1.5 rounded-full bg-emerald-400"></span>
                            {{ $organization ? 'Corporate KYB Suite' : 'Personal KYC & Biometrics' }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $isAccepted ? 'bg-emerald-400/20 text-emerald-200 ring-emerald-400/40' : ($isQuestioned ? 'bg-amber-400/20 text-amber-200 ring-amber-400/40' : ($isSubmitted ? 'bg-sky-400/20 text-sky-200 ring-sky-400/40' : 'bg-white/10 text-white/80 ring-white/15')) }}">
                            Status: {{ $check ? $check->status->label() : 'Not submitted' }}
                        </span>
                    </div>
                    <h2 class="mt-2.5 text-lg font-extrabold tracking-tight text-white sm:text-xl">
                        {{ $isAccepted ? 'Identity & Biometric Verification Approved' : ($isSubmitted ? 'Compliance Dossier Under Staff Review' : 'Identity, Document & Liveness Verification') }}
                    </h2>
                    <p class="mt-1 max-w-2xl text-xs leading-relaxed text-slate-300">
                        {{ $organization
                            ? 'Name the company, provide registration credentials, list beneficial owners, and complete the representative face liveness scan.'
                            : 'Verify your legal profile, government identification details, and 3D biometric face liveness to clear your Emerald Mint book.' }}
                    </p>
                </div>

                <div class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-xs">
                    <span class="flex size-10 items-center justify-center rounded-xl {{ $hasLiveness ? 'bg-emerald-400/20 text-emerald-300' : 'bg-white/10 text-slate-300' }}">
                        @include('partials.desk.icon', ['name' => 'shield', 'class' => 'size-5'])
                    </span>
                    <div>
                        <p class="text-[10px] font-bold tracking-[0.14em] text-slate-300 uppercase">Biometric Liveness</p>
                        <p data-liveness-header-badge class="mt-0.5 text-xs font-bold {{ $hasLiveness ? 'text-emerald-300' : 'text-amber-300' }}">
                            {{ $hasLiveness ? 'Face Liveness Verified' : 'Scan Required / Ready' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- High-tech Steps Progress Map --}}
        <div class="relative border-t border-slate-100 bg-gradient-to-r from-slate-50 via-white to-slate-50 p-4 sm:p-5">
            {{-- Connecting progress track line (desktop) --}}
            <div class="pointer-events-none absolute top-1/2 right-10 left-10 hidden -translate-y-1/2 h-1 bg-slate-200/80 sm:block">
                @php
                    $trackWidth = $isAccepted ? '100%' : ($isSubmitted ? '75%' : ($hasLiveness ? '55%' : '15%'));
                @endphp
                <div data-stepper-track class="h-full bg-gradient-to-r from-desk-teal to-emerald-400 transition-all duration-700 shadow-[0_0_12px_rgba(16,185,129,0.5)]" style="width: {{ $trackWidth }}"></div>
            </div>

            <div class="relative grid gap-3 sm:grid-cols-4 sm:gap-4">
                {{-- Step 1 --}}
                <div data-stepper-card="1" class="group relative flex items-center gap-3.5 rounded-2xl border border-emerald-500/30 bg-white p-3.5 shadow-sm transition hover:shadow-md hover:border-emerald-500/50">
                    <div data-stepper-icon="1" class="relative flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-desk-navy to-[#0b332d] text-emerald-300 shadow-sm ring-2 ring-emerald-400/30">
                        <span class="text-xs font-black">01</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-extrabold tracking-tight text-slate-900">Legal Profile</p>
                            <span data-stepper-badge="1" class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[9px] font-bold tracking-wider text-desk-teal uppercase ring-1 ring-emerald-200/80">Active</span>
                        </div>
                        <p class="truncate text-[11px] font-medium text-slate-500">{{ $organization ? 'Corporate entity & UBOs' : 'Name, DOB & residence' }}</p>
                    </div>
                </div>

                {{-- Step 2 --}}
                <div data-stepper-card="2" class="group relative flex items-center gap-3.5 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-sm transition hover:shadow-md hover:border-slate-300">
                    <div data-stepper-icon="2" class="relative flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-white shadow-sm ring-1 ring-slate-800">
                        <span class="text-xs font-black">02</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-extrabold tracking-tight text-slate-900">ID Credentials</p>
                            <span data-stepper-badge="2" class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Step 2</span>
                        </div>
                        <p class="truncate text-[11px] font-medium text-slate-500">{{ $organization ? 'Registry extract & charter' : 'Passport / National ID' }}</p>
                    </div>
                </div>

                {{-- Step 3 --}}
                <div data-stepper-card="3" class="group relative flex items-center gap-3.5 rounded-2xl border {{ $hasLiveness ? 'border-emerald-500/40 bg-emerald-50/30' : 'border-slate-200/80 bg-white' }} p-3.5 shadow-sm transition hover:shadow-md">
                    <div data-stepper-icon="3" class="relative flex size-10 shrink-0 items-center justify-center rounded-xl {{ $hasLiveness ? 'bg-emerald-600 text-white shadow-[0_0_16px_rgba(16,185,129,0.35)]' : 'bg-slate-900 text-emerald-400' }} ring-1 ring-slate-800">
                        @if ($hasLiveness)
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                        @else
                            <span class="text-xs font-black">03</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-extrabold tracking-tight text-slate-900">Face &amp; Liveness</p>
                            @if ($hasLiveness)
                                <span data-stepper-badge="3" class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-[9px] font-bold tracking-wider text-emerald-800 uppercase">Verified</span>
                            @else
                                <span data-stepper-badge="3" class="rounded-md bg-amber-50 px-1.5 py-0.5 text-[9px] font-bold tracking-wider text-amber-700 uppercase ring-1 ring-amber-200">Step 3</span>
                            @endif
                        </div>
                        <p class="truncate text-[11px] font-medium text-slate-500">3D gesture verification</p>
                    </div>
                </div>

                {{-- Step 4 --}}
                <div class="group relative flex items-center gap-3.5 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-sm transition hover:shadow-md">
                    <div class="relative flex size-10 shrink-0 items-center justify-center rounded-xl {{ $isAccepted ? 'bg-emerald-600 text-white' : ($isSubmitted ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-500') }} ring-1 ring-slate-200">
                        @if ($isAccepted)
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                        @else
                            <span class="text-xs font-black">04</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-extrabold tracking-tight text-slate-900">Staff Clearance</p>
                            <span class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Final</span>
                        </div>
                        <p class="truncate text-[11px] font-medium text-slate-500">{{ $check ? $check->status->label() : 'Pending review' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($check && filled($check->staff_note))
        <div class="mb-6 flex items-start gap-3.5 rounded-2xl border border-amber-200 bg-amber-50/90 px-5 py-4 text-sm text-amber-950 shadow-2xs">
            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700">
                @include('partials.desk.icon', ['name' => 'bell', 'class' => 'size-4'])
            </span>
            <div>
                <p class="text-xs font-bold tracking-[0.12em] text-amber-800 uppercase">Compliance Officer Note</p>
                <p class="mt-1 font-semibold text-amber-950">{{ $check->staff_note }}</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('desk.identity.update') }}" enctype="multipart/form-data" class="mx-auto max-w-4xl space-y-6" data-identity-wizard data-editable="{{ $editable ? 'true' : 'false' }}" data-has-document="{{ filled($check?->document_path) ? 'true' : 'false' }}" data-initial-step="{{ $errors->hasAny(['legal_name', 'country', 'date_of_birth', 'nationality', 'occupation', 'address_line', 'city', 'registration_number', 'owners']) ? 1 : ($errors->hasAny(['document_type', 'document_number', 'issuing_country', 'document_expires_at', 'document_file']) ? 2 : ($errors->hasAny(['liveness_verified', 'liveness_reference']) ? 3 : 1)) }}">
        <datalist id="identity-countries">
            @foreach ($countries as $countryName)
                <option value="{{ $countryName }}"></option>
            @endforeach
        </datalist>
        @csrf

        {{-- Step 1: Legal Profile & Address --}}
        <section data-verify-step="1" class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-desk-navy text-xs font-extrabold text-emerald-300">01</span>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ $organization ? 'Business and representative details' : 'Personal details and home address' }}</h3>
                            <p class="text-xs text-slate-500">Enter your details exactly as they appear on your ID.</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">Step 1 of 3</span>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-slate-700 sm:col-span-2">
                        Legal name
                        <input
                            name="legal_name"
                            value="{{ old('legal_name', $check?->legal_name ?? '') }}"
                            placeholder="{{ $organization ? 'Emerald Treasury Holdings Ltd' : 'Full legal name as shown on passport' }}"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('legal_name') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-700">
                        {{ $organization ? 'Country of registration' : 'Country of residence' }}
                        <input
                            name="country"
                            list="identity-countries"
                            autocomplete="country-name"
                            value="{{ old('country', $check?->country ?? '') }}"
                            placeholder="Start typing a country"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('country') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    @if ($organization)
                    <label class="block text-xs font-semibold text-slate-700">
                        EIN / registration number
                        <input
                            type="text"
                            name="registration_number"
                            value="{{ old('registration_number', $check?->registration_number ?? '') }}"
                            placeholder="12-3456789"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('registration_number') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                        <p class="pt-2 text-xs font-bold tracking-[0.1em] text-slate-600 uppercase sm:col-span-2">About you, the account representative</p>
                    @endif

                    <label class="block text-xs font-semibold text-slate-700">
                        Date of birth
                        <input
                            type="date"
                            name="date_of_birth"
                            value="{{ old('date_of_birth', $check?->date_of_birth?->toDateString()) }}"
                            max="{{ now()->subYears(18)->toDateString() }}" autocomplete="bday"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('date_of_birth') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-700">
                        Nationality
                        <input
                            type="text"
                            name="nationality"
                            value="{{ old('nationality', $check?->nationality ?? '') }}"
                            placeholder="e.g. Nigerian"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('nationality') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-700">
                        Occupation
                        <input
                            type="text"
                            name="occupation"
                            value="{{ old('occupation', $check?->occupation ?? '') }}"
                            placeholder="e.g. Software engineer"
                            autocomplete="organization-title"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('occupation') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>


                    <p class="pt-2 text-xs font-bold tracking-[0.1em] text-slate-600 uppercase sm:col-span-2">{{ $organization ? 'Registered business address' : 'Home address' }}</p>

                    <label class="block text-xs font-semibold text-slate-700 sm:col-span-2">
                        Street address
                        <input
                            type="text"
                            name="address_line"
                            value="{{ old('address_line', $check?->address_line ?? '') }}"
                            placeholder="240 Greenwich Street"
                            autocomplete="address-line1"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('address_line') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-700 sm:col-span-2">
                        Apartment, suite, etc. <span class="font-normal text-slate-400">(optional)</span>
                        <input
                            type="text"
                            name="address_line_2"
                            value="{{ old('address_line_2', $check?->address_line_2 ?? '') }}"
                            autocomplete="address-line2"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('address_line_2') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-700">
                        City
                        <input
                            type="text"
                            name="city"
                            value="{{ old('city', $check?->city ?? '') }}"
                            autocomplete="address-level2"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('city') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-700">
                        State / region <span class="font-normal text-slate-400">(optional)</span>
                        <input
                            type="text"
                            name="state"
                            value="{{ old('state', $check?->state ?? '') }}"
                            autocomplete="address-level1"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('state') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-700">
                        Postal / ZIP code <span class="font-normal text-slate-400">(optional)</span>
                        <input
                            type="text"
                            name="postal_code"
                            value="{{ old('postal_code', $check?->postal_code ?? '') }}"
                            autocomplete="postal-code"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('postal_code') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                </div>

                @if ($organization)
                    <fieldset class="mt-5 grid gap-3 border-t border-slate-100 pt-5">
                        <legend class="text-xs font-bold tracking-[0.1em] text-slate-600 uppercase">Beneficial Owners & Control Persons</legend>
                        <p class="text-xs text-slate-500">List at least one director, beneficial owner (25%+ equity), or authorized signatory.</p>
                        @for ($index = 0; $index < 3; $index++)
                            <div class="grid gap-3 sm:grid-cols-2">
                                <input
                                    name="owners[{{ $index }}][name]"
                                    value="{{ old('owners.'.$index.'.name', $check?->owners[$index]['name'] ?? '') }}"
                                    placeholder="Owner name"
                                    @disabled(! $editable)
                                    class="h-11 rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 outline-none placeholder:font-normal placeholder:text-slate-400 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('owners.'.$index.'.name') || $errors->has('owners') ? 'border-red-400' : 'border-slate-200/90' }}"
                                >
                                <input
                                    name="owners[{{ $index }}][role]"
                                    value="{{ old('owners.'.$index.'.role', $check?->owners[$index]['role'] ?? '') }}"
                                    placeholder="Role (e.g. Managing Director, UBO)"
                                    @disabled(! $editable)
                                    class="h-11 rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 outline-none placeholder:font-normal placeholder:text-slate-400 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('owners.'.$index.'.role') ? 'border-red-400' : 'border-slate-200/90' }}"
                                >
                            </div>
                        @endfor
                    </fieldset>
                @endif

                @if ($editable)
                    <p data-step-error="1" class="mt-4 hidden rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-semibold text-red-600"></p>
                    <div class="mt-6 flex items-center justify-end border-t border-slate-100 pt-5">
                        <button
                            type="button"
                            data-verify-next="2"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600"
                        >
                            <span>Continue to ID document</span>
                            @include('partials.desk.icon', ['name' => 'arrow-right', 'class' => 'size-4'])
                        </button>
                    </div>
                @endif
            </section>

            {{-- Step 2: Government ID / Registry Credentials --}}
            <section data-verify-step="2" class="{{ $editable ? 'hidden ' : '' }}rounded-3xl border border-slate-200/90 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-desk-navy text-xs font-extrabold text-emerald-300">02</span>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ $organization ? 'Representative ID document' : 'Government ID document' }}</h3>
                            <p class="text-xs text-slate-500">A valid passport, national ID card or driver's licence.</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">Step 2 of 3</span>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-slate-700">
                        Document type
                        <select
                            name="document_type"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 outline-none"
                        >
                            @foreach ($documentTypes as $value => $typeLabel)
                                <option value="{{ $value }}" @selected($selectedDocType === $value)>{{ $typeLabel }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block text-xs font-semibold text-slate-700">
                        Document number
                        <input
                            type="text"
                            name="document_number"
                            value="{{ old('document_number', $check?->document_number ?? '') }}"
                            placeholder="P94820144"
                            autocomplete="off"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 font-mono text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('document_number') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-700">
                        Issuing country
                        <input
                            type="text"
                            name="issuing_country"
                            list="identity-countries"
                            value="{{ old('issuing_country', $check?->issuing_country ?? '') }}"
                            placeholder="Start typing a country"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('issuing_country') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-700">
                        Expiry date
                        <input
                            type="date"
                            name="document_expires_at"
                            value="{{ old('document_expires_at', $check?->document_expires_at?->toDateString()) }}"
                            min="{{ now()->addDay()->toDateString() }}"
                            @disabled(! $editable)
                            class="mt-1.5 h-11 w-full rounded-xl border bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 shadow-2xs outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 disabled:opacity-60 {{ $errors->has('document_expires_at') ? 'border-red-400' : 'border-slate-200/90' }}"
                        >
                    </label>

                </div>

                <div class="mt-5">
                    <label @class([
                        'group relative flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border border-dashed bg-slate-50/60 px-4 py-8 text-center transition hover:border-desk-teal hover:bg-emerald-50/30',
                        'border-red-400' => $errors->has('document_file'),
                        'border-slate-300' => ! $errors->has('document_file'),
                    ])>
                        <input type="file" name="document_file" accept=".jpg,.jpeg,.png,.pdf" class="sr-only" data-doc-upload="front" @disabled(! $editable)>
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-white text-desk-navy shadow-2xs ring-1 ring-slate-200/80 group-hover:text-desk-teal">
                            @include('partials.desk.icon', ['name' => 'upload', 'class' => 'size-5'])
                        </span>
                        <span class="text-sm font-bold text-slate-900">{{ filled($check?->document_path) ? 'Replace your ID photo or scan' : 'Upload a photo or scan of your ID' }}</span>
                        <span data-doc-upload-label="front" class="text-xs text-slate-500">
                            {{ filled($check?->document_path) ? 'We already have a copy on file. Upload a new one only if it has changed.' : 'JPG, PNG or PDF, up to 8 MB. For a passport, use the photo page.' }}
                        </span>
                    </label>
                    @error('document_file')
                        <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-3 flex items-center gap-1.5 text-[11px] text-slate-500">
                        @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-3.5'])
                        Your document is encrypted and only seen by our verification team.
                    </p>
                </div>

                @if ($editable)
                    <p data-step-error="2" class="mt-4 hidden rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-semibold text-red-600"></p>
                    <div class="mt-6 flex items-center justify-between gap-3 border-t border-slate-100 pt-5">
                        <button
                            type="button"
                            data-verify-prev="1"
                            class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                        >
                            ← Back to Legal Profile
                        </button>
                        <button
                            type="button"
                            data-verify-next="3"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600"
                        >
                            <span>Continue to Face &amp; Liveness</span>
                            @include('partials.desk.icon', ['name' => 'arrow-right', 'class' => 'size-4'])
                        </button>
                    </div>
                @endif
            </section>

        {{-- Step 3: Biometric Face & Liveness Check + Submit --}}
        <div data-verify-step="3" class="{{ $editable ? 'hidden ' : '' }}space-y-6">
            <section
                data-liveness-widget
                data-verified="{{ $hasLiveness ? 'true' : 'false' }}"
                class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-sm"
            >
                <div class="border-b border-slate-100 p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex size-9 items-center justify-center rounded-xl bg-desk-navy text-xs font-extrabold text-emerald-300">03</span>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Biometric Face & Liveness Check</h3>
                                <p class="text-xs text-slate-500">Interactive gesture verification (Nod, Blink, Turn, Smile)</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">Step 3 of 3</span>
                    </div>
                </div>

                <div class="p-6">
                    <input type="hidden" name="liveness_verified" data-liveness-input value="{{ $hasLiveness ? '1' : '0' }}">
                    <input type="hidden" name="liveness_reference" data-liveness-ref value="{{ $livenessRef }}">

                    {{-- Summary Card on the page --}}
                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/80 p-5 text-center">
                        <div class="mx-auto flex size-16 items-center justify-center rounded-2xl {{ $hasLiveness ? 'bg-emerald-500/10 text-emerald-600 ring-2 ring-emerald-500/30' : 'bg-desk-navy text-emerald-300' }}">
                            @include('partials.desk.icon', ['name' => 'shield', 'class' => 'size-8'])
                        </div>
                        <p class="mt-3 text-sm font-bold text-slate-900" data-liveness-card-title>
                            {{ $hasLiveness ? 'Liveness Verification Passed' : 'Active Biometric Verification Required' }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500" data-liveness-card-subtitle>
                            {{ $hasLiveness ? 'Reference: '.($livenessRef ?: 'BIO-VERIFIED') : 'You will be prompted to nod, blink, turn your head, and smile with voice guidance.' }}
                        </p>

                        <div class="mt-4 grid grid-cols-4 gap-1.5 text-center">
                            <div data-liveness-summary-step="1" class="rounded-lg border px-2 py-1.5 text-[10px] font-bold {{ $hasLiveness ? 'border-emerald-300 bg-emerald-50 text-desk-teal' : 'border-slate-200 bg-white text-slate-500' }}">
                                1. Nod
                            </div>
                            <div data-liveness-summary-step="2" class="rounded-lg border px-2 py-1.5 text-[10px] font-bold {{ $hasLiveness ? 'border-emerald-300 bg-emerald-50 text-desk-teal' : 'border-slate-200 bg-white text-slate-500' }}">
                                2. Blink
                            </div>
                            <div data-liveness-summary-step="3" class="rounded-lg border px-2 py-1.5 text-[10px] font-bold {{ $hasLiveness ? 'border-emerald-300 bg-emerald-50 text-desk-teal' : 'border-slate-200 bg-white text-slate-500' }}">
                                3. Turn
                            </div>
                            <div data-liveness-summary-step="4" class="rounded-lg border px-2 py-1.5 text-[10px] font-bold {{ $hasLiveness ? 'border-emerald-300 bg-emerald-50 text-desk-teal' : 'border-slate-200 bg-white text-slate-500' }}">
                                4. Smile
                            </div>
                        </div>

                        @if ($editable)
                            <button
                                type="button"
                                data-liveness-start
                                class="mt-5 inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-desk-navy bg-desk-navy px-4 text-xs font-bold text-white shadow-2xs transition hover:bg-slate-800"
                            >
                                @include('partials.desk.icon', ['name' => 'shield', 'class' => 'size-4 text-emerald-300'])
                                <span data-liveness-btn-label>{{ $hasLiveness ? 'Re-run Biometric Liveness Check' : 'Start Biometric Liveness Check' }}</span>
                            </button>
                        @endif
                    </div>

                    <p class="mt-3 text-[11px] leading-relaxed text-slate-500 text-center">
                        Requires camera permissions. Includes real-time gesture tracking and voice narration.
                    </p>
                </div>

                {{-- Fullscreen Focus Modal for Biometric Liveness --}}
                <div
                    data-liveness-modal
                    class="fixed inset-0 z-50 hidden flex-col items-center justify-center bg-slate-950/90 p-4 backdrop-blur-md sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Biometric Liveness Verification"
                >
                    <div class="relative flex w-full max-w-xl flex-col overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-b from-slate-900 via-desk-navy to-slate-950 p-6 text-white shadow-2xl">
                        {{-- Modal Header --}}
                        <div class="flex items-center justify-between border-b border-white/10 pb-4">
                            <div class="flex items-center gap-2.5">
                                <span class="flex size-8 items-center justify-center rounded-xl bg-emerald-500/20 text-emerald-400 ring-1 ring-emerald-500/30">
                                    @include('partials.desk.icon', ['name' => 'shield', 'class' => 'size-4'])
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-white tracking-wide">Biometric Liveness Scanner</h3>
                                    <p class="text-[11px] text-slate-400">Follow the spoken & visual cues</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-liveness-mute
                                    class="inline-flex size-8 items-center justify-center rounded-lg border border-white/15 bg-white/5 text-slate-300 transition hover:bg-white/10 hover:text-white"
                                    title="Toggle Voice Guidance"
                                >
                                    <span data-mute-icon>🔊</span>
                                </button>
                                <button
                                    type="button"
                                    data-liveness-close
                                    class="inline-flex size-8 items-center justify-center rounded-lg border border-white/15 bg-white/5 text-slate-300 transition hover:bg-white/10 hover:text-white"
                                    aria-label="Cancel"
                                >
                                    ✕
                                </button>
                            </div>
                        </div>

                        {{-- Modal Viewport with Oval Frame & Gestures --}}
                        <div class="relative mt-5 aspect-[4/3] w-full overflow-hidden rounded-2xl bg-black ring-1 ring-white/10">
                            <video
                                data-liveness-video
                                autoplay
                                playsinline
                                muted
                                class="hidden h-full w-full object-cover [transform:scaleX(-1)]"
                            ></video>
                            <canvas data-liveness-canvas class="hidden"></canvas>

                            {{-- Fallback graphic if camera stream is blocked --}}
                            <div data-liveness-backdrop class="absolute inset-0 flex flex-col items-center justify-center bg-[radial-gradient(circle_at_50%_40%,rgba(16,185,129,0.18),rgba(3,15,18,0.98)_75%)] text-center p-4">
                                <div class="text-slate-400 text-xs">
                                    <p class="font-bold text-white">Camera Access Required</p>
                                    <p class="mt-1">Please allow camera permissions to capture gestures.</p>
                                </div>
                            </div>

                            {{-- Biometric Oval Guide --}}
                            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                                <div data-liveness-oval class="relative flex h-56 w-44 items-center justify-center rounded-[999px] border-2 border-emerald-400/70 shadow-[0_0_50px_rgba(16,185,129,0.35)] transition-all duration-300">
                                    {{-- Scanning laser line --}}
                                    <div data-liveness-laser class="pointer-events-none absolute inset-x-2 top-1/2 hidden h-0.5 -translate-y-1/2 bg-gradient-to-r from-transparent via-emerald-300 to-transparent shadow-[0_0_14px_#34d399]"></div>
                                    {{-- Active Gesture Icon Overlay --}}
                                    <div data-liveness-gesture-icon class="text-4xl filter drop-shadow-md transition-transform duration-300">
                                        👤
                                    </div>
                                </div>
                            </div>

                            {{-- Top HUD info --}}
                            <div class="pointer-events-none absolute inset-x-4 top-4 flex items-center justify-between text-xs">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-black/70 px-3 py-1 font-mono text-[11px] font-bold tracking-wider text-emerald-400 uppercase backdrop-blur-md">
                                    <span data-liveness-dot class="size-2 rounded-full bg-amber-400"></span>
                                    <span data-liveness-mode>AWAITING GESTURE</span>
                                </span>
                                <span data-liveness-confidence class="rounded-full bg-black/70 px-3 py-1 font-mono text-[11px] font-semibold text-slate-300 backdrop-blur-md">
                                    Motion: 0%
                                </span>
                            </div>

                            {{-- Bottom Instruction Banner --}}
                            <div class="absolute inset-x-4 bottom-4 rounded-2xl bg-black/80 p-4 text-center backdrop-blur-md ring-1 ring-white/10">
                                <p data-liveness-prompt class="text-sm font-extrabold tracking-wide text-white">
                                    Position your face inside the green oval to begin
                                </p>
                                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-white/10">
                                    <div
                                        data-liveness-progress
                                        class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-300 transition-all duration-300"
                                        style="width: 0%"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        {{-- Gesture Checklist --}}
                        <div class="mt-4 grid grid-cols-4 gap-2 text-center text-xs">
                            <div data-liveness-modal-step="1" class="flex flex-col items-center justify-center gap-1 rounded-xl border border-white/10 bg-white/5 p-2 transition">
                                <span class="text-base">🙇</span>
                                <span class="font-bold">1. Nod</span>
                            </div>
                            <div data-liveness-modal-step="2" class="flex flex-col items-center justify-center gap-1 rounded-xl border border-white/10 bg-white/5 p-2 transition">
                                <span class="text-base">👁️</span>
                                <span class="font-bold">2. Blink</span>
                            </div>
                            <div data-liveness-modal-step="3" class="flex flex-col items-center justify-center gap-1 rounded-xl border border-white/10 bg-white/5 p-2 transition">
                                <span class="text-base">↔️</span>
                                <span class="font-bold">3. Turn</span>
                            </div>
                            <div data-liveness-modal-step="4" class="flex flex-col items-center justify-center gap-1 rounded-xl border border-white/10 bg-white/5 p-2 transition">
                                <span class="text-base">😊</span>
                                <span class="font-bold">4. Smile</span>
                            </div>
                        </div>

                        {{-- Action buttons --}}
                        <div class="mt-4 flex items-center justify-end gap-3">
                            <button
                                type="button"
                                data-liveness-close
                                class="inline-flex h-10 items-center justify-center rounded-xl border border-white/20 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20"
                            >
                                Cancel Check
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Final Review & Submission Box --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900">Compliance Attestation & Submission</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                    By submitting this verification dossier, you confirm that the legal entity details, beneficial ownership records, and biometric liveness session belong to the authorized account holder.
                </p>

                @if ($errors->any())
                    <p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-semibold text-red-600">{{ $errors->first() }}</p>
                @endif

                @if ($editable)
                    <p data-step-error="3" class="mt-4 hidden rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-semibold text-red-600"></p>
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                        <button
                            type="button"
                            data-verify-prev="2"
                            class="inline-flex h-12 items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                        >
                            ← Back to ID Credentials
                        </button>
                        <button
                            type="submit"
                            data-verify-submit
                            class="inline-flex h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-desk-teal px-6 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-600"
                        >
                            <span>Submit for review</span>
                            @include('partials.desk.icon', ['name' => 'arrow-right', 'class' => 'size-4'])
                        </button>
                    </div>
                @else
                    <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs font-semibold text-desk-teal">
                        Your identity verification has been accepted by compliance staff and is locked against edits.
                    </div>
                @endif
            </section>
        </div>
    </form>
</x-desk-page>
@endsection
