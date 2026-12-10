@extends('layouts.app')

@section('title', 'User Accounts — Platform Operations')

@section('content')
<x-desk-page title="User Accounts" lede="Customer and staff directory, application approvals, identity review and account controls.">
    @include('partials.desk.flash')

    @php
        $statusTone = fn (?string $tone): string => match ($tone) {
            'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'rose' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'sky' => 'bg-sky-50 text-sky-700 ring-sky-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
        $applicationBadge = fn (?\App\ApplicationStatus $status): array => match ($status) {
            \App\ApplicationStatus::Pending => ['Pending', 'amber'],
            \App\ApplicationStatus::Approved => ['Approved', 'emerald'],
            \App\ApplicationStatus::Declined => ['Declined', 'rose'],
            default => ['None', null],
        };
        $identityBadge = fn (?\App\IdentityStatus $status): array => match ($status) {
            \App\IdentityStatus::Submitted => ['To review', 'amber'],
            \App\IdentityStatus::Accepted => ['Verified', 'emerald'],
            \App\IdentityStatus::NeedsInformation => ['Info requested', 'sky'],
            \App\IdentityStatus::Declined => ['Declined', 'rose'],
            \App\IdentityStatus::Draft => ['Draft', null],
            default => ['Not started', null],
        };
        $initials = fn (?string $name): string => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
        $needsReview = fn (\App\Models\User $account): bool => $account->accountApplication?->status === \App\ApplicationStatus::Pending
            || $account->identityCheck?->status === \App\IdentityStatus::Submitted;
        $reviewCount = $accounts->filter($needsReview)->count();
    @endphp

    {{-- Summary --}}
    <div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach ([
            ['Total accounts', $totalUsers, $totalClients.' customers · '.$totalStaff.' staff', 'user', 'bg-slate-100 text-slate-600'],
            ['Applications to review', $pendingApplications, 'Waiting for approval', 'agreements', 'bg-amber-50 text-amber-700'],
            ['Identity checks to review', $pendingIdentity, 'Submitted by customers', 'identity', 'bg-sky-50 text-sky-700'],
            ['Frozen accounts', $totalFrozen, 'Outgoing money paused', 'lock', 'bg-rose-50 text-rose-700'],
        ] as [$label, $value, $hint, $icon, $tone])
            <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-slate-500">{{ $label }}</p>
                    <span class="hidden size-8 items-center justify-center rounded-xl sm:inline-flex {{ $tone }}">
                        @include('partials.desk.icon', ['name' => $icon, 'class' => 'size-4'])
                    </span>
                </div>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-slate-900">{{ $value }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    {{-- Directory --}}
    <section class="rounded-2xl border border-slate-200/90 bg-white shadow-xs" aria-labelledby="directory-heading" data-user-directory>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 id="directory-heading" class="text-base font-bold text-slate-900">Registered Accounts</h2>
                <p class="text-xs text-slate-500">Select a person to review their application and identity.</p>
            </div>
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <label class="relative w-full sm:w-64">
                    <span class="sr-only">Search accounts</span>
                    @include('partials.desk.icon', ['name' => 'search', 'class' => 'pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400'])
                    <input type="search" data-user-search placeholder="Search name or email" class="h-9 w-full rounded-xl border border-slate-200 bg-white pr-3 pl-9 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:border-desk-teal focus:ring-2 focus:ring-desk-teal/20">
                </label>
                <a href="{{ route('operations.credit') }}" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-bold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal">
                    @include('partials.desk.icon', ['name' => 'plus', 'class' => 'size-3.5'])
                    Manual credit
                </a>
            </div>
        </div>

        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-5" role="tablist" aria-label="Filter accounts">
            @foreach (['all' => ['All', $accounts->count()], 'review' => ['Needs review', $reviewCount], 'customer' => ['Customers', $totalClients], 'frozen' => ['Frozen', $totalFrozen], 'staff' => ['Staff', $totalStaff]] as $key => [$label, $count])
                <button type="button" role="tab" data-user-filter="{{ $key }}" aria-selected="{{ $key === 'all' ? 'true' : 'false' }}" class="-mb-px inline-flex shrink-0 items-center gap-1.5 border-b-2 border-desk-teal px-3 py-2.5 text-sm font-semibold text-slate-900 transition aria-[selected=false]:border-transparent aria-[selected=false]:text-slate-500 aria-[selected=false]:hover:text-slate-800">
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-[11px] font-bold tabular-nums', 'bg-amber-100 text-amber-800' => $key === 'review' && $count > 0, 'bg-slate-100 text-slate-500' => ! ($key === 'review' && $count > 0)])>{{ $count }}</span>
                </button>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[46rem] text-sm">
                <thead>
                    <tr class="text-left text-[11px] font-semibold tracking-wide text-slate-400 uppercase">
                        <th scope="col" class="px-5 py-3 font-semibold">Name</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Type</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Application</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Identity</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Joined</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($accounts as $account)
                        @php
                            [$appLabel, $appTone] = $applicationBadge($account->accountApplication?->status);
                            [$idLabel, $idTone] = $identityBadge($account->identityCheck?->status);
                            $tags = array_filter([
                                'all',
                                $needsReview($account) ? 'review' : null,
                                $account->staff ? 'staff' : 'customer',
                                $account->isFrozen() ? 'frozen' : null,
                            ]);
                            $isSelected = $selected?->id === $account->id;
                        @endphp
                        <tr data-user-row data-tags="{{ implode(' ', $tags) }}" data-search="{{ mb_strtolower($account->name.' '.$account->email) }}" @class(['transition hover:bg-slate-50/80', 'bg-emerald-50/50' => $isSelected])>
                            <td class="px-5 py-3">
                                <a href="{{ route('operations.users', ['user' => $account->id]) }}" class="group flex items-center gap-3">
                                    <span @class(['inline-flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-bold', 'bg-desk-navy text-white' => $account->staff, 'bg-emerald-100 text-emerald-800' => ! $account->staff])>{{ $initials($account->name) }}</span>
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-1.5">
                                            <span class="truncate font-semibold text-slate-900 group-hover:text-desk-teal">{{ $account->name }}</span>
                                            @if ($account->isFrozen())
                                                <span class="inline-flex items-center gap-1 rounded bg-rose-50 px-1.5 py-px text-[10px] font-bold text-rose-700">
                                                    @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-3'])
                                                    Frozen
                                                </span>
                                            @endif
                                        </span>
                                        <span class="block truncate text-xs text-slate-500">{{ $account->email }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="px-3 py-3 text-xs text-slate-600">
                                {{ $account->staff ? ($account->staff_role?->label() ?? 'Staff') : $account->entity->label() }}
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $statusTone($appTone) }}">{{ $appLabel }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $statusTone($idTone) }}">{{ $idLabel }}</span>
                            </td>
                            <td class="px-3 py-3 text-xs whitespace-nowrap text-slate-500">{{ $account->created_at?->format('M j, Y') }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('operations.users', ['user' => $account->id]) }}" @class([
                                    'inline-flex h-8 items-center gap-1 rounded-lg px-3 text-xs font-bold transition',
                                    'bg-desk-navy text-white hover:bg-slate-800' => $needsReview($account),
                                    'text-slate-600 ring-1 ring-slate-200 hover:text-desk-teal hover:ring-desk-teal' => ! $needsReview($account),
                                ])>
                                    {{ $needsReview($account) ? 'Review' : 'View' }}
                                    @include('partials.desk.icon', ['name' => 'chevron-right', 'class' => 'size-3.5'])
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p data-user-empty hidden class="px-5 py-10 text-center text-sm text-slate-500">No accounts match.</p>
        </div>
    </section>

    {{-- Review panel --}}
    @if ($selected)
        @php
            $application = $selected->accountApplication;
            $check = $selected->identityCheck;
            $isSelf = $selected->id === auth()->id();
            [$appLabel, $appTone] = $applicationBadge($application?->status);
            [$idLabel, $idTone] = $identityBadge($check?->status);
            $closeUrl = route('operations.users');
            $taxLabel = match ($check?->tax_id_type) {
                'ssn' => 'SSN',
                'itin' => 'ITIN',
                'foreign' => 'Foreign tax ID',
                default => 'Tax ID',
            };
            $dossier = $check ? array_filter([
                'Legal name' => $check->legal_name,
                'Date of birth' => $check->date_of_birth?->format('M j, Y'),
                'Citizenship' => $check->nationality,
                'Home address' => implode(', ', array_filter([$check->address_line, $check->address_line_2, $check->city, $check->state, $check->postal_code, $check->country])),
                'Phone' => $selected->phone,
                'Employment' => $check->employment_status?->label(),
                'Occupation' => $check->occupation,
                'Source of funds' => collect($check->source_of_funds ?? [])->map(fn (string $source): string => \App\SourceOfFunds::tryFrom($source)?->label() ?? $source)->implode(', '),
                'Expected monthly activity' => $check->expected_monthly_activity?->label(),
                $taxLabel => $check->maskedTaxId(),
                'W-9 certification' => $check->tax_certified_at ? 'Certified '.$check->tax_certified_at->format('M j, Y') : null,
                'Business structure' => filled($check->business_structure) ? (\App\BusinessStructure::tryFrom($check->business_structure)?->label() ?? $check->business_structure) : null,
                'EIN / registration' => $check->registration_number,
                'Beneficial owners' => collect($check->owners ?? [])->map(fn ($owner): string => is_array($owner) ? trim(($owner['name'] ?? '').(isset($owner['role']) ? ', '.$owner['role'] : '')) : (string) $owner)->filter()->implode('; '),
                'ID document' => filled($check->document_type) ? trim(str_replace('_', ' ', ucfirst($check->document_type)).' · '.$check->document_number.($check->document_expires_at ? ' · expires '.$check->document_expires_at->format('M j, Y') : '')) : null,
            ], fn ($value): bool => filled($value)) : [];
            $balances = $selected->holdings->filter(fn ($holding): bool => (float) $holding->amount != 0.0)
                ->groupBy('currency')
                ->map(fn ($holdings, $currency): string => number_format((float) $holdings->sum('amount'), \App\Services\PreviewLedger::decimals()[$currency] ?? 2).' '.$currency);
        @endphp

        <div class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="review-heading" data-review-panel data-close-url="{{ $closeUrl }}">
            <a href="{{ $closeUrl }}" class="absolute inset-0 bg-slate-900/40 backdrop-blur-[2px]" aria-label="Close"></a>
            <div class="review-panel absolute inset-y-0 right-0 flex w-full max-w-xl flex-col bg-desk-canvas shadow-2xl">
                <header class="flex items-start justify-between gap-3 border-b border-slate-200 bg-white px-6 py-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span @class(['inline-flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-bold', 'bg-desk-navy text-white' => $selected->staff, 'bg-emerald-100 text-emerald-800' => ! $selected->staff])>{{ $initials($selected->name) }}</span>
                        <div class="min-w-0">
                            <h2 id="review-heading" class="truncate text-lg font-bold text-slate-900">{{ $selected->name }}</h2>
                            <p class="truncate text-xs text-slate-500">{{ $selected->email }}</p>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ $selected->staff ? ($selected->staff_role?->label() ?? 'Staff') : $selected->entity->label() }}</span>
                                <span @class(['rounded-full px-2 py-0.5 text-[11px] font-semibold', 'bg-emerald-50 text-emerald-700' => $selected->hasVerifiedEmail(), 'bg-amber-50 text-amber-800' => ! $selected->hasVerifiedEmail()])>{{ $selected->hasVerifiedEmail() ? 'Email confirmed' : 'Email not confirmed' }}</span>
                                @if ($selected->isFrozen())
                                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700">Frozen</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <a href="{{ $closeUrl }}" class="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Close review panel">
                        @include('partials.desk.icon', ['name' => 'close'])
                    </a>
                </header>

                <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                    @if ($isSelf)
                        <p class="rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-900 ring-1 ring-amber-200">This is your own account. Another staff member has to review it.</p>
                    @endif

                    {{-- Application --}}
                    <section class="rounded-2xl border border-slate-200/90 bg-white p-5">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-sm font-bold text-slate-900">Account application</h3>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $statusTone($appTone) }}">{{ $appLabel }}</span>
                        </div>
                        @if ($application)
                            <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                                <div>
                                    <dt class="text-slate-500">Submitted</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $application->created_at?->format('M j, Y · g:i A') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Reviewed</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $application->reviewed_at ? $application->reviewed_at->format('M j, Y').' by '.($application->reviewer?->name ?? 'staff') : 'Not yet' }}</dd>
                                </div>
                            </dl>

                            @if ($application->status === \App\ApplicationStatus::Pending && $canReview && ! $isSelf)
                                @if ($check?->status !== \App\IdentityStatus::Accepted)
                                    <p class="mt-4 flex gap-2 rounded-xl bg-sky-50 px-3 py-2.5 text-xs text-sky-900">
                                        @include('partials.desk.icon', ['name' => 'help', 'class' => 'mt-px size-4 shrink-0'])
                                        Identity is not verified yet. You can approve now, but account details are only issued once identity is verified too.
                                    </p>
                                @endif
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('operations.applications.approve', $application) }}">
                                        @csrf
                                        <input type="hidden" name="return_to" value="users">
                                        <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-desk-teal px-4 text-xs font-bold text-white transition hover:bg-emerald-600">
                                            @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-4'])
                                            Approve application
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('operations.applications.decline', $application) }}" data-confirm="Decline the application for {{ $selected->name }}?">
                                        @csrf
                                        <input type="hidden" name="return_to" value="users">
                                        <button type="submit" class="inline-flex h-9 items-center rounded-xl px-4 text-xs font-bold text-rose-700 ring-1 ring-rose-200 transition hover:bg-rose-50">Decline</button>
                                    </form>
                                </div>
                            @endif
                        @else
                            <p class="mt-2 text-xs text-slate-500">No application on file.</p>
                        @endif
                    </section>

                    {{-- Identity --}}
                    <section class="rounded-2xl border border-slate-200/90 bg-white p-5">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-sm font-bold text-slate-900">Identity verification</h3>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $statusTone($idTone) }}">{{ $idLabel }}</span>
                        </div>

                        @if ($check)
                            <dl class="mt-3 divide-y divide-slate-100 text-xs">
                                @foreach ($dossier as $label => $value)
                                    <div class="grid grid-cols-[9.5rem_minmax(0,1fr)] gap-3 py-2">
                                        <dt class="text-slate-500">{{ $label }}</dt>
                                        <dd @class(['font-semibold text-slate-900', 'font-mono' => $label === $taxLabel])>{{ $value }}</dd>
                                    </div>
                                @endforeach
                                <div class="grid grid-cols-[9.5rem_minmax(0,1fr)] gap-3 py-2">
                                    <dt class="text-slate-500">ID upload</dt>
                                    <dd>
                                        @if (filled($check->document_path))
                                            @if ($canReview)
                                                <a href="{{ route('operations.identity.document', $check) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-bold text-desk-teal hover:underline">
                                                    View document
                                                    @include('partials.desk.icon', ['name' => 'external', 'class' => 'size-3.5'])
                                                </a>
                                            @else
                                                <span class="font-semibold text-slate-900">On file</span>
                                            @endif
                                        @else
                                            <span class="text-slate-500">Not requested. Use “Request information” to ask for one.</span>
                                        @endif
                                    </dd>
                                </div>
                                <div class="grid grid-cols-[9.5rem_minmax(0,1fr)] gap-3 py-2">
                                    <dt class="text-slate-500">Selfie</dt>
                                    <dd>
                                        @if (filled($check->selfie_path))
                                            @if ($canReview)
                                                <a href="{{ route('operations.identity.selfie', $check) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-bold text-desk-teal hover:underline">
                                                    View selfie
                                                    @include('partials.desk.icon', ['name' => 'external', 'class' => 'size-3.5'])
                                                </a>
                                            @else
                                                <span class="font-semibold text-slate-900">On file</span>
                                            @endif
                                            <span class="ml-1 text-slate-400">· compare it with the ID photo</span>
                                        @else
                                            <span class="text-slate-500">Not requested.</span>
                                        @endif
                                    </dd>
                                </div>
                            </dl>

                            @if (filled($check->staff_note))
                                <p class="mt-3 rounded-xl bg-amber-50 px-3 py-2.5 text-xs text-amber-900"><span class="font-bold">Note to customer:</span> {{ $check->staff_note }}</p>
                            @endif
                            @if ($check->reviewed_at)
                                <p class="mt-3 text-[11px] text-slate-400">Last reviewed {{ $check->reviewed_at->format('M j, Y · g:i A') }} by {{ $check->reviewer?->name ?? 'staff' }}.</p>
                            @endif

                            @if ($check->status === \App\IdentityStatus::Submitted && $canReview && ! $isSelf)
                                <div class="mt-4 space-y-2 border-t border-slate-100 pt-4">
                                    <form method="POST" action="{{ route('operations.identity.accept', $check) }}">
                                        @csrf
                                        <input type="hidden" name="return_to" value="users">
                                        <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-desk-teal px-4 text-xs font-bold text-white transition hover:bg-emerald-600">
                                            @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-4'])
                                            Verify identity
                                        </button>
                                    </form>

                                    @foreach ([
                                        ['operations.identity.question', 'Request information', 'Tell the customer what you need, for example a photo of their driver’s license.', 'Send request', 'text-sky-800 ring-sky-200 hover:bg-sky-50'],
                                        ['operations.identity.decline', 'Decline identity', 'Explain why the identity could not be verified. The customer will see this note.', 'Decline', 'text-rose-700 ring-rose-200 hover:bg-rose-50'],
                                    ] as [$route, $summary, $placeholder, $submit, $tone])
                                        <details class="group rounded-xl ring-1 ring-slate-200" @if ($errors->has('note') && old('action') === $route) open @endif>
                                            <summary class="flex cursor-pointer list-none items-center justify-between px-3.5 py-2.5 text-xs font-bold text-slate-700">
                                                {{ $summary }}
                                                @include('partials.desk.icon', ['name' => 'chevron-down', 'class' => 'size-4 text-slate-400 transition group-open:rotate-180'])
                                            </summary>
                                            <form method="POST" action="{{ route($route, $check) }}" class="space-y-2 px-3.5 pb-3.5">
                                                @csrf
                                                <input type="hidden" name="return_to" value="users">
                                                <input type="hidden" name="action" value="{{ $route }}">
                                                <textarea name="note" rows="3" maxlength="500" required placeholder="{{ $placeholder }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-900 outline-none placeholder:text-slate-400 focus:border-desk-teal focus:ring-2 focus:ring-desk-teal/20">{{ old('action') === $route ? old('note') : '' }}</textarea>
                                                <button type="submit" class="inline-flex h-8 items-center rounded-lg px-3 text-xs font-bold ring-1 transition {{ $tone }}">{{ $submit }}</button>
                                            </form>
                                        </details>
                                    @endforeach
                                </div>
                            @endif
                        @else
                            <p class="mt-2 text-xs text-slate-500">No identity details on file.</p>
                        @endif
                    </section>

                    {{-- Account --}}
                    <section class="rounded-2xl border border-slate-200/90 bg-white p-5">
                        <h3 class="text-sm font-bold text-slate-900">Account</h3>
                        <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <dt class="text-slate-500">Joined</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900">{{ $selected->created_at?->format('M j, Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Account details</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900">
                                    @if ($selected->accountDetail?->isActive())
                                        Issued · <span class="font-mono">{{ $selected->accountDetail->maskedAccountNumber() }}</span>
                                    @elseif ($selected->accountDetail)
                                        Requested
                                    @else
                                        Not issued
                                    @endif
                                </dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-slate-500">Balances</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900">{{ $balances->isEmpty() ? 'No funds' : $balances->implode(' · ') }}</dd>
                            </div>
                        </dl>

                        @if ($canOperate && ! $selected->staff)
                            <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                                <a href="{{ route('operations.credit') }}?account_id={{ $selected->id }}" class="inline-flex h-9 items-center gap-1.5 rounded-xl px-4 text-xs font-bold text-slate-700 ring-1 ring-slate-200 transition hover:text-desk-teal hover:ring-desk-teal">
                                    @include('partials.desk.icon', ['name' => 'plus', 'class' => 'size-3.5'])
                                    Manual credit
                                </a>
                                @if ($selected->isFrozen())
                                    <form method="POST" action="{{ route('operations.accounts.unfreeze', $selected) }}">
                                        @csrf
                                        <input type="hidden" name="return_to" value="users">
                                        <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-desk-navy px-4 text-xs font-bold text-white transition hover:bg-slate-800">Unfreeze account</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('operations.accounts.freeze', $selected) }}" data-confirm="Freeze the account for {{ $selected->name }}? Outgoing money will be paused.">
                                        @csrf
                                        <input type="hidden" name="return_to" value="users">
                                        <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-xl px-4 text-xs font-bold text-rose-700 ring-1 ring-rose-200 transition hover:bg-rose-50">
                                            @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-3.5'])
                                            Freeze account
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </section>
                </div>
            </div>
        </div>
    @endif
</x-desk-page>
@endsection

@push('scripts')
    <script>
        (() => {
            const directory = document.querySelector('[data-user-directory]');

            if (directory) {
                const search = directory.querySelector('[data-user-search]');
                const tabs = [...directory.querySelectorAll('[data-user-filter]')];
                const rows = [...directory.querySelectorAll('[data-user-row]')];
                const empty = directory.querySelector('[data-user-empty]');
                let filter = 'all';

                const apply = () => {
                    const term = (search?.value ?? '').trim().toLowerCase();
                    let visible = 0;

                    rows.forEach((row) => {
                        const show = row.dataset.tags.split(' ').includes(filter) && (term === '' || row.dataset.search.includes(term));
                        row.hidden = ! show;
                        visible += show ? 1 : 0;
                    });

                    if (empty) {
                        empty.hidden = visible > 0;
                    }
                };

                tabs.forEach((tab) => tab.addEventListener('click', () => {
                    filter = tab.dataset.userFilter;
                    tabs.forEach((other) => other.setAttribute('aria-selected', other === tab ? 'true' : 'false'));
                    apply();
                }));
                search?.addEventListener('input', apply);
            }

            document.querySelectorAll('form[data-confirm]').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (! window.confirm(form.dataset.confirm)) {
                        event.preventDefault();
                    }
                });
            });

            const panel = document.querySelector('[data-review-panel]');

            if (panel) {
                document.body.classList.add('overflow-hidden');
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        window.location.href = panel.dataset.closeUrl;
                    }
                });
            }
        })();
    </script>
@endpush
