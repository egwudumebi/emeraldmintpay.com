@extends('layouts.app')

@section('title', 'Profile & Settings — Emerald Mint')

@section('content')
<x-desk-page title="Profile" lede="Manage your personal authentication credentials, contact details, and institutional account preferences.">
    @include('partials.desk.flash')

    {{-- Header Banner Card --}}
    <div class="mb-8 overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-sm">
        <div class="relative overflow-hidden bg-gradient-to-br from-desk-navy via-[#0d2830] to-[#071f22] p-6 text-white sm:p-8">
            <div class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full bg-emerald-400/15 blur-3xl"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-6">
                @php
                    $initials = \Illuminate\Support\Str::of($account->name)->explode(' ')->filter()->take(2)->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))->implode('');
                @endphp
                <div class="flex items-center gap-4 sm:gap-5">
                    <span class="relative flex size-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-desk-teal to-emerald-400 font-mono text-2xl font-black text-white shadow-lg ring-4 ring-white/10 sm:size-20 sm:text-3xl">
                        {{ $initials ?: 'CL' }}
                        <span class="absolute -bottom-1 -right-1 size-4 rounded-full border-2 border-desk-navy bg-emerald-400" title="Active"></span>
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-3 py-0.5 text-[11px] font-bold tracking-wider text-emerald-300 uppercase ring-1 ring-emerald-400/30">
                                {{ $account->entity->label() }}
                            </span>
                            <span class="rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-white/80 ring-1 ring-white/15">
                                UID-{{ str_pad((string) $account->id, 5, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>
                        <h2 class="mt-2 text-xl font-extrabold tracking-tight text-white sm:text-2xl">
                            {{ $account->name }}
                        </h2>
                        <p class="text-xs text-slate-300 sm:text-sm">
                            {{ $account->email }} · Member since {{ $account->created_at?->format('F Y') }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('desk.security') }}"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 text-xs font-bold text-white backdrop-blur-xs transition hover:bg-white/20"
                    >
                        @include('partials.desk.icon', ['name' => 'shield', 'class' => 'size-4 text-emerald-300'])
                        <span>Security &amp; PINs</span>
                    </a>
                    <a
                        href="{{ route('desk.identity') }}"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-600"
                    >
                        @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-4'])
                        <span>Verification Status</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Grid --}}
    <div class="grid gap-6 lg:grid-cols-[19rem_minmax(0,1fr)]">
        {{-- Left Column: Identity Snapshot & Session Info --}}
        <div class="space-y-6">
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
                <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">Account Details</h3>

                <dl class="mt-4 space-y-3.5 divide-y divide-slate-100 text-xs">
                    <div class="flex items-center justify-between pt-1">
                        <dt class="font-medium text-slate-500">Legal Name</dt>
                        <dd class="font-bold text-slate-900">{{ $account->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between pt-3.5">
                        <dt class="font-medium text-slate-500">Primary Email</dt>
                        <dd class="truncate font-semibold text-slate-900 max-w-[10rem]">{{ $account->email }}</dd>
                    </div>
                    <div class="flex items-center justify-between pt-3.5">
                        <dt class="font-medium text-slate-500">Account Classification</dt>
                        <dd class="font-bold text-emerald-700">{{ $account->entity->label() }}</dd>
                    </div>
                    <div class="flex items-center justify-between pt-3.5">
                        <dt class="font-medium text-slate-500">Onboarding Date</dt>
                        <dd class="font-semibold text-slate-900">{{ $account->created_at?->format('M j, Y') }}</dd>
                    </div>
                    <div class="flex items-center justify-between pt-3.5">
                        <dt class="font-medium text-slate-500">Account Status</dt>
                        <dd class="inline-flex items-center gap-1 font-bold text-emerald-600">
                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                            Active / Standard
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs">
                <h3 class="text-xs font-extrabold tracking-wider text-slate-400 uppercase">Compliance Quick Links</h3>
                <div class="mt-3.5 space-y-2 text-xs">
                    <a href="{{ route('desk.statements') }}" class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 font-semibold text-slate-700 transition hover:border-desk-teal hover:bg-white hover:text-desk-teal">
                        <span>Account Statements</span>
                        <span>→</span>
                    </a>
                    <a href="{{ route('desk.agreements') }}" class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 font-semibold text-slate-700 transition hover:border-desk-teal hover:bg-white hover:text-desk-teal">
                        <span>Master Agreements</span>
                        <span>→</span>
                    </a>
                    <a href="{{ route('desk.audit') }}" class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 font-semibold text-slate-700 transition hover:border-desk-teal hover:bg-white hover:text-desk-teal">
                        <span>Cryptographic Audit Log</span>
                        <span>→</span>
                    </a>
                </div>
            </section>
        </div>

        {{-- Right Column: Editable Forms --}}
        <div class="space-y-6">
            {{-- Personal Information Form --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Personal information</h2>
                        <p class="text-xs text-slate-500">Update your primary identity contact details</p>
                    </div>
                    <span class="inline-flex size-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                        @include('partials.desk.icon', ['name' => 'people', 'class' => 'size-4'])
                    </span>
                </div>

                <form method="POST" action="{{ route('desk.profile.update') }}" class="mt-6 space-y-5">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-xs font-semibold text-slate-600">
                            Full name
                            <input
                                name="name"
                                value="{{ old('name', $account->name) }}"
                                placeholder="Your full legal name"
                                class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('name') ? 'border-red-400' : '' }}"
                            >
                            @error('name')
                                <span class="mt-1 block text-xs font-semibold text-red-600">{{ $message }}</span>
                            @enderror
                        </label>

                        <label class="block text-xs font-semibold text-slate-600">
                            Email address
                            <input
                                type="email"
                                name="email"
                                value="{{ old('email', $account->email) }}"
                                placeholder="name@domain.com"
                                class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('email') ? 'border-red-400' : '' }}"
                            >
                            @error('email')
                                <span class="mt-1 block text-xs font-semibold text-red-600">{{ $message }}</span>
                            @enderror
                        </label>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            class="inline-flex h-11 items-center justify-center rounded-full bg-desk-navy px-6 text-xs font-bold text-white shadow-xs transition hover:bg-desk-teal sm:text-sm"
                        >
                            Save changes
                        </button>
                    </div>
                </form>
            </section>

            {{-- Change Password Form --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Change password</h2>
                        <p class="text-xs text-slate-500">Ensure your account uses a strong, unique password</p>
                    </div>
                    <span class="inline-flex size-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                        @include('partials.desk.icon', ['name' => 'lock', 'class' => 'size-4'])
                    </span>
                </div>

                <form method="POST" action="{{ route('desk.profile.password') }}" class="mt-6 space-y-4">
                    @csrf
                    <label class="block text-xs font-semibold text-slate-600">
                        Current password
                        <input
                            type="password"
                            name="current_password"
                            autocomplete="current-password"
                            placeholder="••••••••••••"
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('current_password') ? 'border-red-400' : '' }}"
                        >
                        @error('current_password')
                            <span class="mt-1 block text-xs font-semibold text-red-600">{{ $message }}</span>
                        @enderror
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-xs font-semibold text-slate-600">
                            New password
                            <input
                                type="password"
                                name="password"
                                autocomplete="new-password"
                                placeholder="At least 8 characters"
                                class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('password') ? 'border-red-400' : '' }}"
                            >
                            @error('password')
                                <span class="mt-1 block text-xs font-semibold text-red-600">{{ $message }}</span>
                            @enderror
                        </label>

                        <label class="block text-xs font-semibold text-slate-600">
                            Confirm password
                            <input
                                type="password"
                                name="password_confirmation"
                                autocomplete="new-password"
                                placeholder="Re-enter new password"
                                class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                            >
                        </label>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            class="inline-flex h-11 items-center justify-center rounded-full border border-slate-300 bg-white px-6 text-xs font-bold text-slate-800 shadow-2xs transition hover:border-desk-teal hover:text-desk-teal sm:text-sm"
                        >
                            Update password
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-desk-page>
@endsection
