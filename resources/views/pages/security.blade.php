@extends('layouts.app')

@section('title', 'Security Center — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Safety and resources"
    title="Security Center"
    lede="How the preview protects a session, and what it deliberately does not store."
    wide
>
    <div class="grid items-center gap-8 lg:grid-cols-[16rem_minmax(0,1fr)]">
        <div class="relative mx-auto size-56" aria-hidden="true">
            <span class="desk-orbit absolute inset-2 rounded-full border border-mint/30">
                <span class="absolute top-0 left-1/2 size-2.5 -translate-x-1/2 rounded-full bg-mint shadow-[0_0_12px_#00ffab]"></span>
            </span>
            <span class="desk-orbit absolute inset-8 rounded-full border border-dashed border-mint/25" style="animation-duration: 28s; animation-direction: reverse">
                <span class="absolute right-0 bottom-1 size-2 rounded-full bg-neon"></span>
            </span>
            <div class="absolute inset-12 flex items-center justify-center rounded-full border border-mint/40 bg-[#041910] shadow-[0_0_40px_rgba(0,255,171,0.25)]">
                <svg class="size-12 text-mint" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v6c0 4.2 2.8 7.4 7 9 4.2-1.6 7-4.8 7-9V6l-7-3Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4" />
                </svg>
            </div>
        </div>

        <div class="grid gap-4">
            <article class="desk-rise flex gap-4 rounded-3xl border border-white/10 bg-white/5 p-5">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" d="M8 11V8a4 4 0 1 1 8 0v3M6.5 11h11a1.5 1.5 0 0 1 1.5 1.5v6A1.5 1.5 0 0 1 17.5 20h-11A1.5 1.5 0 0 1 5 18.5v-6A1.5 1.5 0 0 1 6.5 11Z" /></svg>
                </span>
                <div>
                    <h2 class="text-lg font-semibold text-white">Bank-Grade Encryption</h2>
                    <p class="mt-2 text-sm leading-relaxed text-silver/70">Passwords are stored as a hash. Full account numbers and full card numbers are not stored. Audit lines are encrypted with the application key. This preview is not a bank certification.</p>
                </div>
            </article>
            <article class="desk-rise desk-rise-late flex gap-4 rounded-3xl border border-white/10 bg-white/5 p-5">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="12" r="2.2" /><circle cx="17" cy="7" r="2.2" /><circle cx="17" cy="17" r="2.2" /><path stroke-linecap="round" d="M9 11.2 15 8.2M9 12.8l6 3" /></svg>
                </span>
                <div>
                    <h2 class="text-lg font-semibold text-white">Regulated Liquidity Pools</h2>
                    <p class="mt-2 text-sm leading-relaxed text-silver/70">The conversion desk reads a public Coinbase book and simulates routing. It does not submit an order and it does not move funds.</p>
                </div>
            </article>
            <article class="desk-rise flex gap-4 rounded-3xl border border-white/10 bg-white/5 p-5" style="animation-delay: 200ms">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="8" cy="12" r="3" /><path stroke-linecap="round" d="M11 12h9l-2-2M20 12l-2 2" /></svg>
                </span>
                <div>
                    <h2 class="text-lg font-semibold text-white">Access</h2>
                    <p class="mt-2 text-sm leading-relaxed text-silver/70">Form posts are throttled. Cookie choices live in the preview session only. The newsletter address is checked, then dropped.</p>
                </div>
            </article>
        </div>
    </div>

    <p class="mt-8 text-sm leading-relaxed text-silver/70">{{ \App\PreviewSanctions::notice() }}</p>

    <div class="mt-8 flex flex-col gap-3 text-sm font-semibold sm:flex-row sm:gap-6">
        <a href="{{ route('whitepaper') }}" class="text-mint hover:text-neon">Whitepaper</a>
        <a href="{{ route('developers') }}" class="text-mint hover:text-neon">API Docs</a>
        <a href="{{ route('status') }}" class="text-mint hover:text-neon">Live Status</a>
    </div>
</x-site-page>
@endsection
