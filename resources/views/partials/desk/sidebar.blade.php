@php
    $account = auth()->user();
    $initials = 'EM';

    if ($account instanceof \App\Models\User) {
        $initials = \Illuminate\Support\Str::of($account->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))
            ->implode('');
    }

    $isStaff = $account instanceof \App\Models\User && $account->staff;

    $sections = [
        'Overview' => [
            ['label' => 'Dashboard', 'href' => route('desk'), 'active' => request()->routeIs('desk'), 'icon' => 'dashboard'],
            ['label' => 'Account Details', 'href' => route('desk.account-details'), 'active' => request()->routeIs('desk.account-details'), 'icon' => 'bank'],
        ],
        'Money' => [
            ['label' => 'Transfer', 'href' => route('desk.payments'), 'active' => request()->routeIs('desk.payments*'), 'icon' => 'send'],
            ['label' => 'Add Money', 'href' => route('desk.deposit'), 'active' => request()->routeIs('desk.deposit*'), 'icon' => 'add'],
            ['label' => 'Transactions', 'href' => route('desk.activity'), 'active' => request()->routeIs('desk.activity'), 'icon' => 'transactions'],
            ['label' => 'Statements', 'href' => route('desk.statements'), 'active' => request()->routeIs('desk.statements'), 'icon' => 'statement'],
        ],
        'Cards & payees' => [
            ['label' => 'My Cards', 'href' => route('desk.cards'), 'active' => request()->routeIs('desk.cards*'), 'icon' => 'card'],
            ['label' => 'Beneficiaries', 'href' => route('desk.beneficiaries'), 'active' => request()->routeIs('desk.beneficiaries*'), 'icon' => 'people'],
        ],
        'Account' => [
            ['label' => 'Verification', 'href' => route('desk.identity'), 'active' => request()->routeIs('desk.identity'), 'icon' => 'verify'],
            ['label' => 'Security', 'href' => route('desk.security'), 'active' => request()->routeIs('desk.security*'), 'icon' => 'lock'],
            ['label' => 'Alerts', 'href' => route('desk.alerts'), 'active' => request()->routeIs('desk.alerts*'), 'icon' => 'bell', 'count' => $unreadAlerts ?? 0],
            ['label' => 'Agreements', 'href' => route('desk.agreements'), 'active' => request()->routeIs('desk.agreements'), 'icon' => 'agreements'],
        ],
        'Help' => [
            ['label' => 'All Services', 'href' => route('desk.services'), 'active' => request()->routeIs('desk.services'), 'icon' => 'grid'],
            ['label' => 'Support', 'href' => route('desk.support'), 'active' => request()->routeIs('desk.support*'), 'icon' => 'support'],
        ],
    ];

    if ($isStaff) {
        $sections['Staff'] = [
            ['label' => 'Operations', 'href' => route('operations'), 'active' => request()->routeIs('operations*'), 'icon' => 'operations'],
        ];
    }
@endphp

<aside id="book-menu" data-desk-panel class="border-r border-white/5 bg-desk-navy text-white" aria-label="Book menu">
    <div class="flex h-full min-h-0 flex-col">
        <a href="{{ $isStaff ? route('operations') : route('desk') }}" class="inline-flex items-center gap-2.5 px-5 py-5">
            <img src="{{ asset('images/logo-mark.png') }}" alt="" class="size-9" width="36" height="36">
            <div class="flex flex-col">
                <span class="text-sm font-extrabold tracking-[0.18em] text-white uppercase">Mint</span>
                @if ($isStaff)
                    <span class="text-[9px] font-black tracking-widest text-emerald-400 uppercase">Admin Portal</span>
                @endif
            </div>
        </a>

        @if ($isStaff)
            {{-- Prominent Quick-Switch banner for Staff / Platform Admins --}}
            <div class="mx-3 mb-2 rounded-2xl bg-white/5 p-2.5 ring-1 ring-white/10">
                <p class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">Active Workspace</p>
                <div class="mt-1.5 flex items-center justify-between gap-1">
                    <a
                        href="{{ route('operations') }}"
                        @class([
                            'flex-1 rounded-lg px-2 py-1 text-center text-xs font-bold transition',
                            'bg-desk-teal text-white shadow-2xs' => request()->routeIs('operations*'),
                            'text-slate-300 hover:bg-white/10 hover:text-white' => ! request()->routeIs('operations*'),
                        ])
                    >Admin Desk</a>
                    <a
                        href="{{ route('desk') }}"
                        @class([
                            'flex-1 rounded-lg px-2 py-1 text-center text-xs font-bold transition',
                            'bg-desk-teal text-white shadow-2xs' => ! request()->routeIs('operations*'),
                            'text-slate-300 hover:bg-white/10 hover:text-white' => request()->routeIs('operations*'),
                        ])
                    >Client View</a>
                </div>
            </div>
        @endif

        <nav class="desk-scroll flex flex-1 flex-col gap-0.5 overflow-y-auto px-3 pb-4" aria-label="Book">
            @if ($isStaff && request()->routeIs('operations*'))
                @php
                    $pendingCardAppsBadge = \App\Models\CardApplication::where('status', \App\CardApplicationStatus::Pending)->count();
                    $pendingDepositsBadge = \App\Models\DepositRequest::where('status', \App\DepositStatus::Pending)->count();
                    $pendingTxBadge = $pendingCardAppsBadge + $pendingDepositsBadge;
                @endphp
                {{-- Dedicated Admin Navigation Lane (Simple Menu Titles) --}}
                <a href="{{ route('operations') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-bold transition',
                    'bg-desk-teal text-white shadow-2xs' => request()->routeIs('operations') && !request()->routeIs('operations.*'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !(request()->routeIs('operations') && !request()->routeIs('operations.*')),
                ])>
                    @include('partials.desk.icon', ['name' => 'dashboard'])
                    <span class="min-w-0 flex-1 truncate">Dashboard</span>
                </a>
                <a href="{{ route('operations.users') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('operations.users'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('operations.users'),
                ])>
                    @include('partials.desk.icon', ['name' => 'profile'])
                    <span class="min-w-0 flex-1 truncate">Users</span>
                </a>
                <a href="{{ route('operations.transactions') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('operations.transactions'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('operations.transactions'),
                ])>
                    @include('partials.desk.icon', ['name' => 'transfer'])
                    <span class="min-w-0 flex-1 truncate">Transactions</span>
                    @if ($pendingTxBadge > 0)
                        <span class="rounded-full bg-amber-400 px-2 py-0.5 font-mono text-[10px] font-black text-slate-950">{{ $pendingTxBadge }}</span>
                    @endif
                </a>
                <a href="{{ route('operations.cards') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('operations.cards'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('operations.cards'),
                ])>
                    @include('partials.desk.icon', ['name' => 'card'])
                    <span class="min-w-0 flex-1 truncate">Cards</span>
                    @if ($pendingCardAppsBadge > 0)
                        <span class="rounded-full bg-amber-400 px-2 py-0.5 font-mono text-[10px] font-black text-slate-950">{{ $pendingCardAppsBadge }}</span>
                    @endif
                </a>
                <a href="{{ route('operations.cryptos') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('operations.cryptos'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('operations.cryptos'),
                ])>
                    @include('partials.desk.icon', ['name' => 'coins'])
                    <span class="min-w-0 flex-1 truncate">Cryptos</span>
                </a>
                <a href="{{ route('operations.credit') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('operations.credit'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('operations.credit'),
                ])>
                    @include('partials.desk.icon', ['name' => 'plus'])
                    <span class="min-w-0 flex-1 truncate">Manual Credit</span>
                </a>
                <a href="{{ route('operations.fees') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('operations.fees'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('operations.fees'),
                ])>
                    @include('partials.desk.icon', ['name' => 'receipt'])
                    <span class="min-w-0 flex-1 truncate">Fees</span>
                </a>
                <a href="{{ route('desk.screening') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('desk.screening*'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('desk.screening*'),
                ])>
                    @include('partials.desk.icon', ['name' => 'shield'])
                    <span class="min-w-0 flex-1 truncate">Sanctions</span>
                </a>
                <a href="{{ route('operations.audit') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('operations.audit'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('operations.audit'),
                ])>
                    @include('partials.desk.icon', ['name' => 'lock'])
                    <span class="min-w-0 flex-1 truncate">Audit</span>
                </a>
                <a href="{{ route('desk.support') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('desk.support*'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('desk.support*'),
                ])>
                    @include('partials.desk.icon', ['name' => 'support'])
                    <span class="min-w-0 flex-1 truncate">Support</span>
                </a>
                <a href="{{ route('desk.profile') }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                    'bg-desk-teal text-white font-bold shadow-2xs' => request()->routeIs('desk.profile*'),
                    'text-white/75 hover:bg-white/5 hover:text-white' => !request()->routeIs('desk.profile*'),
                ])>
                    @include('partials.desk.icon', ['name' => 'profile'])
                    <span class="min-w-0 flex-1 truncate">Profile</span>
                </a>

                <div class="my-2 border-t border-white/10 pt-2">
                    <p class="px-3 text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">View</p>
                </div>

                <a href="{{ route('desk') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-xs font-semibold text-slate-300 transition hover:bg-white/5 hover:text-white">
                    @include('partials.desk.icon', ['name' => 'dashboard'])
                    <span class="min-w-0 flex-1 truncate">Client View</span>
                </a>
            @else
                {{-- Standard client menu, grouped by task --}}
                @foreach ($sections as $heading => $items)
                    <p class="mt-4 mb-1 px-3 text-[10px] font-bold tracking-[0.16em] text-white/35 uppercase first:mt-1">{{ $heading }}</p>
                    @foreach ($items as $item)
                        <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif @class([
                            'group relative flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition duration-200',
                            'bg-white/[0.08] text-white' => $item['active'],
                            'text-white/65 hover:bg-white/[0.04] hover:text-white' => ! $item['active'],
                        ])>
                            @if ($item['active'])
                                <span class="absolute inset-y-1.5 left-0 w-[3px] rounded-full bg-desk-teal" aria-hidden="true"></span>
                            @endif
                            <span @class(['transition duration-200 group-hover:scale-110', 'text-desk-teal' => $item['active'], 'text-white/50 group-hover:text-white' => ! $item['active']])>
                                @include('partials.desk.icon', ['name' => $item['icon']])
                            </span>
                            <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                            @if (($item['count'] ?? 0) > 0)
                                <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-desk-teal px-1.5 text-[11px] font-bold text-white">{{ $item['count'] }}</span>
                            @endif
                        </a>
                    @endforeach
                @endforeach
            @endif
        </nav>

        @if ($account instanceof \App\Models\User)
            <div class="border-t border-white/10 p-3">
                <div class="flex items-center gap-3 rounded-2xl bg-white/[0.04] p-2.5">
                    <a href="{{ route('desk.profile') }}" class="flex min-w-0 flex-1 items-center gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-xs {{ $isStaff ? 'bg-gradient-to-br from-emerald-400 to-teal-500 font-black text-slate-950' : 'bg-gradient-to-br from-desk-teal to-emerald-600 font-bold text-white' }}">{{ $initials }}</span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-white">{{ $account->name }}</span>
                            <span class="block text-[10px] font-bold tracking-wider text-emerald-400 uppercase">{{ $isStaff ? ($account->staff_role?->label() ?? 'Staff') : $account->entity->label() }}</span>
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg text-white/50 transition hover:bg-white/10 hover:text-white" aria-label="Sign out" title="Sign out">
                            @include('partials.desk.icon', ['name' => 'logout'])
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</aside>
