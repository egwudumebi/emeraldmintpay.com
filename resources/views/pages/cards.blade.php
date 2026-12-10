@extends('layouts.app')

@section('title', 'Cards — Emerald Mint')

@php
    $primary = 'inline-flex h-12 items-center justify-center rounded-xl bg-[#00E599] px-7 text-sm font-bold text-[#050B09] transition hover:bg-[#10B981]';
    $secondary = 'inline-flex h-12 items-center justify-center rounded-xl border border-white/80 px-7 text-sm font-bold text-white transition hover:bg-white hover:text-[#050B09]';
@endphp

@section('content')
<x-site-page
    eyebrow="Cards"
    title="Debit Cards"
    lede="A card linked to your account, with spending limits, instant freeze and every purchase in your activity the moment it happens."
    :crypto-risk="false"
>
    <x-slot:actions>
        <a href="{{ auth()->check() ? route('desk.cards') : route('register') }}" class="{{ $primary }}">{{ auth()->check() ? 'Open preview cards' : 'Open an account' }}</a>
        <a href="{{ route('banking') }}" class="{{ $secondary }}">Personal banking</a>
    </x-slot:actions>

    <x-slot:visual>
        <div class="relative mx-auto flex h-80 max-w-md items-center justify-center">
            <div class="absolute h-48 w-72 translate-x-8 -translate-y-6 rotate-[8deg] rounded-2xl border border-white/10 bg-gradient-to-br from-[#1E293B] to-[#0B1512] opacity-70"></div>
            <div class="feature-card-tilt relative aspect-[1.586] w-80 overflow-hidden rounded-2xl border border-[#10B981]/30 bg-gradient-to-br from-[#065F46] via-[#0B1512] to-[#050B09] p-6 shadow-[0_40px_70px_-20px_rgba(0,0,0,0.9)]">
                <div class="feature-shine pointer-events-none absolute inset-0"></div>
                <div class="relative flex h-full flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-extrabold text-white">Emerald Mint</span>
                        <svg class="size-6 text-white/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" d="M8.5 7.5a6 6 0 0 1 0 9M12 5a9.5 9.5 0 0 1 0 14M15.5 3a13 13 0 0 1 0 18" /></svg>
                    </div>
                    <div class="h-8 w-11 rounded-md bg-gradient-to-br from-slate-300/70 to-slate-500/70"></div>
                    <div>
                        <p class="font-mono text-base tracking-[0.2em] text-white/90">•••• •••• •••• 4821</p>
                        <div class="mt-2 flex items-end justify-between text-[10px] font-bold tracking-wider text-white/60">
                            <span>YOUR NAME</span><span>DEBIT</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="feature-ping absolute -bottom-2 left-0 rounded-2xl border border-[#10B981]/25 bg-[#0B1512] px-4 py-3 shadow-xl">
                <p class="text-[11px] text-[#64748B]">Coffee — Lisbon</p>
                <p class="text-sm font-bold text-white">−€4.20 <span class="ml-1 text-[11px] font-semibold text-[#34D399]">Approved</span></p>
            </div>
        </div>
    </x-slot:visual>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-site-feature title="Spending limits" icon="M4 16V8M8 16V5M12 16v-4M16 16V9M20 16v-2">
            Set a spending limit on each card so it never runs past what you planned.
        </x-site-feature>
        <x-site-feature title="Freeze in a tap" icon="M12 3v18M4.2 7.5l15.6 9M4.2 16.5l15.6-9" style="--reveal-delay: 80ms">
            Misplaced your card? Freeze it instantly from your dashboard and unfreeze it just as fast.
        </x-site-feature>
        <x-site-feature title="Live purchase feed" icon="M7 4h10v16H7zM9 8h6M9 12h6M9 16h3" style="--reveal-delay: 160ms">
            Every purchase lands in your activity alongside transfers, so you see one picture of your money.
        </x-site-feature>
        <x-site-feature title="Linked to your balances" icon="M5 7h14M5 12h14M5 17h9" style="--reveal-delay: 240ms">
            Choose whether a card spends from your operating, reserve or payroll balance.
        </x-site-feature>
    </div>

    <section class="mt-20 grid gap-10 lg:grid-cols-2 lg:items-center" data-reveal>
        <div class="order-2 lg:order-1">
            <div class="rounded-3xl border border-white/[0.07] bg-[#0B1512] p-6">
                <div class="flex items-center justify-between rounded-2xl bg-white/[0.04] px-4 py-3">
                    <span class="text-sm font-semibold text-white">Freeze card</span>
                    <span class="feature-toggle relative h-6 w-11 rounded-full bg-[#1E293B]"><span class="absolute top-1 left-1 size-4 rounded-full bg-white"></span></span>
                </div>
                <div class="mt-3 rounded-2xl bg-white/[0.04] px-4 py-3">
                    <div class="flex justify-between text-sm">
                        <span class="font-semibold text-white">Spending limit</span>
                        <span class="text-[#64748B]">$640 of $1,000</span>
                    </div>
                    <div class="mt-3 h-2 rounded-full bg-white/[0.06]"><div class="h-2 w-[64%] rounded-full bg-gradient-to-r from-[#059669] to-[#00E599]"></div></div>
                </div>
                <ul class="mt-3 space-y-2">
                    @foreach ([['Coffee — Lisbon', '−€4.20'], ['Online — Books', '−$18.99'], ['Groceries', '−£32.10'], ['Transport', '−$2.75']] as [$merchant, $amount])
                        <li class="feature-chip flex items-center justify-between rounded-2xl bg-white/[0.03] px-4 py-2.5 text-sm" style="animation-delay: {{ $loop->index * 0.12 }}s">
                            <span class="flex items-center gap-2.5 text-white/80"><span class="size-1.5 rounded-full bg-[#34D399]"></span>{{ $merchant }}</span>
                            <span class="font-bold text-white">{{ $amount }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="order-1 lg:order-2">
            <p class="text-xs font-semibold tracking-[0.22em] text-[#10B981] uppercase">In control</p>
            <h2 class="mt-3 font-display text-5xl tracking-wide text-white uppercase">Your card, your rules.</h2>
            <p class="mt-4 text-base leading-relaxed text-silver/70">Limits, freezes and purchases all live on one screen. Card purchases need your transaction PIN, and large ones are held for a second approval before they post.</p>
        </div>
    </section>

    <section class="mt-16 rounded-3xl border border-white/[0.07] bg-white/[0.02] p-6 sm:p-8" data-reveal>
        <h2 class="text-sm font-bold text-white">Where things stand</h2>
        <p class="mt-2 text-sm leading-relaxed text-silver/65">Cards in this preview are issued on an approved account and spend from the balance you choose. They are not yet connected to a card network, so they can't be used with merchants outside the app. It is not a live card, and no card network is contacted.</p>
        @include('partials.status-note', ['line' => $cards])
    </section>

    <x-site-cta title="Get your card." body="Open an account, get verified, and request a card from your dashboard.">
        <a href="{{ route('register') }}" class="{{ $primary }}">Open an account</a>
        <a href="{{ route('security') }}" class="{{ $secondary }}">How we keep it safe</a>
    </x-site-cta>
</x-site-page>
@endsection
