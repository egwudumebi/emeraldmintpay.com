@extends('layouts.app')

@section('title', 'Personal Banking — Emerald Mint')

@php
    $primary = 'inline-flex h-12 items-center justify-center rounded-xl bg-[#00E599] px-7 text-sm font-bold text-[#050B09] transition hover:bg-[#10B981]';
    $secondary = 'inline-flex h-12 items-center justify-center rounded-xl border border-white/80 px-7 text-sm font-bold text-white transition hover:bg-white hover:text-[#050B09]';
@endphp

@section('content')
<x-site-page
    eyebrow="Personal banking"
    title="Personal Banking"
    lede="One account to get paid, pay people and keep your money organised, with personal account details, ACH and wire transfers, and live exchange rates."
    :crypto-risk="false"
>
    <x-slot:actions>
        <a href="{{ route('register') }}" class="{{ $primary }}">Open an account</a>
        <a href="{{ route('home') }}#rates" class="{{ $secondary }}">See live rates</a>
    </x-slot:actions>

    <x-slot:visual>
        <div class="relative mx-auto max-w-md">
            <div class="feature-float rounded-3xl border border-[#10B981]/20 bg-[#0B1512] p-6 shadow-[0_40px_80px_-30px_rgba(0,0,0,0.9)]">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <x-currency-flag code="USD" size="size-9" />
                        <div>
                            <p class="text-sm font-bold text-white">Main account</p>
                            <p class="text-xs text-[#64748B]">Checking · USD</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-[#10B981]/15 px-2.5 py-1 text-[11px] font-bold text-[#34D399]">Active</span>
                </div>
                <p class="mt-6 text-xs text-[#64748B]">Available balance</p>
                <p class="mt-1 text-4xl font-extrabold tracking-tight text-white">$12,480.20</p>
                <div class="mt-6 grid grid-cols-3 gap-2 text-center text-xs font-bold">
                    @foreach (['Operating' => '$8,200', 'Reserve' => '$3,000', 'Payroll' => '$1,280'] as $label => $amount)
                        <div class="rounded-2xl bg-white/[0.04] px-2 py-3">
                            <p class="text-[10px] font-semibold text-[#64748B]">{{ $label }}</p>
                            <p class="mt-1 text-white">{{ $amount }}</p>
                        </div>
                    @endforeach
                </div>
                <svg class="mt-6 h-16 w-full" viewBox="0 0 300 60" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="banking-area" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0" stop-color="#10B981" stop-opacity="0.35" />
                            <stop offset="1" stop-color="#10B981" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    <path d="M0 48 C 30 44, 50 30, 80 34 S 130 50, 160 30 220 10, 250 18 290 8, 300 6 V60 H0Z" fill="url(#banking-area)" />
                    <path class="desk-draw" d="M0 48 C 30 44, 50 30, 80 34 S 130 50, 160 30 220 10, 250 18 290 8, 300 6" fill="none" stroke="#34D399" stroke-width="2" />
                </svg>
            </div>
            <div class="feature-ping absolute -right-4 -bottom-5 rounded-2xl border border-[#10B981]/25 bg-[#0B1512] px-4 py-3 shadow-xl">
                <p class="text-[11px] text-[#64748B]">Salary received</p>
                <p class="text-sm font-bold text-[#34D399]">+ $4,200.00</p>
            </div>
        </div>
    </x-slot:visual>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-site-feature title="Your own account details" icon="M3 10.5 12 4l9 6.5M5 10.5V19h14v-8.5M9 19v-5h6v5">
            Once you're approved, get an account number, ACH routing and wire details to share with your employer or clients.
        </x-site-feature>
        <x-site-feature title="ACH & wire transfers" icon="M7 7h11M15 4l3 3-3 3M17 17H6m3 3-3-3 3-3" style="--reveal-delay: 80ms">
            Send to saved beneficiaries by ACH or wire. Every transfer needs your PIN, and large ones get a second review.
        </x-site-feature>
        <x-site-feature title="Separate balances" icon="M5 7h14M5 12h14M5 17h9" style="--reveal-delay: 160ms">
            Keep operating, reserve and payroll money apart, and move between them whenever you like.
        </x-site-feature>
        <x-site-feature title="Live exchange rates" icon="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm-8.5-12h17M3.5 15h17" style="--reveal-delay: 240ms">
            Check mid-market rates for 13 currencies before you send money abroad.
        </x-site-feature>
    </div>

    <section class="mt-20 grid gap-10 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:items-center" data-reveal>
        <div>
            <p class="text-xs font-semibold tracking-[0.22em] text-[#10B981] uppercase">Getting paid</p>
            <h2 class="mt-3 font-display text-5xl tracking-wide text-white uppercase">Details you can share in one tap.</h2>
            <p class="mt-4 text-base leading-relaxed text-silver/70">Your dashboard shows every detail a sender needs, with a copy button beside each one. Domestic senders use your account and routing numbers; international senders add the SWIFT code.</p>
        </div>
        <div class="rounded-3xl border border-white/[0.07] bg-[#0B1512] p-6">
            <dl class="divide-y divide-white/[0.06] text-sm">
                @foreach (['Account holder' => 'Your legal name', 'Account number' => '•••• •••• ••••', 'ACH routing number' => '•••• ••••', 'Wire routing number' => '•••• ••••', 'SWIFT / BIC' => '•••• ••••'] as $label => $value)
                    <div class="flex items-center justify-between py-3">
                        <dt class="text-[#64748B]">{{ $label }}</dt>
                        <dd class="flex items-center gap-3 font-mono text-white/85">
                            {{ $value }}
                            <span class="rounded-lg px-2 py-1 font-sans text-[11px] font-bold text-[#34D399] ring-1 ring-white/10">Copy</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="mt-16 rounded-3xl border border-white/[0.07] bg-white/[0.02] p-6 sm:p-8" data-reveal>
        <h2 class="text-sm font-bold text-white">Where things stand</h2>
        <p class="mt-2 text-sm leading-relaxed text-silver/65">Emerald Mint is in preview. Transfers are prepared and reviewed in the app; this preview does not yet send them to a bank, and an incoming payment does not credit your balance until staff confirm it.</p>
        @include('partials.status-note', ['line' => $accounts])
        @include('partials.status-note', ['line' => $transfers])
    </section>

    <x-site-cta title="Open your account today." body="Have your passport or national ID handy. It only takes a few minutes.">
        <a href="{{ route('register') }}" class="{{ $primary }}">Open an account</a>
        <a href="{{ route('cards') }}" class="{{ $secondary }}">Explore cards</a>
    </x-site-cta>
</x-site-page>
@endsection
