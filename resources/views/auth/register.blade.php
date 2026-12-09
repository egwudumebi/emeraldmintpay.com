@extends('layouts.app')

@section('title', 'Open an Account — Emerald Mint')

@section('content')
    <x-auth-card
        title="Open an account"
        subtitle="Tell us how the entity banks. This desk is a preview and does not create a live profile."
    >
        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5" novalidate>
            @csrf

            <div>
                <label for="email" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                    @if ($errors->has('email')) aria-invalid="true" @endif
                    class="mt-2 h-12 w-full rounded-2xl border bg-white/5 px-4 text-sm text-white outline-none placeholder:text-white/35 focus:border-mint focus:ring-4 focus:ring-mint/15 {{ $errors->has('email') ? 'border-red-400' : 'border-white/15' }}"
                    placeholder="treasury@firm.com"
                >
            </div>

            <x-password-field
                name="password"
                id="password"
                label="Password"
                autocomplete="new-password"
            />

            <x-password-field
                name="password_confirmation"
                id="password_confirmation"
                label="Confirm password"
                autocomplete="new-password"
                placeholder="Repeat the password"
            />

            <div>
                <label for="entity" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">Corporate entity</label>
                <x-entity-picker :entities="$entities" :selected="old('entity')" :invalid="$errors->has('entity')" />
            </div>

            <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                <x-pin-boxes
                    name="transaction_pin"
                    label="Transaction PIN (4 digits)"
                    theme="dark"
                    hint="Set a 4-digit PIN to authorize transfers and payment instructions."
                />
            </div>

            <button type="submit" class="mt-1 h-12 rounded-full bg-mint text-sm font-semibold text-obsidian shadow-[0_10px_30px_rgba(0,255,171,0.22)] transition hover:bg-neon">
                Open an account
            </button>
        </form>

        <p class="mt-6 text-sm text-silver/60">
            Already onboarded?
            <a href="{{ route('login') }}" class="font-semibold text-mint hover:text-neon">Sign in</a>
        </p>
    </x-auth-card>
@endsection
