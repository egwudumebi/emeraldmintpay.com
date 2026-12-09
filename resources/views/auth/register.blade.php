@extends('layouts.app')

@section('title', 'Open an Account — Emerald Mint')

@section('content')
    <x-auth-card
        title="Open an account"
        subtitle="We need a few details to verify who you are. Use your name exactly as it appears on your ID."
        :wide="true"
    >
        <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" class="group/register flex flex-col gap-8" novalidate>
            @csrf

            @php
                $selectedEntity = old('entity', 'personal');
            @endphp

            <fieldset class="flex flex-col gap-5">
                <legend class="mb-4 text-sm font-bold text-white">1. Account type</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($entities as $value => $entityLabel)
                        <label for="entity-{{ $value }}" class="relative flex cursor-pointer items-start gap-3 rounded-2xl border border-white/15 bg-white/[0.03] p-4 transition hover:border-mint/50 has-[:checked]:border-mint has-[:checked]:bg-mint/[0.07] has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-mint/15">
                            <input id="entity-{{ $value }}" type="radio" name="entity" value="{{ $value }}" class="peer sr-only" @checked($selectedEntity === $value)>
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-mint/30 bg-mint/10 text-mint">
                                <x-entity-mark :name="$value" class="size-5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-white">{{ $entityLabel }}</span>
                                <span class="mt-0.5 block text-xs text-silver/55">{{ \App\CorporateEntity::from($value)->hint() }}</span>
                            </span>
                            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border border-white/25 peer-checked:border-mint peer-checked:bg-mint">
                                <svg class="size-3 text-obsidian" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 5 5L20 7" /></svg>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('entity')
                    <p class="text-xs text-rose-300">{{ $message }}</p>
                @enderror

                <div class="hidden flex-col gap-5 rounded-2xl border border-mint/20 bg-mint/[0.03] p-5 group-has-[#entity-business:checked]/register:flex" data-business-fields>
                    <div>
                        <p class="text-sm font-bold text-white">Business details</p>
                        <p class="mt-1 text-xs text-silver/55">You'll open the account on behalf of the business. Your own details below identify you as its owner or authorized representative.</p>
                    </div>
                    <x-form-field name="business_name" label="Legal business name" autocomplete="organization" placeholder="As registered with the IRS" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="field-business_structure" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">Business structure</label>
                            <select
                                id="field-business_structure"
                                name="business_structure"
                                @if ($errors->has('business_structure')) aria-invalid="true" @endif
                                class="mt-2 h-12 w-full rounded-2xl border bg-white/5 px-4 text-sm text-white outline-none focus:border-mint focus:ring-4 focus:ring-mint/15 [color-scheme:dark] {{ $errors->has('business_structure') ? 'border-red-400' : 'border-white/15' }}"
                            >
                                <option value="" class="bg-obsidian">Select a structure</option>
                                @foreach ($businessStructures as $value => $structureLabel)
                                    <option value="{{ $value }}" class="bg-obsidian" @selected(old('business_structure') === $value)>{{ $structureLabel }}</option>
                                @endforeach
                            </select>
                            @error('business_structure')
                                <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                            @enderror
                        </div>
                        <x-form-field name="ein" label="EIN" placeholder="12-3456789" inputmode="numeric" autocomplete="off" hint="Your 9-digit Employer Identification Number." />
                    </div>
                    <x-form-field name="business_role" label="Your role" placeholder="e.g. Owner, CEO, Managing member" autocomplete="organization-title" />
                </div>
            </fieldset>

            <fieldset class="flex flex-col gap-5">
                <legend class="mb-4 text-sm font-bold text-white">2. Your details</legend>
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-form-field name="first_name" label="First name" autocomplete="given-name" />
                    <x-form-field name="middle_name" label="Middle name" autocomplete="additional-name" :required="false" />
                    <x-form-field name="last_name" label="Last name" autocomplete="family-name" />
                </div>
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-form-field name="date_of_birth" label="Date of birth" type="date" autocomplete="bday" max="{{ now()->subYears(18)->toDateString() }}" />
                    <x-form-field name="nationality" label="Nationality" placeholder="e.g. Nigerian" />
                    <x-form-field name="occupation" label="Occupation" autocomplete="organization-title" placeholder="e.g. Software engineer" />
                </div>
            </fieldset>

            <fieldset class="flex flex-col gap-5">
                <legend class="mb-4 text-sm font-bold text-white">3. Contact</legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form-field name="email" label="Email" type="email" autocomplete="email" placeholder="you@example.com" />
                    <x-form-field name="phone" label="Phone number" type="tel" autocomplete="tel" placeholder="+1 212 555 0100" hint="Include your country code." />
                </div>
            </fieldset>

            <fieldset class="flex flex-col gap-5">
                <legend class="mb-4 text-sm font-bold text-white">4. Home address</legend>
                <x-form-field name="address_line" label="Street address" autocomplete="address-line1" />
                <x-form-field name="address_line_2" label="Apartment, suite, etc." autocomplete="address-line2" :required="false" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form-field name="city" label="City" autocomplete="address-level2" />
                    <x-form-field name="state" label="State / region" autocomplete="address-level1" :required="false" />
                    <x-form-field name="postal_code" label="Postal code" autocomplete="postal-code" :required="false" />
                    <x-country-select name="country" label="Country of residence" :countries="$countries" />
                </div>
            </fieldset>

            <fieldset class="flex flex-col gap-5">
                <legend class="mb-4 text-sm font-bold text-white">5. Identity document</legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="field-document_type" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">Document type</label>
                        <select
                            id="field-document_type"
                            name="document_type"
                            required
                            @if ($errors->has('document_type')) aria-invalid="true" @endif
                            class="mt-2 h-12 w-full rounded-2xl border bg-white/5 px-4 text-sm text-white outline-none focus:border-mint focus:ring-4 focus:ring-mint/15 {{ $errors->has('document_type') ? 'border-red-400' : 'border-white/15' }}"
                        >
                            @foreach ($documentTypes as $value => $label)
                                <option value="{{ $value }}" class="bg-obsidian" @selected(old('document_type', 'passport') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('document_type')
                            <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-form-field name="document_number" label="Document number" autocomplete="off" />
                    <x-country-select name="issuing_country" label="Issuing country" :countries="$countries" />
                    <x-form-field name="document_expires_at" label="Expiry date" type="date" min="{{ now()->addDay()->toDateString() }}" />
                </div>

                <div>
                    <label for="field-document_file" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">Photo or scan of the document</label>
                    <label for="field-document_file" @class([
                        'mt-2 flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border border-dashed bg-white/[0.03] px-4 py-7 text-center transition hover:border-mint/60',
                        'border-red-400' => $errors->has('document_file'),
                        'border-white/20' => ! $errors->has('document_file'),
                    ])>
                        <svg class="size-7 text-mint" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V16" /></svg>
                        <span class="text-sm font-semibold text-white" data-file-name>Choose a file</span>
                        <span class="text-xs text-silver/50">JPG, PNG or PDF, up to 8 MB. For a passport, upload the photo page.</span>
                    </label>
                    <input id="field-document_file" name="document_file" type="file" accept=".jpg,.jpeg,.png,.pdf" required class="sr-only" data-file-input>
                    @error('document_file')
                        <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-silver/45">Your document is encrypted and only seen by our verification team.</p>
                </div>
            </fieldset>

            <fieldset class="flex flex-col gap-5">
                <legend class="mb-4 text-sm font-bold text-white">6. Security</legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-password-field
                        name="password"
                        id="password"
                        label="Password"
                        autocomplete="new-password"
                    />
                    <x-password-field
                        name="password_confirmation"
                        id="password_confirmation"
                        label="Confirm password"
                        autocomplete="new-password"
                        placeholder="Repeat the password"
                    />
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                    <x-pin-boxes
                        name="transaction_pin"
                        label="Transaction PIN (4 digits)"
                        theme="dark"
                        hint="Set a 4-digit PIN to authorize transfers and payment instructions."
                    />
                </div>
            </fieldset>

            <button type="submit" class="h-12 rounded-xl bg-mint text-sm font-bold text-obsidian shadow-[0_10px_30px_rgba(0,255,171,0.22)] transition hover:bg-neon">
                Open my account
            </button>
        </form>

        <p class="mt-6 text-sm text-silver/60">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-mint hover:text-neon">Log in</a>
        </p>
    </x-auth-card>
@endsection

@push('scripts')
    <script>
        document.querySelector('[data-file-input]')?.addEventListener('change', (event) => {
            const name = event.target.files?.[0]?.name;
            const label = document.querySelector('[data-file-name]');

            if (label) {
                label.textContent = name ?? 'Choose a file';
            }
        });
    </script>
@endpush
