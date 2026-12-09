@props([
    'title',
    'lede' => null,
])

@php
    $account = auth()->user();
@endphp

<div class="min-h-screen bg-desk-canvas text-slate-900 lg:grid lg:grid-cols-[15.5rem_minmax(0,1fr)]">
    @include('partials.desk.sidebar')
    <button type="button" data-desk-backdrop class="fixed inset-0 z-40 hidden bg-black/50 lg:hidden" aria-label="Close menu"></button>

    <div class="min-w-0">
        @include('partials.desk.topbar', [
            'title' => $title,
            'greeting' => 'Welcome back, '.($account?->name ?? 'client'),
        ])

        <main class="px-4 py-5 sm:px-6 lg:px-8">
            @if ($lede)
                <p class="mb-5 max-w-3xl text-sm leading-relaxed text-slate-600">{{ $lede }}</p>
            @endif
            {{ $slot }}
            <footer class="mt-10 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/80 pt-5 text-xs text-slate-400">
                <p>&copy; {{ now()->year }} Emerald Mint Pay. All rights reserved.</p>
                <p class="text-slate-400/80">Emerald Mint Pay Private &amp; Commercial Banking</p>
            </footer>
        </main>
    </div>
</div>
