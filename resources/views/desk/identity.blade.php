@extends('layouts.app')

@section('title', 'Verification — Emerald Mint')

@section('content')
@php
    $status = $check?->status;
    $documentLabel = fn (?string $type): string => $documentTypes[$type] ?? 'ID document';
    $field = 'h-11 w-full rounded-xl border bg-white px-3.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15';
    $select = $field.' select-chevron appearance-none pr-10';
    $fieldState = fn (string $name): string => $errors->has($name) ? 'border-rose-400' : 'border-slate-300';
    $label = 'mb-1.5 block text-sm font-medium text-slate-800';

    $stepOf = function (string $key): int {
        return match (true) {
            str_starts_with($key, 'document_'), $key === 'issuing_country' => 2,
            $key === 'selfie_file', $key === 'consent' => 3,
            default => 1,
        };
    };
    $initialStep = $errors->any() ? min(array_map($stepOf, $errors->keys())) : 1;

    $nationality = old('nationality', $check?->nationality);
    $countryOptions = $countries;
    if (filled($nationality) && ! in_array($nationality, $countryOptions, true)) {
        array_unshift($countryOptions, $nationality);
    }

    $summary = $check ? array_filter([
        'Legal name' => $check->legal_name,
        'Date of birth' => $check->date_of_birth?->format('F j, Y'),
        'Citizenship' => $check->nationality,
        'Home address' => implode(', ', array_filter([$check->address_line, $check->address_line_2, $check->city, $check->state, $check->postal_code, $check->country])),
        'Tax ID' => $check->maskedTaxId(),
        'Photo ID' => filled($check->document_type) ? $documentLabel($check->document_type).(filled($check->document_number) ? ' ending '.substr((string) $check->document_number, -4) : '') : null,
        'Selfie' => filled($check->selfie_path) ? 'Taken '.$check->selfie_captured_at?->format('F j, Y') : null,
    ], fn ($value): bool => filled($value)) : [];
@endphp

<x-desk-page title="Verification" lede="Confirm who you are so we can open and protect your account.">
    @include('partials.desk.flash')

    @if (! $editable)
        {{-- Nothing for the customer to do: show where the review stands --}}
        @php
            $accepted = $status === \App\IdentityStatus::Accepted;
        @endphp
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
            <section class="desk-enter rounded-2xl border border-slate-200/90 bg-white p-6 shadow-2xs" aria-labelledby="identity-status-heading">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <span @class(['inline-flex size-12 shrink-0 items-center justify-center rounded-2xl', 'bg-emerald-100 text-emerald-700' => $accepted, 'bg-sky-100 text-sky-700' => ! $accepted])>
                        @include('partials.desk.icon', ['name' => $accepted ? 'shield' : 'history'])
                    </span>
                    <div class="min-w-0">
                        <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1', 'bg-emerald-50 text-emerald-700 ring-emerald-200' => $accepted, 'bg-sky-50 text-sky-700 ring-sky-200' => ! $accepted])>
                            <span @class(['size-1.5 rounded-full', 'bg-emerald-500' => $accepted, 'bg-sky-500 animate-pulse' => ! $accepted])></span>
                            {{ $accepted ? 'Verified' : 'In review' }}
                        </span>
                        <h2 id="identity-status-heading" class="mt-2 text-lg font-bold text-slate-900">{{ $accepted ? 'Your identity is verified' : 'We are reviewing your identity' }}</h2>
                        <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-600">
                            @if ($accepted)
                                Thanks for confirming who you are. You do not need to do anything else here.
                            @else
                                You do not need to do anything right now. Our team checks the details from your application, and most reviews finish within one business day. If we need a photo of your ID or a selfie, we will email you and ask for it on this page.
                            @endif
                        </p>
                    </div>
                </div>

                <ol class="mt-6 grid gap-3 border-t border-slate-100 pt-5 sm:grid-cols-3">
                    @foreach ([
                        ['Details submitted', true, $check?->created_at?->format('M j, Y')],
                        ['Review by our team', $accepted, $accepted ? $check?->reviewed_at?->format('M j, Y') : 'In progress'],
                        ['Identity verified', $accepted, $accepted ? 'Complete' : 'Next'],
                    ] as $index => [$stepLabel, $done, $note])
                        <li class="flex items-center gap-3 sm:flex-col sm:items-start">
                            <span @class([
                                'inline-flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                'bg-emerald-500 text-white' => $done,
                                'bg-white text-sky-700 ring-2 ring-sky-400' => ! $done && $index === 1,
                                'bg-white text-slate-400 ring-2 ring-slate-200' => ! $done && $index !== 1,
                            ])>
                                @if ($done)
                                    @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-4'])
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>
                            <span>
                                <span class="block text-sm font-semibold text-slate-900">{{ $stepLabel }}</span>
                                <span class="block text-xs text-slate-500">{{ $note }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <aside class="rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-bold text-slate-900">What we have on file</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Something wrong? <a href="{{ route('desk.support') }}" class="font-semibold text-desk-teal hover:underline">Contact support</a>.</p>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ($summary as $summaryLabel => $value)
                        <div class="grid grid-cols-[8rem_minmax(0,1fr)] gap-3 px-5 py-3">
                            <dt class="text-xs text-slate-500">{{ $summaryLabel }}</dt>
                            <dd class="text-sm font-medium text-slate-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="flex items-start gap-2 px-5 py-4 text-[11px] leading-relaxed text-slate-400">
                    @include('partials.desk.icon', ['name' => 'lock', 'class' => 'mt-px size-3.5 shrink-0'])
                    Your ID, selfie and tax ID are encrypted and only seen by our verification team.
                </p>
            </aside>
        </div>
    @else
        {{-- Customer has something to do --}}
        @if ($status === \App\IdentityStatus::NeedsInformation || $status === \App\IdentityStatus::Declined)
            @php($declined = $status === \App\IdentityStatus::Declined)
            <div @class(['mb-6 flex items-start gap-3 rounded-2xl border px-5 py-4', 'border-amber-200 bg-amber-50' => ! $declined, 'border-rose-200 bg-rose-50' => $declined]) role="alert">
                <span @class(['inline-flex size-9 shrink-0 items-center justify-center rounded-xl', 'bg-amber-100 text-amber-700' => ! $declined, 'bg-rose-100 text-rose-700' => $declined])>
                    @include('partials.desk.icon', ['name' => $declined ? 'verify' : 'upload'])
                </span>
                <div class="min-w-0 text-sm">
                    <p class="font-bold text-slate-900">{{ $declined ? 'We could not verify your identity' : 'We need a little more information' }}</p>
                    @if (filled($check?->staff_note))
                        <p class="mt-1 text-slate-700"><span class="font-semibold">From our team:</span> {{ $check->staff_note }}</p>
                    @endif
                    <p class="mt-1 text-slate-600">Check your details, add a photo of your ID and take a quick selfie. It takes about 3 minutes.</p>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('desk.identity.update') }}" enctype="multipart/form-data" novalidate
            data-identity-form data-initial-step="{{ $initialStep }}" data-has-document="{{ filled($check?->document_path) ? 'true' : 'false' }}" data-has-selfie="{{ filled($check?->selfie_path) ? 'true' : 'false' }}"
            class="mx-auto max-w-3xl">
            @csrf

            {{-- Stepper --}}
            <ol class="mb-6 grid grid-cols-3 gap-2" aria-label="Verification steps">
                @foreach (['Your details', 'Photo ID', 'Selfie'] as $index => $stepName)
                    <li data-stepper="{{ $index + 1 }}" class="group">
                        <span class="block h-1.5 rounded-full bg-slate-200 transition-colors group-data-[state=done]:bg-desk-teal group-data-[state=current]:bg-desk-teal"></span>
                        <span class="mt-2 flex items-center gap-1.5 text-xs font-semibold text-slate-400 group-data-[state=current]:text-slate-900 group-data-[state=done]:text-slate-600">
                            <span class="hidden sm:inline">Step {{ $index + 1 }} ·</span> {{ $stepName }}
                        </span>
                    </li>
                @endforeach
            </ol>

            {{-- Step 1: details --}}
            <section data-step="1" class="identity-step rounded-2xl border border-slate-200/90 bg-white shadow-2xs" aria-labelledby="step-1-heading">
                <header class="border-b border-slate-100 px-6 py-5">
                    <h2 id="step-1-heading" class="text-lg font-bold text-slate-900">Confirm your details</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Enter them exactly as they appear on your ID.</p>
                </header>
                <div class="grid gap-5 px-6 py-6 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="legal_name" class="{{ $label }}">Full legal name</label>
                        <input id="legal_name" name="legal_name" value="{{ old('legal_name', $check?->legal_name ?? auth()->user()->name) }}" autocomplete="name" required class="{{ $field }} {{ $fieldState('legal_name') }}">
                        <p class="mt-1 text-xs text-slate-500">Use the name on your passport.</p>
                        @error('legal_name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="date_of_birth" class="{{ $label }}">Date of birth</label>
                        <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth', $check?->date_of_birth?->toDateString()) }}" max="{{ now()->subYears(18)->toDateString() }}" autocomplete="bday" required class="{{ $field }} {{ $fieldState('date_of_birth') }}">
                        @error('date_of_birth') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nationality" class="{{ $label }}">Citizenship</label>
                        <select data-native-select id="nationality" name="nationality" required class="{{ $select }} {{ $fieldState('nationality') }}">
                            <option value="">Select a country</option>
                            @foreach ($countryOptions as $countryName)
                                <option value="{{ $countryName }}" @selected($nationality === $countryName)>{{ $countryName }}</option>
                            @endforeach
                        </select>
                        @error('nationality') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="occupation" class="{{ $label }}">Occupation <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="occupation" name="occupation" value="{{ old('occupation', $check?->occupation) }}" autocomplete="organization-title" class="{{ $field }} {{ $fieldState('occupation') }}">
                    </div>

                    <fieldset class="grid gap-5 border-t border-slate-100 pt-5 sm:col-span-2 sm:grid-cols-2">
                        <legend class="sr-only">Home address</legend>
                        <p class="text-sm font-semibold text-slate-900 sm:col-span-2">Home address</p>
                        <div class="sm:col-span-2">
                            <label for="country" class="{{ $label }}">Country</label>
                            <select data-native-select id="country" name="country" autocomplete="country-name" required class="{{ $select }} {{ $fieldState('country') }}">
                                <option value="">Select a country</option>
                                @foreach ($countries as $countryName)
                                    <option value="{{ $countryName }}" @selected(old('country', $check?->country) === $countryName)>{{ $countryName }}</option>
                                @endforeach
                            </select>
                            @error('country') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address_line" class="{{ $label }}">Street address</label>
                            <input id="address_line" name="address_line" value="{{ old('address_line', $check?->address_line) }}" autocomplete="address-line1" required class="{{ $field }} {{ $fieldState('address_line') }}">
                            @error('address_line') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address_line_2" class="{{ $label }}">Apartment, suite, unit <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="address_line_2" name="address_line_2" value="{{ old('address_line_2', $check?->address_line_2) }}" autocomplete="address-line2" class="{{ $field }} {{ $fieldState('address_line_2') }}">
                        </div>
                        <div class="sm:col-span-2 grid gap-5 sm:grid-cols-3">
                            <div>
                                <label for="city" class="{{ $label }}">City</label>
                                <input id="city" name="city" value="{{ old('city', $check?->city) }}" autocomplete="address-level2" required class="{{ $field }} {{ $fieldState('city') }}">
                                @error('city') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="state" class="{{ $label }}">State / province</label>
                                <input id="state" name="state" value="{{ old('state', $check?->state) }}" autocomplete="address-level1" class="{{ $field }} {{ $fieldState('state') }}">
                            </div>
                            <div>
                                <label for="postal_code" class="{{ $label }}">ZIP / postal code</label>
                                <input id="postal_code" name="postal_code" value="{{ old('postal_code', $check?->postal_code) }}" autocomplete="postal-code" class="{{ $field }} {{ $fieldState('postal_code') }}">
                            </div>
                        </div>
                    </fieldset>

                    @if ($organization)
                        <fieldset class="grid gap-4 border-t border-slate-100 pt-5 sm:col-span-2">
                            <legend class="sr-only">Business</legend>
                            <p class="text-sm font-semibold text-slate-900">Business</p>
                            <div>
                                <label for="registration_number" class="{{ $label }}">EIN or registration number</label>
                                <input id="registration_number" name="registration_number" value="{{ old('registration_number', $check?->registration_number) }}" required class="{{ $field }} {{ $fieldState('registration_number') }}">
                                @error('registration_number') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <p class="{{ $label }}">Owners and directors</p>
                                <p class="-mt-1 mb-2 text-xs text-slate-500">List everyone who owns 25% or more, and at least one person who controls the business.</p>
                                <div class="grid gap-2">
                                    @for ($index = 0; $index < 3; $index++)
                                        <div class="grid gap-2 sm:grid-cols-2">
                                            <input name="owners[{{ $index }}][name]" value="{{ old('owners.'.$index.'.name', $check?->owners[$index]['name'] ?? '') }}" placeholder="Full name" aria-label="Owner {{ $index + 1 }} name" @if ($index === 0) required @endif class="{{ $field }} {{ $fieldState('owners.'.$index.'.name') }}">
                                            <input name="owners[{{ $index }}][role]" value="{{ old('owners.'.$index.'.role', $check?->owners[$index]['role'] ?? '') }}" placeholder="Role, for example Director" aria-label="Owner {{ $index + 1 }} role" @if ($index === 0) required @endif class="{{ $field }} {{ $fieldState('owners.'.$index.'.role') }}">
                                        </div>
                                    @endfor
                                </div>
                                @error('owners') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </fieldset>
                    @endif
                </div>
                <footer class="flex items-center justify-between gap-3 border-t border-slate-100 px-6 py-4">
                    <p data-step-error class="text-xs font-medium text-rose-600" role="alert"></p>
                    <button type="button" data-next class="inline-flex h-11 items-center gap-1.5 rounded-xl bg-desk-navy px-5 text-sm font-bold text-white transition hover:bg-slate-800">
                        Continue to ID document
                        @include('partials.desk.icon', ['name' => 'chevron-right', 'class' => 'size-4'])
                    </button>
                </footer>
            </section>

            {{-- Step 2: photo ID --}}
            <section data-step="2" class="identity-step rounded-2xl border border-slate-200/90 bg-white shadow-2xs" aria-labelledby="step-2-heading">
                <header class="border-b border-slate-100 px-6 py-5">
                    <h2 id="step-2-heading" class="text-lg font-bold text-slate-900">Add your photo ID</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Use a valid, government-issued ID with your photo on it.</p>
                </header>
                <div class="grid gap-5 px-6 py-6 sm:grid-cols-2">
                    <fieldset class="sm:col-span-2">
                        <legend class="{{ $label }}">Type of ID</legend>
                        <div class="grid gap-2 sm:grid-cols-3">
                            @foreach ($documentTypes as $value => $typeLabel)
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 px-3.5 py-3 text-sm font-medium text-slate-800 transition has-[:checked]:border-desk-teal has-[:checked]:bg-emerald-50/60 has-[:checked]:ring-2 has-[:checked]:ring-desk-teal/20 hover:border-slate-400">
                                    <input type="radio" name="document_type" value="{{ $value }}" @checked(old('document_type', $check?->document_type ?? 'passport') === $value) class="size-4 accent-desk-teal">
                                    {{ $typeLabel }}
                                </label>
                            @endforeach
                        </div>
                        @error('document_type') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </fieldset>
                    <div>
                        <label for="document_number" class="{{ $label }}">Document number</label>
                        <input id="document_number" name="document_number" value="{{ old('document_number', $check?->document_number) }}" autocomplete="off" spellcheck="false" required class="{{ $field }} {{ $fieldState('document_number') }} font-mono uppercase">
                        @error('document_number') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="document_expires_at" class="{{ $label }}">Expiry date</label>
                        <input id="document_expires_at" type="date" name="document_expires_at" value="{{ old('document_expires_at', $check?->document_expires_at?->toDateString()) }}" min="{{ now()->addDay()->toDateString() }}" required class="{{ $field }} {{ $fieldState('document_expires_at') }}">
                        @error('document_expires_at') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="issuing_country" class="{{ $label }}">Issuing country</label>
                        <select data-native-select id="issuing_country" name="issuing_country" required class="{{ $select }} {{ $fieldState('issuing_country') }}">
                            <option value="">Select a country</option>
                            @foreach ($countries as $countryName)
                                <option value="{{ $countryName }}" @selected(old('issuing_country', $check?->issuing_country) === $countryName)>{{ $countryName }}</option>
                            @endforeach
                        </select>
                        @error('issuing_country') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <p class="{{ $label }}">Upload a photo or scan of your ID</p>
                        <label data-dropzone class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-6 py-8 text-center transition hover:border-desk-teal hover:bg-emerald-50/40 {{ $errors->has('document_file') ? 'border-rose-300 bg-rose-50/40' : 'border-slate-300 bg-slate-50/60' }}">
                            <span class="inline-flex size-11 items-center justify-center rounded-full bg-white text-desk-teal shadow-2xs ring-1 ring-slate-200">
                                @include('partials.desk.icon', ['name' => 'upload'])
                            </span>
                            <span data-dropzone-label class="text-sm font-semibold text-slate-900">
                                {{ filled($check?->document_path) ? 'A document is already on file. Choose a file to replace it.' : 'Choose a file or drag it here' }}
                            </span>
                            <span class="text-xs text-slate-500">JPG, PNG or PDF, up to 8 MB</span>
                            <input type="file" name="document_file" accept=".jpg,.jpeg,.png,.pdf,image/*" class="sr-only">
                        </label>
                        @error('document_file') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        <ul class="mt-3 grid gap-1.5 text-xs text-slate-600 sm:grid-cols-3">
                            @foreach (['All four corners in view', 'No glare or blur', 'Not expired'] as $tip)
                                <li class="flex items-center gap-1.5">
                                    @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-3.5 text-emerald-600'])
                                    {{ $tip }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-4">
                    <button type="button" data-back class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Back</button>
                    <p data-step-error class="text-xs font-medium text-rose-600" role="alert"></p>
                    <button type="button" data-next class="inline-flex h-11 items-center gap-1.5 rounded-xl bg-desk-navy px-5 text-sm font-bold text-white transition hover:bg-slate-800">
                        Continue to selfie
                        @include('partials.desk.icon', ['name' => 'chevron-right', 'class' => 'size-4'])
                    </button>
                </footer>
            </section>

            {{-- Step 3: selfie --}}
            <section data-step="3" class="identity-step rounded-2xl border border-slate-200/90 bg-white shadow-2xs" aria-labelledby="step-3-heading" data-selfie>
                <header class="border-b border-slate-100 px-6 py-5">
                    <h2 id="step-3-heading" class="text-lg font-bold text-slate-900">Take a selfie</h2>
                    <p class="mt-0.5 text-sm text-slate-500">We compare it with the photo on your ID to make sure it is really you.</p>
                </header>
                <div class="grid gap-6 px-6 py-6 sm:grid-cols-[13rem_minmax(0,1fr)] sm:items-center">
                    <div class="relative mx-auto aspect-[3/4] w-44 overflow-hidden rounded-[45%] bg-slate-100 ring-4 ring-slate-100 sm:w-full">
                        <img data-selfie-preview alt="Your selfie" class="hidden size-full object-cover">
                        <span data-selfie-placeholder class="absolute inset-0 flex items-center justify-center text-slate-300">
                            <svg class="size-24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><circle cx="12" cy="8.5" r="4" /><path stroke-linecap="round" d="M4.5 20.5c.9-3.6 4-5.5 7.5-5.5s6.6 1.9 7.5 5.5" /></svg>
                        </span>
                    </div>
                    <div>
                        <p data-selfie-status class="text-sm font-semibold text-slate-900">
                            {{ filled($check?->selfie_path) ? 'A selfie is already on file. You can take a new one.' : 'Before you start' }}
                        </p>
                        <ul class="mt-3 space-y-2 text-sm text-slate-600">
                            @foreach ([
                                ['Find good, even light', 'Face a window or lamp so your face is not in shadow.'],
                                ['Show your whole face', 'Remove sunglasses, hats and masks.'],
                                ['Look straight at the camera', 'Keep a neutral expression and hold still.'],
                            ] as [$tipTitle, $tipBody])
                                <li class="flex gap-2.5">
                                    @include('partials.desk.icon', ['name' => 'check', 'class' => 'mt-0.5 size-4 shrink-0 text-emerald-600'])
                                    <span><span class="font-medium text-slate-800">{{ $tipTitle }}.</span> {{ $tipBody }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-5 flex flex-wrap gap-2">
                            <button type="button" data-selfie-open class="inline-flex h-11 items-center gap-2 rounded-xl bg-desk-teal px-5 text-sm font-bold text-white transition hover:bg-emerald-600">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8.5A2.5 2.5 0 0 1 5.5 6h1.6l1.4-2h7l1.4 2h1.6A2.5 2.5 0 0 1 21 8.5v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 17.5v-9Z" /><circle cx="12" cy="13" r="3.5" /></svg>
                                <span data-selfie-open-label>{{ filled($check?->selfie_path) ? 'Take a new selfie' : 'Open camera' }}</span>
                            </button>
                        </div>
                        <div data-selfie-fallback class="mt-4 hidden rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-900 ring-1 ring-amber-200">
                            <p class="font-semibold">We could not open your camera.</p>
                            <p class="mt-0.5">Allow camera access in your browser and try again, or open this page on your phone and use its front camera.</p>
                            <label class="mt-2 inline-flex cursor-pointer items-center gap-1.5 font-bold text-amber-900 underline sm:hidden">
                                Use my phone's camera
                                <input type="file" accept="image/*" capture="user" data-selfie-native class="sr-only">
                            </label>
                        </div>
                        <input type="file" name="selfie_file" accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1" aria-hidden="true" data-selfie-input>
                        @error('selfie_file') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="border-t border-slate-100 px-6 py-5">
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="consent" value="1" @checked(old('consent')) required class="mt-0.5 size-4 shrink-0 rounded accent-desk-teal">
                        <span>I confirm these details are accurate, and I agree that Emerald Mint may use my ID and selfie to verify my identity as described in the <a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold text-desk-teal hover:underline">Privacy Policy</a>.</span>
                    </label>
                    @error('consent') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    <p class="mt-3 flex items-start gap-2 text-[11px] leading-relaxed text-slate-400">
                        @include('partials.desk.icon', ['name' => 'lock', 'class' => 'mt-px size-3.5 shrink-0'])
                        Your ID and selfie are encrypted and only seen by our verification team.
                    </p>
                </div>

                <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-4">
                    <button type="button" data-back class="inline-flex h-11 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Back</button>
                    <p data-step-error class="text-xs font-medium text-rose-600" role="alert"></p>
                    <button type="submit" class="inline-flex h-11 items-center gap-1.5 rounded-xl bg-desk-navy px-5 text-sm font-bold text-white transition hover:bg-slate-800">
                        Submit for review
                    </button>
                </footer>
            </section>
        </form>

        {{-- Camera --}}
        <div data-camera class="fixed inset-0 z-50 hidden flex-col bg-slate-950 text-white" role="dialog" aria-modal="true" aria-labelledby="camera-heading">
            <div class="flex items-center justify-between px-5 py-4">
                <h2 id="camera-heading" class="text-sm font-semibold">Take a selfie</h2>
                <button type="button" data-camera-close class="inline-flex size-10 items-center justify-center rounded-full text-white/70 transition hover:bg-white/10 hover:text-white" aria-label="Close camera">
                    @include('partials.desk.icon', ['name' => 'close'])
                </button>
            </div>

            <div class="relative mx-auto flex w-full max-w-md flex-1 items-center justify-center px-5">
                <div class="relative aspect-[3/4] w-full overflow-hidden rounded-3xl bg-black">
                    <video data-camera-video playsinline muted class="size-full -scale-x-100 object-cover"></video>
                    <img data-camera-shot alt="Selfie preview" class="absolute inset-0 hidden size-full object-cover">
                    {{-- Face guide --}}
                    <svg class="pointer-events-none absolute inset-0 size-full" viewBox="0 0 300 400" preserveAspectRatio="none" aria-hidden="true">
                        <defs>
                            <mask id="face-guide-mask">
                                <rect width="300" height="400" fill="white" />
                                <ellipse cx="150" cy="185" rx="98" ry="130" fill="black" />
                            </mask>
                        </defs>
                        <rect width="300" height="400" fill="rgba(2,6,23,0.62)" mask="url(#face-guide-mask)" />
                        <ellipse data-camera-guide cx="150" cy="185" rx="98" ry="130" fill="none" stroke="white" stroke-width="3" stroke-dasharray="6 6" class="transition-[stroke]" />
                    </svg>
                    <span data-camera-countdown class="absolute inset-0 hidden items-center justify-center text-7xl font-bold text-white drop-shadow-lg"></span>
                </div>
            </div>

            <div class="px-5 pt-5 pb-8 text-center">
                <p data-camera-prompt class="text-sm text-white/85" aria-live="polite">Starting your camera…</p>
                <div data-camera-live class="mt-5 flex justify-center">
                    <button type="button" data-camera-capture disabled class="inline-flex size-[4.5rem] items-center justify-center rounded-full bg-white ring-4 ring-white/30 transition hover:scale-105 disabled:opacity-40" aria-label="Take photo">
                        <span class="size-14 rounded-full border-2 border-slate-900/10 bg-white"></span>
                    </button>
                </div>
                <div data-camera-review class="mt-5 hidden justify-center gap-3">
                    <button type="button" data-camera-retake class="inline-flex h-11 items-center rounded-xl px-5 text-sm font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/10">Retake</button>
                    <button type="button" data-camera-use class="inline-flex h-11 items-center rounded-xl bg-desk-teal px-5 text-sm font-bold text-white transition hover:bg-emerald-500">Use this photo</button>
                </div>
            </div>
        </div>
    @endif
</x-desk-page>
@endsection

@if ($editable)
    @push('scripts')
        @vite('resources/js/identity-verification.js')
    @endpush
@endif
