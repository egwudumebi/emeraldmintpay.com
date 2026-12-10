@php
    $account = auth()->user();
    $isStaff = $account instanceof \App\Models\User && $account->staff;
    $onOperations = request()->routeIs('operations*');
    $firstName = $account instanceof \App\Models\User ? ($account->first_name ?: \Illuminate\Support\Str::before($account->name, ' ')) : 'there';
    $initials = $account instanceof \App\Models\User
        ? collect(explode(' ', $account->name))->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('')
        : 'EM';
    $menuLink = 'flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-slate-900';
@endphp

<header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl">
    <div class="flex items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <button
                type="button"
                data-desk-toggle
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-50 lg:hidden"
                aria-expanded="false"
                aria-controls="book-menu"
            >
                <span class="sr-only">Open menu</span>
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" /></svg>
            </button>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="truncate text-lg font-bold tracking-tight text-slate-900 sm:text-xl">{{ $title }}</h1>
                    @if ($isStaff)
                        <span class="hidden items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-black tracking-wider text-desk-teal uppercase ring-1 ring-emerald-200 sm:inline-flex">
                            <span class="size-1.5 rounded-full bg-desk-teal"></span>
                            {{ $account->staff_role?->label() ?? 'Admin' }}
                        </span>
                    @endif
                </div>
                <p class="truncate text-xs text-slate-500 sm:text-sm">Welcome back, {{ $firstName }} · {{ now()->format('l, F j') }}</p>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @if ($isStaff)
                <a href="{{ $onOperations ? route('desk') : route('operations') }}" class="hidden h-10 items-center gap-1.5 rounded-xl border border-slate-200 px-3 text-xs font-bold text-slate-700 transition hover:border-desk-teal hover:text-desk-teal md:inline-flex">
                    @include('partials.desk.icon', ['name' => $onOperations ? 'dashboard' : 'operations', 'class' => 'size-4'])
                    {{ $onOperations ? 'Client view' : 'Admin console' }}
                </a>
            @endif

            @unless ($onOperations)
                <div class="relative" data-menu>
                    <button type="button" data-menu-button aria-haspopup="menu" aria-expanded="false" class="inline-flex h-10 items-center gap-2 rounded-xl bg-desk-teal px-3 text-sm font-semibold text-white shadow-[0_8px_20px_-8px_rgba(29,191,138,0.8)] transition hover:bg-[#17b889] sm:px-4">
                        @include('partials.desk.icon', ['name' => 'transfer', 'class' => 'size-4'])
                        <span class="hidden sm:inline">Move money</span>
                        <span data-menu-chevron class="transition duration-200">@include('partials.desk.icon', ['name' => 'chevron-down', 'class' => 'size-3.5'])</span>
                    </button>
                    <div data-menu-panel role="menu" class="menu-panel absolute right-0 z-40 mt-2 w-64 rounded-2xl border border-slate-200/80 bg-white p-1.5 shadow-[0_20px_50px_-12px_rgba(15,23,42,0.25)]">
                        @foreach ([
                            ['Send money', 'ACH, wire or internal transfer', route('desk.payments'), 'send'],
                            ['Add money', 'Fund your account', route('desk.deposit'), 'add'],
                            ['Beneficiaries', 'Manage saved recipients', route('desk.beneficiaries'), 'people'],
                            ['Account details', 'Share your routing details', route('desk.account-details'), 'bank'],
                        ] as [$label, $hint, $href, $icon])
                            <a href="{{ $href }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-slate-50">
                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-desk-teal ring-1 ring-emerald-100">@include('partials.desk.icon', ['name' => $icon])</span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-slate-900">{{ $label }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ $hint }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endunless

            <a href="{{ route('desk.alerts') }}" class="relative inline-flex size-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-desk-teal hover:text-desk-teal" aria-label="Alerts{{ ($unreadAlerts ?? 0) > 0 ? ' ('.$unreadAlerts.' unread)' : '' }}">
                @include('partials.desk.icon', ['name' => 'bell', 'class' => 'size-5'])
                @if (($unreadAlerts ?? 0) > 0)
                    <span class="absolute -top-1 -right-1 inline-flex min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ring-2 ring-white">{{ $unreadAlerts > 9 ? '9+' : $unreadAlerts }}</span>
                @endif
            </a>

            @if ($account instanceof \App\Models\User)
                <div class="relative" data-menu>
                    <button type="button" data-menu-button aria-haspopup="menu" aria-expanded="false" class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white pr-2 pl-1 transition hover:border-slate-300" aria-label="Account menu">
                        <span class="inline-flex size-8 items-center justify-center rounded-lg bg-gradient-to-br from-desk-teal to-emerald-600 text-xs font-bold text-white">{{ $initials }}</span>
                        <span data-menu-chevron class="text-slate-400 transition duration-200">@include('partials.desk.icon', ['name' => 'chevron-down', 'class' => 'size-3.5'])</span>
                    </button>
                    <div data-menu-panel role="menu" class="menu-panel absolute right-0 z-40 mt-2 w-64 rounded-2xl border border-slate-200/80 bg-white p-1.5 shadow-[0_20px_50px_-12px_rgba(15,23,42,0.25)]">
                        <div class="border-b border-slate-100 px-3 pt-2 pb-3">
                            <p class="truncate text-sm font-bold text-slate-900">{{ $account->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $account->email }}</p>
                        </div>
                        <div class="py-1.5">
                            <a href="{{ route('desk.profile') }}" role="menuitem" class="{{ $menuLink }}">@include('partials.desk.icon', ['name' => 'profile', 'class' => 'size-4 text-slate-400'])Profile</a>
                            <a href="{{ route('desk.security') }}" role="menuitem" class="{{ $menuLink }}">@include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-4 text-slate-400'])Security &amp; PIN</a>
                            <a href="{{ route('desk.agreements') }}" role="menuitem" class="{{ $menuLink }}">@include('partials.desk.icon', ['name' => 'agreements', 'class' => 'size-4 text-slate-400'])Agreements</a>
                            <a href="{{ route('desk.support') }}" role="menuitem" class="{{ $menuLink }}">@include('partials.desk.icon', ['name' => 'help', 'class' => 'size-4 text-slate-400'])Help &amp; support</a>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 pt-1.5">
                            @csrf
                            <button type="submit" role="menuitem" class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                @include('partials.desk.icon', ['name' => 'logout', 'class' => 'size-4'])
                                Sign out
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</header>
