@extends('layouts.app')

@section('title', 'All Services — Emerald Mint')

@section('content')
<x-desk-page title="All Services" lede="Explore the full suite of treasury operations, institutional clearing, asset management, and security infrastructure.">
    {{-- Header Banner Card --}}
    <div class="mb-8 overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-sm">
        <div class="relative overflow-hidden bg-gradient-to-br from-desk-navy via-[#0d2a33] to-[#0a2327] p-6 text-white sm:p-8">
            <div class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full bg-emerald-400/15 blur-3xl"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-6">
                <div class="max-w-xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-3 py-1 text-[11px] font-bold tracking-[0.14em] text-emerald-300 uppercase ring-1 ring-emerald-400/30">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        Emerald Mint Banking Ecosystem
                    </span>
                    <h2 class="mt-3 text-2xl font-black tracking-tight text-white sm:text-3xl">
                        All services
                    </h2>
                    <p class="mt-2 text-xs leading-relaxed text-slate-300 sm:text-sm">
                        Instantly navigate all settlement rails, liquidity buckets, foreign exchange convert modules, corporate virtual debit cards, and auditing registries.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:gap-4">
                    <div class="rounded-2xl bg-white/10 p-3.5 ring-1 ring-white/15 backdrop-blur-sm text-center">
                        <p class="text-[10px] font-bold tracking-wider text-slate-300 uppercase">Total Services</p>
                        <p class="mt-1 font-mono text-xl font-extrabold text-emerald-300">15</p>
                    </div>
                    <div class="rounded-2xl bg-white/10 p-3.5 ring-1 ring-white/15 backdrop-blur-sm text-center">
                        <p class="text-[10px] font-bold tracking-wider text-slate-300 uppercase">Clearing Status</p>
                        <p class="mt-1 text-xs font-bold text-white flex items-center justify-center gap-1">
                            <span class="size-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            Operational
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Categorized Grid Sections --}}
    <div class="space-y-8">
        @foreach ($groups as $label => $items)
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-7 items-center justify-center rounded-lg bg-emerald-50 text-desk-teal">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="m9 12 2 2 4-4" />
                            </svg>
                        </span>
                        <h3 class="text-sm font-extrabold tracking-wide text-slate-900 uppercase">{{ $label }}</h3>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-500">
                        {{ count($items) }} {{ \Illuminate\Support\Str::plural('module', count($items)) }}
                    </span>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        <a
                            href="{{ $item['href'] }}"
                            class="group relative flex items-start gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition-all duration-200 hover:-translate-y-0.5 hover:border-desk-teal/50 hover:bg-white hover:shadow-md"
                        >
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-desk-navy to-[#0f3036] text-white shadow-sm ring-1 ring-slate-900/10 transition-transform duration-200 group-hover:scale-105 group-hover:text-emerald-300">
                                @include('partials.desk.icon', ['name' => $item['icon'], 'class' => 'size-5'])
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-1">
                                    <h4 class="truncate text-sm font-extrabold text-slate-900 transition-colors group-hover:text-desk-teal">
                                        {{ $item['label'] }}
                                    </h4>
                                    <span class="text-slate-400 opacity-0 transition-opacity duration-200 group-hover:opacity-100">
                                        →
                                    </span>
                                </div>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500 line-clamp-2">
                                    {{ $item['desc'] ?? 'Institutional desk feature' }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-desk-page>
@endsection
