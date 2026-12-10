@extends('layouts.app')

@section('title', 'Account Details — Emerald Mint')

@section('content')
<x-desk-page title="Account Details" :lede="$detail?->isActive() ? 'Share these details to receive money into your account by ACH or wire.' : 'Your account number and routing details for receiving ACH payments and wires.'">
    @include('partials.desk.flash')

    @if ($detail?->isActive())
        @if ($detail->isSandbox())
            <div class="mb-5 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                <p class="font-extrabold">Sandbox — not valid for real payments</p>
                <p class="mt-0.5 text-xs">These test details were generated for development. Do not share them or send money to them.</p>
            </div>
        @endif

        @php
            $rows = [
                ['Account holder', $detail->account_holder_name, false],
                ['Bank name', $detail->bank_name, false],
                ['Account number', $detail->account_number, true],
                ['ACH routing number', $detail->ach_routing_number, true],
                ['Wire routing number', $detail->wire_routing_number, true],
                ['SWIFT / BIC (international)', $detail->swift_code, true],
                ['Account type', ucfirst($detail->account_type).' · '.$detail->currency, false],
                ['Bank address', $detail->bank_address, false],
            ];
        @endphp

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
            <section class="rounded-2xl border border-slate-200/90 bg-white shadow-2xs" aria-labelledby="details-heading">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 id="details-heading" class="text-base font-extrabold text-slate-900">Receiving details</h2>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 uppercase ring-1 ring-emerald-200">{{ $detail->status->label() }}</span>
                </div>
                <dl class="divide-y divide-slate-100">
                    @foreach ($rows as [$label, $value, $copyable])
                        @continue(blank($value))
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-xs font-semibold text-slate-500">{{ $label }}</dt>
                            <dd class="flex items-center gap-2 text-right">
                                <span @class(['text-sm font-bold text-slate-900', 'font-mono tracking-wide' => $copyable])>{{ $value }}</span>
                                @if ($copyable)
                                    <button type="button" data-copy="{{ $value }}" class="rounded-lg px-2 py-1 text-[11px] font-bold text-desk-teal ring-1 ring-slate-200 transition hover:bg-emerald-50" aria-label="Copy {{ $label }}">Copy</button>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <aside class="space-y-4">
                <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <h3 class="text-sm font-extrabold text-slate-900">Domestic (US) transfers</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600">Give the sender your account number with the <strong>ACH routing number</strong> for direct deposits and ACH payments, or the <strong>wire routing number</strong> for domestic wires.</p>
                </div>
                <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <h3 class="text-sm font-extrabold text-slate-900">International wires</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600">Senders outside the US need the <strong>SWIFT / BIC</strong>, your account number, the bank name and address, and your name exactly as shown.</p>
                </div>
                <p class="px-1 text-[11px] leading-relaxed text-slate-400">Issued {{ $detail->issued_at?->format('M j, Y') }}. Emerald Mint Pay is a financial technology platform, not a bank.</p>
            </aside>
        </div>
    @else
        @php
            $identityDone = $identityStatus === \App\IdentityStatus::Accepted;
            $approved = $applicationStatus === \App\ApplicationStatus::Approved;
            $declined = $applicationStatus === \App\ApplicationStatus::Declined || $identityStatus === \App\IdentityStatus::Declined;
            $stamp = fn ($date): ?string => $date?->timezone(config('app.timezone'))->format('M j, Y · g:i A');

            $hero = match (true) {
                $declined => ['tone' => 'rose', 'icon' => 'verify', 'badge' => 'Not approved', 'title' => 'We could not open your account',
                    'body' => 'Your application was not approved, so no account details will be issued. Contact support if you think this is a mistake.',
                    'action' => ['Contact support', route('desk.support')]],
                $identityStatus === \App\IdentityStatus::NeedsInformation => ['tone' => 'amber', 'icon' => 'upload', 'badge' => 'Action needed', 'title' => 'We need a photo of your ID',
                    'body' => 'We could not confirm every detail on your application. Add a photo of your government-issued ID and take a quick selfie, and we will pick your review back up.',
                    'action' => ['Upload your ID', route('desk.identity')]],
                $identityStatus === null && $applicationStatus === null => ['tone' => 'slate', 'icon' => 'identity', 'badge' => 'Not started', 'title' => 'Verify your identity to open your account',
                    'body' => 'We need to confirm who you are before we can issue an account number.',
                    'action' => ['Start verification', route('desk.identity')]],
                $detail !== null => ['tone' => 'sky', 'icon' => 'bank', 'badge' => 'Being issued', 'title' => 'Your account details are being issued',
                    'body' => 'You are approved. Our banking partner is opening your account, and your account number, routing numbers and SWIFT code will show here as soon as they are ready.',
                    'action' => null],
                default => ['tone' => 'amber', 'icon' => 'history', 'badge' => 'Pending approval', 'title' => 'Your account is being opened',
                    'body' => 'We are reviewing your application. Most reviews finish within one business day. As soon as you are approved, your account number and routing details will appear on this page.',
                    'action' => null],
            };

            $tones = [
                'amber' => ['icon' => 'bg-amber-100 text-amber-700', 'badge' => 'bg-amber-50 text-amber-800 ring-amber-200', 'dot' => 'bg-amber-500'],
                'sky' => ['icon' => 'bg-sky-100 text-sky-700', 'badge' => 'bg-sky-50 text-sky-700 ring-sky-200', 'dot' => 'bg-sky-500'],
                'rose' => ['icon' => 'bg-rose-100 text-rose-700', 'badge' => 'bg-rose-50 text-rose-700 ring-rose-200', 'dot' => 'bg-rose-500'],
                'slate' => ['icon' => 'bg-slate-100 text-slate-700', 'badge' => 'bg-slate-100 text-slate-600 ring-slate-200', 'dot' => 'bg-slate-400'],
            ][$hero['tone']];

            $timeline = [
                ['label' => 'Application submitted', 'done' => $application !== null, 'note' => $application ? $stamp($application->created_at) : 'Not submitted yet'],
                ['label' => 'Email confirmed', 'done' => $user->hasVerifiedEmail(), 'note' => $user->hasVerifiedEmail() ? $stamp($user->email_verified_at) : 'Check your inbox for the link'],
                ['label' => 'Identity verified', 'done' => $identityDone, 'note' => match ($identityStatus) {
                    \App\IdentityStatus::Accepted => $stamp($identityCheck?->reviewed_at) ?? 'Verified',
                    \App\IdentityStatus::Submitted => 'Our team is checking your details (since '.$identityCheck?->updated_at?->diffForHumans().'). Nothing for you to do.',
                    \App\IdentityStatus::NeedsInformation => 'We need a photo of your ID',
                    \App\IdentityStatus::Declined => 'Not verified',
                    default => 'Not started',
                }],
                ['label' => 'Application approved', 'done' => $approved, 'note' => match ($applicationStatus) {
                    \App\ApplicationStatus::Approved => $stamp($application?->reviewed_at) ?? 'Approved',
                    \App\ApplicationStatus::Declined => 'Not approved',
                    \App\ApplicationStatus::Pending => 'Waiting for our team',
                    default => 'After you apply',
                }],
                ['label' => 'Account details issued', 'done' => false, 'note' => $detail ? 'Requested '.$detail->requested_at?->diffForHumans() : 'Right after approval'],
            ];
            $current = collect($timeline)->search(fn (array $step): bool => ! $step['done']);

            $lockedRows = [
                ['Account holder', $user->name],
                ['Account type', 'Checking · USD'],
                ['Account number', null],
                ['ACH routing number', null],
                ['Wire routing number', null],
                ['SWIFT / BIC (international)', null],
                ['Bank name and address', null],
            ];

            [$emailName, $emailDomain] = array_pad(explode('@', (string) $user->email, 2), 2, '');
            $maskedEmail = \Illuminate\Support\Str::substr($emailName, 0, 1).str_repeat('•', max(2, min(6, \Illuminate\Support\Str::length($emailName) - 1))).'@'.$emailDomain;
        @endphp

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            <div class="space-y-6">
                {{-- Where the account stands --}}
                <section class="desk-enter rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs sm:p-6" aria-labelledby="pending-heading">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl {{ $tones['icon'] }}">
                            @include('partials.desk.icon', ['name' => $hero['icon']])
                        </span>
                        <div class="min-w-0 flex-1">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $tones['badge'] }}">
                                <span class="relative flex size-1.5">
                                    @unless ($declined)
                                        <span class="absolute inline-flex size-full animate-ping rounded-full opacity-60 {{ $tones['dot'] }}"></span>
                                    @endunless
                                    <span class="relative inline-flex size-1.5 rounded-full {{ $tones['dot'] }}"></span>
                                </span>
                                {{ $hero['badge'] }}
                            </span>
                            <h2 id="pending-heading" class="mt-2 text-lg font-extrabold text-slate-900">{{ $hero['title'] }}</h2>
                            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-600">{{ $hero['body'] }}</p>
                            @if ($hero['action'])
                                <a href="{{ $hero['action'][1] }}" class="mt-4 inline-flex h-10 items-center gap-1.5 rounded-xl bg-desk-navy px-4 text-sm font-bold text-white transition hover:bg-slate-800">
                                    {{ $hero['action'][0] }}
                                    @include('partials.desk.icon', ['name' => 'chevron-right', 'class' => 'size-4'])
                                </a>
                            @endif
                        </div>
                    </div>

                    <ol class="mt-6 border-t border-slate-100 pt-5" aria-label="Account opening progress">
                        @foreach ($timeline as $index => $step)
                            @php($isCurrent = $index === $current && ! $declined)
                            <li class="relative flex gap-4 pb-5 last:pb-0">
                                @unless ($loop->last)
                                    <span @class(['absolute top-8 bottom-0 left-[15px] w-0.5', 'bg-emerald-500' => $step['done'], 'bg-slate-200' => ! $step['done']]) aria-hidden="true"></span>
                                @endunless
                                <span @class([
                                    'relative z-10 inline-flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                    'bg-emerald-500 text-white' => $step['done'],
                                    'bg-white text-amber-700 ring-2 ring-amber-400' => ! $step['done'] && $isCurrent,
                                    'bg-white text-slate-400 ring-2 ring-slate-200' => ! $step['done'] && ! $isCurrent,
                                ])>
                                    @if ($step['done'])
                                        @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-4'])
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>
                                <div class="min-w-0 pt-1">
                                    <p @class(['text-sm font-semibold', 'text-slate-900' => $step['done'] || $isCurrent, 'text-slate-400' => ! $step['done'] && ! $isCurrent])>
                                        {{ $step['label'] }}
                                        @if ($isCurrent)
                                            @php($customerActs = $identityStatus === \App\IdentityStatus::NeedsInformation && $step['label'] === 'Identity verified')
                                            <span @class(['ml-1.5 rounded-full px-2 py-0.5 text-[10px] font-bold ring-1', 'bg-amber-50 text-amber-800 ring-amber-200' => $customerActs, 'bg-sky-50 text-sky-700 ring-sky-200' => ! $customerActs])>{{ $customerActs ? 'Your action needed' : 'With our team' }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $step['note'] }}</p>
                                    @if ($step['label'] === 'Identity verified' && ! $step['done'])
                                        <a href="{{ route('desk.identity') }}" class="mt-1 inline-flex items-center gap-0.5 text-xs font-semibold text-desk-teal hover:underline">
                                            {{ $identityStatus === \App\IdentityStatus::NeedsInformation ? 'Upload your ID and selfie' : 'View verification' }}
                                            @include('partials.desk.icon', ['name' => 'chevron-right', 'class' => 'size-3.5'])
                                        </a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>

                {{-- What the details will look like --}}
                <section class="rounded-2xl border border-slate-200/90 bg-white shadow-2xs" aria-labelledby="preview-heading">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <div>
                            <h2 id="preview-heading" class="text-base font-extrabold text-slate-900">Your account details will appear here</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Use them to receive direct deposits, ACH payments, and domestic and international wires.</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                            @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-3.5'])
                            Available after approval
                        </span>
                    </div>
                    <dl class="divide-y divide-slate-100">
                        @foreach ($lockedRows as [$label, $value])
                            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                                <dt class="text-xs font-semibold text-slate-500">{{ $label }}</dt>
                                <dd class="text-right">
                                    @if ($value !== null)
                                        <span class="text-sm font-bold text-slate-900">{{ $value }}</span>
                                    @else
                                        <span class="inline-flex items-center gap-2 text-slate-400" aria-label="Not issued yet">
                                            <span class="h-3 w-24 animate-pulse rounded-full bg-slate-200/80 sm:w-36"></span>
                                            @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-3.5'])
                                        </span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>

            <aside class="space-y-4">
                <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <h3 class="text-sm font-extrabold text-slate-900">What happens next</h3>
                    <ol class="mt-3 space-y-3 text-xs leading-relaxed text-slate-600">
                        <li class="flex gap-3">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-600">1</span>
                            <span>Our team reviews your application and identity. Most reviews finish within one business day.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-600">2</span>
                            <span>We email you at <strong class="font-semibold text-slate-800">{{ $maskedEmail }}</strong> as soon as there is a decision, or if we need anything else.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-600">3</span>
                            <span>Once approved, your account number and routing details appear on this page, ready to share.</span>
                        </li>
                    </ol>
                </div>

                <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <h3 class="text-sm font-extrabold text-slate-900">While you wait</h3>
                    <ul class="mt-2 divide-y divide-slate-100">
                        @foreach (array_filter([
                            $user->hasTransferPin() ? null : ['Set your transaction PIN', 'Needed before your first transfer', route('desk.security'), 'lock'],
                            ['Review your agreements', 'Terms, privacy notice and fee schedule', route('desk.agreements'), 'agreements'],
                            ['Get help', 'Questions about your application', route('desk.support'), 'support'],
                        ]) as [$title, $hint, $href, $icon])
                            <li>
                                <a href="{{ $href }}" class="group flex items-center gap-3 py-3">
                                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition group-hover:bg-desk-teal/10 group-hover:text-desk-teal">
                                        @include('partials.desk.icon', ['name' => $icon, 'class' => 'size-4'])
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-slate-900">{{ $title }}</span>
                                        <span class="block text-xs text-slate-500">{{ $hint }}</span>
                                    </span>
                                    @include('partials.desk.icon', ['name' => 'chevron-right', 'class' => 'size-4 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-desk-teal'])
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="px-1 text-[11px] leading-relaxed text-slate-400">Emerald Mint Pay is a financial technology platform, not a bank. Banking services are provided by our partner bank once your account is approved.</p>
            </aside>
        </div>
    @endif
</x-desk-page>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-copy]').forEach((button) => {
            button.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(button.dataset.copy);
                    button.textContent = 'Copied';
                    window.setTimeout(() => { button.textContent = 'Copy'; }, 1500);
                } catch {
                    button.textContent = 'Copy failed';
                }
            });
        });
    </script>
@endpush
