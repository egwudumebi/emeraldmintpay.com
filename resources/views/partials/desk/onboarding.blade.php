@php
    $identityStatus ??= null;
    $hasPin ??= false;
    $funded ??= false;
    $identityDone = $identityStatus === \App\IdentityStatus::Accepted;
    $identityState = match ($identityStatus) {
        \App\IdentityStatus::Submitted => ['label' => 'In review', 'tone' => 'bg-sky-50 text-sky-700 ring-sky-200', 'action' => 'View'],
        \App\IdentityStatus::NeedsInformation => ['label' => 'Action needed', 'tone' => 'bg-amber-50 text-amber-800 ring-amber-200', 'action' => 'Upload your ID'],
        \App\IdentityStatus::Declined => ['label' => 'Not approved', 'tone' => 'bg-rose-50 text-rose-700 ring-rose-200', 'action' => 'Review'],
        \App\IdentityStatus::Accepted => ['label' => 'Verified', 'tone' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'action' => null],
        default => ['label' => 'Not started', 'tone' => 'bg-slate-100 text-slate-600 ring-slate-200', 'action' => 'Start'],
    };
    $steps = [
        ['title' => 'Submit your application', 'body' => '', 'done' => true],
        ['title' => 'Confirm your email', 'body' => '', 'done' => true],
        ['title' => 'Identity review', 'body' => $identityStatus === \App\IdentityStatus::NeedsInformation ? 'We could not confirm your details. Upload a photo of your ID to continue.' : 'We are checking your details. Most reviews finish within one business day.', 'done' => $identityDone, 'state' => $identityState, 'href' => route('desk.identity')],
        ['title' => 'Add money', 'body' => 'Make your first deposit to start using your account.', 'done' => $funded, 'state' => ['label' => 'Optional now', 'tone' => 'bg-slate-100 text-slate-600 ring-slate-200', 'action' => 'Add money'], 'href' => route('desk.deposit')],
        ['title' => 'Set your transaction PIN', 'body' => 'A 4-digit PIN to approve transfers and card payments.', 'done' => $hasPin, 'state' => ['label' => 'Before your first transfer', 'tone' => 'bg-slate-100 text-slate-600 ring-slate-200', 'action' => 'Set PIN'], 'href' => route('desk.security')],
    ];
    $completed = collect($steps)->where('done', true)->count();
    $progress = (int) round($completed / count($steps) * 100);
    $nextStep = collect($steps)->search(fn (array $step): bool => ! $step['done']);
@endphp

@if ($completed < count($steps))
    <section class="mb-6 overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xs" aria-labelledby="onboarding-heading">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h2 id="onboarding-heading" class="text-base font-bold text-slate-900">Finish setting up your account</h2>
                <p class="mt-0.5 text-sm text-slate-500">{{ $completed }} of {{ count($steps) }} steps complete. Transfers and cards open once your identity review is complete.</p>
            </div>
            <div class="flex w-full items-center gap-3 sm:w-56">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-gradient-to-r from-desk-teal to-emerald-400 transition-all duration-700" style="width: {{ $progress }}%"></div>
                </div>
                <span class="text-xs font-bold text-slate-700 tabular-nums">{{ $progress }}%</span>
            </div>
        </div>
        <ol class="divide-y divide-slate-100">
            @foreach ($steps as $index => $step)
                <li @class(['flex items-center gap-4 px-5 py-3.5 sm:px-6', 'bg-emerald-50/30' => $index === $nextStep])>
                    @if ($step['done'])
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
                            @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-4'])
                        </span>
                    @else
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full border-2 border-slate-200 text-xs font-bold text-slate-500">{{ $index + 1 }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p @class(['text-sm font-semibold', 'text-slate-400 line-through decoration-slate-300' => $step['done'], 'text-slate-900' => ! $step['done']])>{{ $step['title'] }}</p>
                        @unless ($step['done'])
                            <p class="text-xs text-slate-500">{{ $step['body'] }}</p>
                        @endunless
                    </div>
                    @if (! $step['done'] && isset($step['state']))
                        <span class="hidden rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 sm:inline-flex {{ $step['state']['tone'] }}">{{ $step['state']['label'] }}</span>
                        @if ($step['state']['action'])
                            <a href="{{ $step['href'] }}" class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-xl bg-desk-navy px-3.5 text-xs font-bold text-white transition hover:bg-slate-800">
                                {{ $step['state']['action'] }}
                                @include('partials.desk.icon', ['name' => 'chevron-right', 'class' => 'size-3.5'])
                            </a>
                        @endif
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
@endif
