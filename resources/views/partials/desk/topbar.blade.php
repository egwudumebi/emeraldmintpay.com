@php
    $account = auth()->user();
    $isStaff = $account instanceof \App\Models\User && $account->staff;
@endphp

<header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur">
    <div class="flex items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-3">
        <div class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">
            <button
                type="button"
                data-desk-toggle
                class="inline-flex size-10 items-center justify-center rounded-full border border-slate-200 text-slate-600 lg:hidden"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-600 lg:hidden"
                aria-expanded="false"
                aria-controls="book-menu"
            >
                <span class="sr-only">Open menu</span>
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                </svg>
            </button>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $title }}</h1>
                    <h1 class="truncate text-lg font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $title }}</h1>
                    @if ($isStaff)
                        <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-black tracking-wider text-desk-teal uppercase ring-1 ring-emerald-200">
                        <span class="hidden items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-black tracking-wider text-desk-teal uppercase ring-1 ring-emerald-200 sm:inline-flex">
                            <span class="size-1.5 rounded-full bg-desk-teal"></span>
                            {{ $account->staff_role?->label() ?? 'Admin' }}
                        </span>
                    @endif
                </div>
                <p class="truncate text-sm text-slate-500">{{ $greeting ?? ('Welcome back, '.($account?->name ?? 'client')) }}</p>
                <p class="truncate text-xs text-slate-500 sm:text-sm">{{ $greeting ?? ('Welcome back, '.($account?->name ?? 'client')) }}</p>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            @if ($isStaff)
                @if (request()->routeIs('operations*'))
                    <a href="{{ route('desk') }}" class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3.5 text-xs font-bold text-slate-700 transition hover:border-desk-teal hover:bg-white hover:text-desk-teal">
                        <span>Switch to Client View</span>
                    <a href="{{ route('desk') }}" class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 text-xs font-bold text-slate-700 transition hover:border-desk-teal hover:bg-white hover:text-desk-teal sm:px-3.5">
                        <span class="sm:hidden">Client</span>
                        <span class="hidden sm:inline">Switch to Client View</span>
                        <span>→</span>
                    </a>
                @else
                    <a href="{{ route('operations') }}" class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full bg-desk-navy px-3.5 text-xs font-bold text-emerald-300 shadow-2xs transition hover:bg-slate-800">
                    <a href="{{ route('operations') }}" class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full bg-desk-navy px-3 text-xs font-bold text-emerald-300 shadow-2xs transition hover:bg-slate-800 sm:px-3.5">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        <span>Admin Console</span>
                        <span class="sm:hidden">Admin</span>
                        <span class="hidden sm:inline">Admin Console</span>
                    </a>
                @endif
            @endif

            <a href="{{ route('desk.alerts') }}" class="relative inline-flex size-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:border-desk-teal hover:text-desk-teal" aria-label="Alerts">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 16h12l-1.2-2.2a6 6 0 0 1-.8-3V9a4 4 0 0 0-8 0v1.8a6 6 0 0 1-.8 3L6 16Zm4 2a2 2 0 0 0 4 0" />
                </svg>
                @if (($unreadAlerts ?? 0) > 0)
                    <span class="absolute top-1.5 right-1.5 size-2 rounded-full bg-desk-teal"></span>
                @endif
            </a>
            @unless ($isStaff && request()->routeIs('operations*'))
                <a href="{{ route('desk.deposit') }}" class="hidden h-10 items-center justify-center rounded-full bg-desk-teal px-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#17b889] sm:inline-flex sm:px-4">+ Add Money</a>
            @endunless
        </div>
    </div>
</header>
