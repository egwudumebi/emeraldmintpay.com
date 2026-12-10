@php
    $identityStatus ??= null;
    $applicationStatus ??= null;
    $hasPin ??= false;
    $funded ??= false;
    $unreadAlerts ??= 0;

    $identityDone = $identityStatus === \App\IdentityStatus::Accepted;
    $accountOpen = $identityDone && $applicationStatus !== \App\ApplicationStatus::Pending && $applicationStatus !== \App\ApplicationStatus::Declined;

    $status = match (true) {
        $identityStatus === \App\IdentityStatus::NeedsInformation => [
            'tone' => 'amber', 'icon' => 'upload', 'badge' => 'Action needed',
            'title' => 'We need a photo of your ID',
            'body' => 'We could not confirm every detail on your application. Add a photo of your government-issued ID and take a quick selfie so we can finish the review.',
            'action' => 'Upload your ID', 'primary' => true,
        ],
        $identityStatus === \App\IdentityStatus::Declined || $applicationStatus === \App\ApplicationStatus::Declined => [
            'tone' => 'rose', 'icon' => 'verify', 'badge' => 'Not approved',
            'title' => 'We could not open your account',
            'body' => 'Your application was not approved. You can see the details and contact support if you think this is a mistake.',
            'action' => 'See details', 'primary' => false,
        ],
        $identityStatus === null && $applicationStatus !== \App\ApplicationStatus::Pending => [
            'tone' => 'slate', 'icon' => 'identity', 'badge' => 'Not started',
            'title' => 'Verify your identity',
            'body' => 'We need to confirm who you are before we can open your account.',
            'action' => 'Start verification', 'primary' => true,
        ],
        $accountOpen => [
            'tone' => 'emerald', 'icon' => 'check', 'badge' => 'Verified',
            'title' => 'Your account is open',
            'body' => 'Your identity is verified. Finish the last steps below to start moving money.',
            'action' => null, 'primary' => false,
        ],
        default => [
            'tone' => 'sky', 'icon' => 'history', 'badge' => 'In review',
            'title' => 'We are reviewing your application',
            'body' => 'Your account application is waiting for staff review. Most reviews finish within one business day, and we will email you when it is done.',
            'action' => 'View status', 'primary' => false,
        ],
    };

    $tones = [
        'sky' => ['panel' => 'bg-sky-50/70 ring-sky-100', 'icon' => 'bg-sky-100 text-sky-700', 'badge' => 'bg-white text-sky-700 ring-sky-200', 'dot' => 'bg-sky-500'],
        'amber' => ['panel' => 'bg-amber-50/80 ring-amber-100', 'icon' => 'bg-amber-100 text-amber-700', 'badge' => 'bg-white text-amber-800 ring-amber-200', 'dot' => 'bg-amber-500'],
        'rose' => ['panel' => 'bg-rose-50/80 ring-rose-100', 'icon' => 'bg-rose-100 text-rose-700', 'badge' => 'bg-white text-rose-700 ring-rose-200', 'dot' => 'bg-rose-500'],
        'slate' => ['panel' => 'bg-slate-50 ring-slate-100', 'icon' => 'bg-slate-200 text-slate-700', 'badge' => 'bg-white text-slate-600 ring-slate-200', 'dot' => 'bg-slate-400'],
        'emerald' => ['panel' => 'bg-emerald-50/80 ring-emerald-100', 'icon' => 'bg-emerald-100 text-emerald-700', 'badge' => 'bg-white text-emerald-700 ring-emerald-200', 'dot' => 'bg-emerald-500'],
    ][$status['tone']];

    $milestones = [
        ['label' => 'Application submitted', 'done' => true],
        ['label' => 'Email confirmed', 'done' => true],
        ['label' => 'Identity review', 'done' => $identityDone],
        ['label' => 'Account open', 'done' => $accountOpen],
    ];
    $currentMilestone = collect($milestones)->search(fn (array $milestone): bool => ! $milestone['done']);

    $tasks = collect([
        ['title' => 'Add money', 'body' => 'Make your first deposit to start using your account.', 'icon' => 'add', 'action' => 'Add money', 'href' => route('desk.deposit'), 'done' => $funded, 'hint' => 'Optional'],
        ['title' => 'Set your transaction PIN', 'body' => 'A 4-digit PIN you will use to approve transfers and card payments.', 'icon' => 'lock', 'action' => 'Set PIN', 'href' => route('desk.security'), 'done' => $hasPin, 'hint' => 'Before your first transfer'],
    ]);

    $total = 3 + $tasks->count();
    $completed = 2 + ($identityDone ? 1 : 0) + $tasks->where('done', true)->count();
    $openTasks = $tasks->where('done', false);
@endphp

<section class="desk-enter mb-6 overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xs" aria-labelledby="onboarding-heading">
    <header class="flex flex-wrap items-end justify-between gap-4 px-5 pt-5 sm:px-6">
        <div>
            <p class="text-[11px] font-bold tracking-[0.14em] text-desk-teal uppercase">Account setup</p>
            <h2 id="onboarding-heading" class="mt-1 text-lg font-bold text-slate-900">Finish setting up your account</h2>
        </div>
        <div class="w-full sm:w-64">
            <div class="flex items-center justify-between text-xs">
                <span class="font-medium text-slate-500">{{ $completed }} of {{ $total }} complete</span>
            </div>
            <div class="mt-2 grid gap-1" style="grid-template-columns: repeat({{ $total }}, minmax(0, 1fr))" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $completed }}" aria-label="Setup progress">
                @for ($i = 0; $i < $total; $i++)
                    <span @class(['h-1.5 rounded-full', 'bg-desk-teal' => $i < $completed, 'bg-slate-200' => $i >= $completed])></span>
                @endfor
            </div>
        </div>
    </header>

    <div class="grid gap-4 p-5 sm:p-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
        {{-- Where the application stands --}}
        <div class="rounded-2xl p-5 ring-1 {{ $tones['panel'] }}">
            <div class="flex items-start gap-4">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl {{ $tones['icon'] }}">
                    @include('partials.desk.icon', ['name' => $status['icon']])
                </span>
                <div class="min-w-0 flex-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $tones['badge'] }}">
                        <span class="relative flex size-1.5">
                            @if ($status['tone'] === 'sky')
                                <span class="absolute inline-flex size-full animate-ping rounded-full opacity-60 {{ $tones['dot'] }}"></span>
                            @endif
                            <span class="relative inline-flex size-1.5 rounded-full {{ $tones['dot'] }}"></span>
                        </span>
                        {{ $status['badge'] }}
                    </span>
                    <h3 class="mt-2 text-base font-bold text-slate-900">{{ $status['title'] }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $status['body'] }}</p>
                </div>
            </div>

            <ol class="mt-5 grid grid-cols-4 gap-2" aria-label="Application progress">
                @foreach ($milestones as $index => $milestone)
                    <li class="min-w-0">
                        <span @class([
                            'block h-1 rounded-full',
                            'bg-emerald-500' => $milestone['done'],
                            $tones['dot'] => ! $milestone['done'] && $index === $currentMilestone,
                            'bg-slate-200' => ! $milestone['done'] && $index !== $currentMilestone,
                        ])></span>
                        <span @class([
                            'mt-2 flex items-center gap-1 text-[11px] leading-tight',
                            'font-medium text-slate-500' => $milestone['done'],
                            'font-bold text-slate-900' => ! $milestone['done'] && $index === $currentMilestone,
                            'text-slate-400' => ! $milestone['done'] && $index !== $currentMilestone,
                        ])>
                            @if ($milestone['done'])
                                @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-3 shrink-0 text-emerald-600'])
                            @endif
                            {{ $milestone['label'] }}
                        </span>
                    </li>
                @endforeach
            </ol>

            @if ($status['action'])
                <a href="{{ route('desk.identity') }}" @class([
                    'mt-5 inline-flex h-9 items-center gap-1.5 rounded-xl px-3.5 text-xs font-bold transition',
                    'bg-desk-navy text-white hover:bg-slate-800' => $status['primary'],
                    'bg-white text-slate-700 ring-1 ring-slate-200 hover:text-desk-teal hover:ring-desk-teal' => ! $status['primary'],
                ])>
                    {{ $status['action'] }}
                    @include('partials.desk.icon', ['name' => 'chevron-right', 'class' => 'size-3.5'])
                </a>
            @endif
        </div>

        {{-- What the customer can do meanwhile --}}
        <div class="flex flex-col">
            <h3 class="text-xs font-bold tracking-wide text-slate-500 uppercase">{{ $openTasks->isEmpty() ? 'You are all set' : 'While you wait' }}</h3>
            @if ($openTasks->isEmpty())
                <p class="mt-2 text-sm text-slate-600">There is nothing else for you to do. We will let you know as soon as the review is finished.</p>
            @else
                <ul class="mt-2 flex flex-1 flex-col gap-2">
                    @foreach ($openTasks as $task)
                        <li>
                            <a href="{{ $task['href'] }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 p-3.5 transition hover:-translate-y-0.5 hover:border-desk-teal/60 hover:shadow-sm">
                                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition group-hover:bg-desk-teal/10 group-hover:text-desk-teal">
                                    @include('partials.desk.icon', ['name' => $task['icon']])
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                        <span class="text-sm font-semibold text-slate-900">{{ $task['title'] }}</span>
                                        <span class="text-[11px] font-medium text-slate-400">{{ $task['hint'] }}</span>
                                    </span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ $task['body'] }}</span>
                                </span>
                                <span class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-desk-teal">
                                    <span class="hidden sm:inline">{{ $task['action'] }}</span>
                                    @include('partials.desk.icon', ['name' => 'chevron-right', 'class' => 'size-4 transition group-hover:translate-x-0.5'])
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    @if ($unreadAlerts > 0)
        <a href="{{ route('desk.alerts') }}" class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-3 text-sm transition hover:bg-slate-50 sm:px-6">
            <span class="flex items-center gap-2.5 text-slate-700">
                @include('partials.desk.icon', ['name' => 'bell', 'class' => 'size-4 text-desk-teal'])
                <span>You have {{ $unreadAlerts }} unread {{ \Illuminate\Support\Str::plural('alert', $unreadAlerts) }}.</span>
            </span>
            <span class="text-xs font-bold text-desk-teal">View alerts</span>
        </a>
    @endif
</section>
