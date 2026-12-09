@extends('layouts.app')

@section('title', 'Sign In — Emerald Mint')

@section('content')
    <x-auth-card
        title="Sign in"
        subtitle="Private client access for dollar accounts, yield, and the conversion desk."
    >
        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5" novalidate>
            @csrf

            <div>
                <label for="email" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    required
                    @if ($errors->has('email')) aria-invalid="true" @endif
                    class="mt-2 h-12 w-full rounded-2xl border bg-white/5 px-4 text-sm text-white outline-none placeholder:text-white/35 focus:border-mint focus:ring-4 focus:ring-mint/15 {{ $errors->has('email') ? 'border-red-400' : 'border-white/15' }}"
                    placeholder="you@firm.com"
                >
            </div>

            <x-password-field
                name="password"
                id="password"
                label="Password"
                autocomplete="current-password"
            />

            <div>
                <label for="entity" class="text-xs font-semibold tracking-[0.14em] text-silver/60 uppercase">Corporate entity</label>
                <x-entity-picker :entities="$entities" :selected="old('entity')" :invalid="$errors->has('entity')" />
            </div>

            <button type="submit" class="mt-1 h-12 rounded-full bg-mint text-sm font-semibold text-obsidian shadow-[0_10px_30px_rgba(0,255,171,0.22)] transition hover:bg-neon">
                Sign in
            </button>
        </form>

        <p class="mt-6 text-sm text-silver/60">
            New to the desk?
            <a href="{{ route('register') }}" class="font-semibold text-mint hover:text-neon">Open an account</a>
        </p>
    </x-auth-card>
@endsection
