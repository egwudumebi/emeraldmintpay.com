@php
    $links = [
        ['label' => 'Personal Banking', 'href' => route('banking'), 'route' => 'banking'],
        ['label' => 'Exchange Rates', 'href' => route('home').'#rates', 'route' => 'rates'],
        ['label' => 'Cards', 'href' => route('cards'), 'route' => 'cards'],
        ['label' => 'Security', 'href' => route('security'), 'route' => 'security'],
        ['label' => 'Company', 'href' => route('company'), 'route' => 'company'],
    ];
@endphp

<header data-site-nav @class([
    'sticky top-0 z-50 border-b transition-all duration-300',
    'is-scrolled border-white/10 bg-obsidian' => $navSolid ?? false,
    'border-transparent bg-transparent' => ! ($navSolid ?? false),
])>
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-4 lg:px-8">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-lg font-extrabold tracking-tight">
            <img src="{{ asset('images/logo-mark.png') }}" alt="" class="size-9" width="36" height="36">
            <span class="text-white">Emerald</span>
            <span class="text-mint">Mint</span>
        </a>

        <nav class="hidden items-center gap-7 lg:flex" aria-label="Primary">
            @foreach ($links as $link)
                @php $active = request()->routeIs($link['route']); @endphp
                <a href="{{ $link['href'] }}" @class([
                    'relative text-sm font-medium transition hover:text-mint',
                    'text-mint' => $active,
                    'text-silver/80' => ! $active,
                ])>
                    {{ $link['label'] }}
                    @if ($active)
                        <span class="absolute -bottom-2.5 left-0 h-0.5 w-full rounded-full bg-mint"></span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-4 lg:flex">
            @auth
                <a href="{{ route('desk') }}" @class(['text-sm font-medium transition hover:text-mint', 'text-mint' => request()->routeIs('desk'), 'text-silver' => ! request()->routeIs('desk')])>Your book</a>
                @if (auth()->user()?->staff)
                    <a href="{{ route('operations') }}" @class(['text-sm font-medium transition hover:text-mint', 'text-mint' => request()->routeIs('operations*'), 'text-silver' => ! request()->routeIs('operations*')])>Operations</a>
                @endif
                <a href="{{ route('desk.alerts') }}" @class(['inline-flex items-center text-sm font-medium transition hover:text-mint', 'text-mint' => request()->routeIs('desk.alerts*'), 'text-silver' => ! request()->routeIs('desk.alerts*')])>
                    Alerts
                    @if (($unreadAlerts ?? 0) > 0)
                        <span class="ml-1.5 inline-flex min-w-5 items-center justify-center rounded-full bg-mint px-1.5 text-[11px] font-semibold text-obsidian">{{ $unreadAlerts }}</span>
                    @endif
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm font-medium text-silver transition hover:text-white">Sign out</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="inline-flex h-10 items-center rounded-xl border border-white/80 px-4 text-sm font-bold text-white transition hover:bg-white hover:text-obsidian">Log in</a>
                <a href="{{ route('register') }}" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-mint px-4 text-sm font-bold text-obsidian transition hover:bg-neon">
                    Open an Account
                    @if (request()->routeIs('convert'))
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    @endif
                </a>
            @endauth
        </div>

        <button
            type="button"
            data-nav-toggle
            class="inline-flex size-10 items-center justify-center rounded-full border border-white/15 text-silver lg:hidden"
            aria-expanded="false"
            aria-controls="mobile-nav"
        >
            <span class="sr-only">Open menu</span>
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
            </svg>
        </button>
    </div>

    <nav id="mobile-nav" data-nav-panel class="hidden border-t border-white/10 bg-obsidian/90 px-6 py-4 lg:hidden" aria-label="Mobile">
        <div class="flex flex-col gap-3">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}" class="rounded-xl px-3 py-2 text-sm font-medium text-silver hover:bg-white/5 hover:text-mint">
                    {{ $link['label'] }}
                </a>
            @endforeach
            @auth
                <a href="{{ route('desk') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-silver hover:bg-white/5 hover:text-mint">Your book</a>
                @if (auth()->user()?->staff)
                    <a href="{{ route('operations') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-silver hover:bg-white/5 hover:text-mint">Operations</a>
                @endif
                <a href="{{ route('desk.alerts') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-silver hover:bg-white/5 hover:text-mint">Alerts @if (($unreadAlerts ?? 0) > 0)({{ $unreadAlerts }})@endif</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-xl px-3 py-2 text-left text-sm font-medium text-silver hover:bg-white/5 hover:text-white">Sign out</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-silver hover:bg-white/5 hover:text-white">Log in</a>
                <a href="{{ route('register') }}" class="mt-1 inline-flex items-center justify-center rounded-full bg-mint px-4 py-2.5 text-sm font-semibold text-obsidian">
                    Open an Account
                </a>
            @endauth
        </div>
    </nav>
</header>
