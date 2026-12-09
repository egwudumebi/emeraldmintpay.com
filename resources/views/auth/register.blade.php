@extends('layouts.app')

@section('title', 'Open an Account — Emerald Mint')

@php
    $selectedEntity = old('entity', 'personal');
    $selectedFunds = (array) old('source_of_funds', []);
    $stepFields = [
        'start' => ['entity'],
        'business' => ['business_name', 'business_structure', 'ein', 'business_role'],
        'name' => ['first_name', 'middle_name', 'last_name'],
        'contact' => ['email', 'phone'],
        'address' => ['country', 'address_line', 'address_line_2', 'city', 'state', 'postal_code'],
        'identity' => ['date_of_birth', 'citizenship', 'tax_id'],
        'finances' => ['employment_status', 'occupation', 'source_of_funds', 'expected_monthly_activity'],
        'disclosures' => ['esign_consent', 'agreements', 'tax_certification'],
        'login' => ['password', 'password_confirmation'],
    ];
    $errorStep = collect($stepFields)->search(fn (array $fields): bool => collect($fields)->contains(fn (string $field): bool => $errors->has($field) || $errors->has($field.'.*')));
    $choiceCard = 'relative flex cursor-pointer items-center gap-3 rounded-2xl border border-white/15 bg-white/[0.03] px-4 py-3.5 transition hover:border-mint/50 has-[:checked]:border-mint has-[:checked]:bg-mint/[0.07] has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-mint/15';
    $legend = 'text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase';
@endphp

@section('content')
    <x-auth-card
        title="Open an account"
        subtitle="Takes about 5 minutes. No ID photo is needed to apply."
        :wide="true"
    >
        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col" novalidate data-register-wizard data-initial-step="{{ $errorStep ?: 'start' }}">
            @csrf

            <div class="mb-8 hidden" data-wizard-progress>
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-mint" data-wizard-counter>Step 1</span>
                    <span class="text-silver/55" data-wizard-title></span>
                </div>
                <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-white/10">
                    <div class="h-full w-0 rounded-full bg-mint shadow-[0_0_12px_rgba(0,255,171,0.5)] transition-[width] duration-500 ease-out" data-wizard-bar></div>
                </div>
            </div>

            {{-- 1. Welcome --}}
            <section class="wizard-step flex flex-col gap-6" data-step="start" data-step-title="Get started">
                <div>
                    <h2 class="text-xl font-bold text-white">Are you already an Emerald Mint customer?</h2>
                    <p class="mt-1 text-sm text-silver/60">Customers can open another account from their dashboard without filling this in again.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <a href="{{ route('login') }}" class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/[0.03] px-4 py-4 transition hover:border-mint/50">
                        <span class="inline-flex size-10 items-center justify-center rounded-xl bg-white/10 text-white">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" /></svg>
                        </span>
                        <span>
                            <span class="block text-sm font-bold text-white">Yes, log in</span>
                            <span class="block text-xs text-silver/55">Use your existing sign-in</span>
                        </span>
                    </a>
                    <div class="flex items-center gap-3 rounded-2xl border border-mint/40 bg-mint/[0.06] px-4 py-4">
                        <span class="inline-flex size-10 items-center justify-center rounded-xl bg-mint/15 text-mint">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" /></svg>
                        </span>
                        <span>
                            <span class="block text-sm font-bold text-white">No, I'm new here</span>
                            <span class="block text-xs text-silver/55">Choose an account below</span>
                        </span>
                    </div>
                </div>

                <fieldset>
                    <legend class="{{ $legend }}">Account type</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($entities as $value => $entityLabel)
                            <label for="entity-{{ $value }}" class="{{ $choiceCard }} items-start py-4">
                                <input id="entity-{{ $value }}" type="radio" name="entity" value="{{ $value }}" class="peer sr-only" @checked($selectedEntity === $value)>
                                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-mint/30 bg-mint/10 text-mint">
                                    <x-entity-mark :name="$value" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-bold text-white">{{ $entityLabel }}</span>
                                    <span class="mt-0.5 block text-xs text-silver/55">{{ \App\CorporateEntity::from($value)->hint() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('entity')
                        <p class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                    @enderror
                </fieldset>
            </section>

            {{-- 2. Business --}}
            <section class="wizard-step flex flex-col gap-5" data-step="business" data-step-title="Your business" data-business-only>
                <div>
                    <h2 class="text-xl font-bold text-white">Tell us about your business</h2>
                    <p class="mt-1 text-sm text-silver/60">Use the details registered with the IRS. You'll open the account as its owner or authorized representative.</p>
                </div>
                <x-form-field name="business_name" label="Legal business name" autocomplete="organization" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="field-business_structure" class="{{ $legend }}">Business structure</label>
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
                    <x-form-field name="ein" label="EIN" placeholder="12-3456789" inputmode="numeric" autocomplete="off" />
                </div>
                <x-form-field name="business_role" label="Your role" placeholder="e.g. Owner, CEO, Managing member" autocomplete="organization-title" />
            </section>

            {{-- 3. Name --}}
            <section class="wizard-step flex flex-col gap-5" data-step="name" data-step-title="Your name">
                <div>
                    <h2 class="text-xl font-bold text-white">What's your legal name?</h2>
                    <p class="mt-1 text-sm text-silver/60">Enter it exactly as it appears on your government-issued ID.</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form-field name="first_name" label="First name" autocomplete="given-name" />
                    <x-form-field name="last_name" label="Last name" autocomplete="family-name" />
                </div>
                <x-form-field name="middle_name" label="Middle name" autocomplete="additional-name" :required="false" />
            </section>

            {{-- 4. Contact --}}
            <section class="wizard-step flex flex-col gap-5" data-step="contact" data-step-title="Contact details">
                <div>
                    <h2 class="text-xl font-bold text-white">How can we reach you?</h2>
                    <p class="mt-1 text-sm text-silver/60">We'll send account notices and security alerts here.</p>
                </div>
                <x-form-field name="email" label="Email" type="email" autocomplete="email" placeholder="you@example.com" hint="We'll send a link to confirm it." />
                <x-form-field name="phone" label="Mobile number" type="tel" autocomplete="tel" placeholder="+1 212 555 0100" hint="Include your country code." />
            </section>

            {{-- 5. Address --}}
            <section class="wizard-step flex flex-col gap-5" data-step="address" data-step-title="Home address">
                <div>
                    <h2 class="text-xl font-bold text-white">Where do you live?</h2>
                    <p class="mt-1 text-sm text-silver/60">Enter your residential street address. P.O. boxes can't be used.</p>
                </div>
                <x-country-select name="country" label="Country of residence" :countries="$countries" />
                <x-form-field name="address_line" label="Street address" autocomplete="address-line1" placeholder="240 Greenwich Street" />
                <x-form-field name="address_line_2" label="Apartment, suite or unit" autocomplete="address-line2" :required="false" />
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-form-field name="city" label="City" autocomplete="address-level2" />
                    <x-form-field name="state" label="State" autocomplete="address-level1" placeholder="NY" data-us-label="State" data-intl-label="State / region" />
                    <x-form-field name="postal_code" label="ZIP code" autocomplete="postal-code" inputmode="numeric" placeholder="10007" data-us-label="ZIP code" data-intl-label="Postal code" />
                </div>
            </section>

            {{-- 6. Identity --}}
            <section class="wizard-step flex flex-col gap-5" data-step="identity" data-step-title="Identity">
                <div>
                    <h2 class="text-xl font-bold text-white">Help us confirm it's you</h2>
                    <p class="mt-1 text-sm text-silver/60">Federal law requires us to collect this to verify your identity. It's encrypted, and it won't affect your credit score.</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form-field name="date_of_birth" label="Date of birth" type="date" autocomplete="bday" max="{{ now()->subYears(18)->toDateString() }}" />
                    <x-country-select name="citizenship" label="Country of citizenship" :countries="$countries" />
                </div>
                <x-form-field
                    name="tax_id"
                    label="Social Security number or ITIN"
                    type="password"
                    inputmode="numeric"
                    autocomplete="off"
                    placeholder="123-45-6789"
                    hint="Your full 9-digit number. We never show it in full after you apply."
                    data-us-label="Social Security number or ITIN"
                    data-intl-label="Tax ID number (optional)"
                />
            </section>

            {{-- 7. Finances --}}
            <section class="wizard-step flex flex-col gap-6" data-step="finances" data-step-title="Employment & finances">
                <div>
                    <h2 class="text-xl font-bold text-white">A few questions about your finances</h2>
                    <p class="mt-1 text-sm text-silver/60">We're required to ask so we can understand how you'll use your account.</p>
                </div>

                <fieldset>
                    <legend class="{{ $legend }}">Employment status</legend>
                    <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
                        @foreach ($employmentStatuses as $value => $statusLabel)
                            <label class="{{ $choiceCard }}">
                                <input type="radio" name="employment_status" value="{{ $value }}" class="size-4 accent-mint" @checked(old('employment_status') === $value) data-employment="{{ \App\EmploymentStatus::from($value)->hasOccupation() ? 'working' : 'other' }}">
                                <span class="text-sm font-semibold text-white">{{ $statusLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('employment_status')
                        <p class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                    @enderror
                </fieldset>

                <x-form-field name="occupation" label="Occupation" autocomplete="organization-title" placeholder="e.g. Software engineer" data-occupation-field />

                <fieldset>
                    <legend class="{{ $legend }}">Where will your money come from?</legend>
                    <p class="mt-1 text-xs text-silver/45">Choose all that apply.</p>
                    <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
                        @foreach ($fundSources as $value => $sourceLabel)
                            <label class="{{ $choiceCard }}">
                                <input type="checkbox" name="source_of_funds[]" value="{{ $value }}" class="size-4 accent-mint" @checked(in_array($value, $selectedFunds, true))>
                                <span class="text-sm font-semibold text-white">{{ $sourceLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('source_of_funds')
                        <p class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset>
                    <legend class="{{ $legend }}">How much do you expect to move each month?</legend>
                    <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
                        @foreach ($monthlyActivity as $value => $activityLabel)
                            <label class="{{ $choiceCard }}">
                                <input type="radio" name="expected_monthly_activity" value="{{ $value }}" class="size-4 accent-mint" @checked(old('expected_monthly_activity') === $value)>
                                <span class="text-sm font-semibold text-white">{{ $activityLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('expected_monthly_activity')
                        <p class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                    @enderror
                </fieldset>
            </section>

            {{-- 8. Review & disclosures --}}
            <section class="wizard-step flex flex-col gap-5" data-step="disclosures" data-step-title="Review & agree">
                <div>
                    <h2 class="text-xl font-bold text-white">Review and agree</h2>
                    <p class="mt-1 text-sm text-silver/60">Check your details, then read and accept the disclosures below.</p>
                </div>

                <dl class="hidden divide-y divide-white/10 rounded-2xl border border-white/10 bg-white/[0.03] px-4 text-sm" data-review>
                    @foreach (['Name' => 'name', 'Email' => 'email', 'Mobile' => 'phone', 'Address' => 'address', 'Date of birth' => 'date_of_birth', 'Tax ID' => 'tax_id'] as $reviewLabel => $reviewKey)
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="text-silver/55">{{ $reviewLabel }}</dt>
                            <dd class="text-right font-semibold text-white" data-review-value="{{ $reviewKey }}">—</dd>
                        </div>
                    @endforeach
                </dl>

                @foreach ([
                    'esign_consent' => 'I consent to receive disclosures, notices and statements electronically, and I can print or download them at any time.',
                    'agreements' => 'I have read and agree to the <a href="'.route('legal.terms').'" target="_blank" rel="noopener" class="font-semibold text-mint underline-offset-2 hover:underline">Terms of Service</a>, <a href="'.route('legal.privacy').'" target="_blank" rel="noopener" class="font-semibold text-mint underline-offset-2 hover:underline">Privacy Policy</a> and <a href="'.route('legal.fees').'" target="_blank" rel="noopener" class="font-semibold text-mint underline-offset-2 hover:underline">Fee Schedule</a>.',
                ] as $consentName => $consentText)
                    <div>
                        <label @class(['flex cursor-pointer items-start gap-3 rounded-2xl border bg-white/[0.03] p-4 transition has-[:checked]:border-mint/60', 'border-red-400' => $errors->has($consentName), 'border-white/15' => ! $errors->has($consentName)])>
                            <input type="checkbox" name="{{ $consentName }}" value="1" class="mt-0.5 size-4 shrink-0 accent-mint" @checked(old($consentName))>
                            <span class="text-sm leading-relaxed text-silver/80">{!! $consentText !!}</span>
                        </label>
                        @error($consentName)
                            <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div data-us-only>
                    <label @class(['flex cursor-pointer items-start gap-3 rounded-2xl border bg-white/[0.03] p-4 transition has-[:checked]:border-mint/60', 'border-red-400' => $errors->has('tax_certification'), 'border-white/15' => ! $errors->has('tax_certification')])>
                        <input type="checkbox" name="tax_certification" value="1" class="mt-0.5 size-4 shrink-0 accent-mint" @checked(old('tax_certification'))>
                        <span class="text-sm leading-relaxed text-silver/80">
                            <strong class="font-semibold text-white">W-9 certification.</strong> Under penalties of perjury, I certify that the number I gave is my correct taxpayer identification number, that I am not subject to backup withholding, and that I am a U.S. citizen or other U.S. person.
                        </span>
                    </label>
                    @error('tax_certification')
                        <p class="mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            {{-- 9. Login --}}
            <section class="wizard-step flex flex-col gap-5" data-step="login" data-step-title="Create your login">
                <div>
                    <h2 class="text-xl font-bold text-white">Create your login</h2>
                    <p class="mt-1 text-sm text-silver/60">You'll sign in with your email and this password.</p>
                </div>
                <x-password-field name="password" id="password" label="Password" autocomplete="new-password" />
                <x-password-field name="password_confirmation" id="password_confirmation" label="Confirm password" autocomplete="new-password" placeholder="Repeat the password" />
                <p class="flex items-start gap-2 text-xs leading-relaxed text-silver/50">
                    <svg class="mt-0.5 size-4 shrink-0 text-mint" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                    When you submit, we check your details against identity records. If we can't confirm them, we'll ask for a photo of your ID.
                </p>
            </section>

            <p class="mt-5 hidden rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-200" role="alert" data-wizard-error></p>

            <div class="mt-8 flex items-center gap-3">
                <button type="button" class="hidden h-12 rounded-xl border border-white/20 px-5 text-sm font-semibold text-white transition hover:bg-white/10" data-wizard-back>
                    Back
                </button>
                <button type="button" class="hidden h-12 flex-1 rounded-xl bg-mint text-sm font-bold text-obsidian shadow-[0_10px_30px_rgba(0,255,171,0.22)] transition hover:bg-neon" data-wizard-next>
                    Continue
                </button>
                <button type="submit" class="h-12 flex-1 rounded-xl bg-mint text-sm font-bold text-obsidian shadow-[0_10px_30px_rgba(0,255,171,0.22)] transition hover:bg-neon" data-wizard-submit>
                    Submit application
                </button>
            </div>
        </form>

        <p class="mt-6 text-sm text-silver/60">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-mint hover:text-neon">Log in</a>
        </p>
    </x-auth-card>
@endsection

@push('scripts')
    @vite('resources/js/register-wizard.js')
@endpush
