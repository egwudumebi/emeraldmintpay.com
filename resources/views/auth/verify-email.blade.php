@extends('layouts.app')

@section('title', 'Verify Your Email — Emerald Mint')

@section('content')
    <x-auth-card
        title="Verify your email address"
        subtitle="We sent a secure verification link to {{ $email }}. Click the link in your inbox to unlock your account."
    >
        @if (session('status'))
            <div class="mb-5 rounded-2xl border border-mint/40 bg-mint/10 px-4 py-3 text-xs font-semibold text-mint">
                {{ session('status') }}
            </div>
        @endif

        <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
            <div class="flex items-center gap-4">
                <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl bg-mint/15 text-mint ring-1 ring-mint/30">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold tracking-wider text-silver/60 uppercase">Verification Sent To</p>
                    <p class="mt-0.5 truncate font-mono text-sm font-bold text-white">{{ $email }}</p>
                </div>
            </div>

            <div class="mt-5 grid gap-2.5 text-xs text-silver/70 sm:grid-cols-3">
                <div class="rounded-xl border border-white/10 bg-white/[0.02] p-3">
                    <span class="font-bold text-mint">1. Check Inbox</span>
                    <p class="mt-0.5 text-[11px] text-silver/50">Open the email from Emerald Mint</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.02] p-3">
                    <span class="font-bold text-mint">2. Click Verify</span>
                    <p class="mt-0.5 text-[11px] text-silver/50">Confirms ownership in 1 click</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.02] p-3">
                    <span class="font-bold text-mint">3. Access Desk</span>
                    <p class="mt-0.5 text-[11px] text-silver/50">Deposit, cards &amp; transfers unlock</p>
                </div>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('verification.send') }}" class="flex-1">
                @csrf
                <button type="submit" class="h-12 w-full rounded-full bg-mint px-6 text-sm font-semibold text-obsidian shadow-[0_10px_30px_rgba(0,255,171,0.22)] transition hover:bg-neon">
                    Resend Verification Email
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="h-12 rounded-full border border-white/15 bg-white/5 px-5 text-xs font-semibold text-silver/80 transition hover:bg-white/10 hover:text-white">
                    Sign out
                </button>
            </form>
        </div>

        <p class="mt-5 text-xs text-silver/50">
            Didn&rsquo;t see it? Check your spam or junk folder, or click &ldquo;Resend Verification Email&rdquo; above.
        </p>
    </x-auth-card>
@endsection

