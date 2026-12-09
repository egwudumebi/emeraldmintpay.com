@extends('layouts.app')

@section('title', 'Security Center — Emerald Mint')

@php
    $primary = 'inline-flex h-12 items-center justify-center rounded-xl bg-[#00E599] px-7 text-sm font-bold text-[#050B09] transition hover:bg-[#10B981]';
    $secondary = 'inline-flex h-12 items-center justify-center rounded-xl border border-white/80 px-7 text-sm font-bold text-white transition hover:bg-white hover:text-[#050B09]';

    $layers = [
        ['Encryption at rest', 'M8 11V8a4 4 0 1 1 8 0v3M6.5 11h11a1.5 1.5 0 0 1 1.5 1.5v6A1.5 1.5 0 0 1 17.5 20h-11A1.5 1.5 0 0 1 5 18.5v-6A1.5 1.5 0 0 1 6.5 11Z', 'Passwords and PINs are stored as one-way hashes. Account numbers and uploaded ID documents are encrypted with the application key. Only the last four digits of a card number are kept.'],
        ['Identity verification', 'M12 3 5 6v6c0 4.2 2.8 7.2 7 9 4.2-1.8 7-4.8 7-9V6l-7-3Zm-3 9 2 2 4-4', 'Every customer submits a government ID and personal details, which our team reviews before an account is opened. Only reviewing staff can open an ID document, and every view is logged.'],
        ['PIN-approved transfers', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'Transfers and card purchases need your 4-digit transaction PIN. Large amounts are held for a second approval before money moves.'],
        ['Screening', 'M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z', \App\PreviewSanctions::notice()],
        ['Protected sign-in', 'M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.03 5.91c-.47-.08-.97.02-1.31.36L11.25 17.25H9v2.25H6.75v2.25H2.25v-2.82c0-.6.24-1.17.66-1.59l6.44-6.44c.34-.34.44-.84.36-1.31A6 6 0 1 1 21.75 8.25Z', 'Email verification on sign-up, throttled sign-in and form posts, and an alert in your account each time you sign in.'],
        ['Full audit trail', 'M9 12h6m-6 4h6M7 3.75h7.5L19 8.25V20.25H7a1.5 1.5 0 0 1-1.5-1.5V5.25A1.5 1.5 0 0 1 7 3.75Z', 'Staff actions such as approvals, freezes, credits and document views are recorded with who did what and when. Audit lines are encrypted with the application key.'],
    ];

    $tips = [
        'We will never ask for your password or transaction PIN, by phone, email or chat.',
        'Check the address bar before you sign in, and never sign in from a link in an unexpected message.',
        'Use a password you don\'t use anywhere else, and choose a PIN that isn\'t your birthday.',
        'Freeze your card straight away from your dashboard if it\'s lost or you spot a purchase you don\'t recognise.',
    ];
@endphp

@section('content')
<x-site-page
    eyebrow="Safety and resources"
    title="Security Center"
    lede="How we protect your account, your documents and your money, and what you can do to stay safe."
    :crypto-risk="false"
>
    <x-slot:actions>
        <a href="{{ route('register') }}" class="{{ $primary }}">Open an account</a>
        <a href="#stay-safe" class="{{ $secondary }}">Stay-safe tips</a>
    </x-slot:actions>

    <x-slot:visual>
        <div class="relative mx-auto size-80">
            <span class="desk-orbit absolute inset-0 rounded-full border border-[#10B981]/20">
                <span class="absolute top-0 left-1/2 size-3 -translate-x-1/2 rounded-full bg-[#00E599] shadow-[0_0_16px_#00E599]"></span>
            </span>
            <span class="desk-orbit absolute inset-10 rounded-full border border-dashed border-[#10B981]/25" style="animation-duration: 30s; animation-direction: reverse">
                <span class="absolute right-2 bottom-6 size-2 rounded-full bg-[#34D399]"></span>
            </span>
            @foreach ([['top-6 -left-2', 'M8 11V8a4 4 0 1 1 8 0v3M6.5 11h11a1.5 1.5 0 0 1 1.5 1.5v6A1.5 1.5 0 0 1 17.5 20h-11A1.5 1.5 0 0 1 5 18.5v-6A1.5 1.5 0 0 1 6.5 11Z'], ['top-10 -right-3', 'M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.03 5.91c-.47-.08-.97.02-1.31.36L11.25 17.25H9v2.25H6.75v2.25H2.25v-2.82c0-.6.24-1.17.66-1.59l6.44-6.44c.34-.34.44-.84.36-1.31A6 6 0 1 1 21.75 8.25Z'], ['bottom-4 left-4', 'M9 12h6m-6 4h6M7 3.75h7.5L19 8.25V20.25H7a1.5 1.5 0 0 1-1.5-1.5V5.25A1.5 1.5 0 0 1 7 3.75Z']] as [$position, $icon])
                <span class="feature-float absolute {{ $position }} flex size-12 items-center justify-center rounded-2xl border border-[#10B981]/25 bg-[#0B1512] text-[#34D399] shadow-xl" style="animation-delay: -{{ $loop->index * 2 }}s">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
                </span>
            @endforeach
            <div class="absolute inset-20 flex items-center justify-center rounded-full border border-[#10B981]/40 bg-[#0B1512] shadow-[0_0_60px_rgba(16,185,129,0.25)]">
                <svg class="size-16 text-[#00E599]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v6c0 4.2 2.8 7.4 7 9 4.2-1.6 7-4.8 7-9V6l-7-3Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4" />
                </svg>
            </div>
        </div>
    </x-slot:visual>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($layers as [$title, $icon, $body])
            <x-site-feature :title="$title" :icon="$icon" style="--reveal-delay: {{ ($loop->index % 3) * 80 }}ms">{{ $body }}</x-site-feature>
        @endforeach
    </div>

    <section id="stay-safe" class="mt-20 grid gap-10 scroll-mt-28 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]" data-reveal>
        <div>
            <p class="text-xs font-semibold tracking-[0.22em] text-[#10B981] uppercase">Stay safe</p>
            <h2 class="mt-3 font-display text-5xl tracking-wide text-white uppercase">Four habits that protect you.</h2>
            <p class="mt-4 text-base leading-relaxed text-silver/70">Most fraud starts with someone pretending to be your bank. These habits shut that door.</p>
        </div>
        <ol class="grid gap-3">
            @foreach ($tips as $tip)
                <li class="flex gap-4 rounded-2xl border border-white/[0.07] bg-[#0B1512] p-5">
                    <span class="font-display text-3xl leading-none text-[#00E599]">0{{ $loop->iteration }}</span>
                    <p class="text-sm leading-relaxed text-silver/75">{{ $tip }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <x-site-cta title="Spotted something odd?" body="Freeze your card from the dashboard and contact support straight away. We'll help you secure your account.">
        <a href="{{ auth()->check() ? route('desk.support') : route('login') }}" class="{{ $primary }}">{{ auth()->check() ? 'Contact support' : 'Log in to get help' }}</a>
        <a href="{{ route('status') }}" class="{{ $secondary }}">Live status</a>
    </x-site-cta>
</x-site-page>
@endsection
