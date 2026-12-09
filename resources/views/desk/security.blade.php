@extends('layouts.app')

@section('title', 'Security — Emerald Mint')

@section('content')
<x-desk-page title="Security" lede="Manage your 4-digit authentication and transaction PINs, review security posture, and monitor recent book alerts.">
    @include('partials.desk.flash')

    {{-- Top Security Posture KPI Strip --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Transfer PIN</p>
                <span @class([
                    'inline-flex size-8 items-center justify-center rounded-xl',
                    'bg-emerald-50 text-desk-teal' => $hasTransferPin,
                    'bg-amber-50 text-amber-600' => ! $hasTransferPin,
                ])>
                    @include('partials.desk.icon', ['name' => 'shield'])
                </span>
            </div>
            <div class="mt-3 flex items-center gap-2">
                <p class="text-lg font-extrabold text-slate-900">{{ $hasTransferPin ? 'Configured' : 'Action required' }}</p>
                <span @class([
                    'rounded-full px-2 py-0.5 text-[10px] font-bold uppercase',
                    'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $hasTransferPin,
                    'bg-amber-50 text-amber-800 ring-1 ring-amber-200' => ! $hasTransferPin,
                ])>{{ $hasTransferPin ? 'Active' : 'Unset' }}</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">4-digit payment &amp; wire authorization</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Login PIN</p>
                <span @class([
                    'inline-flex size-8 items-center justify-center rounded-xl',
                    'bg-emerald-50 text-desk-teal' => $hasLoginPin,
                    'bg-slate-100 text-slate-600' => ! $hasLoginPin,
                ])>
                    @include('partials.desk.icon', ['name' => 'lock'])
                </span>
            </div>
            <div class="mt-3 flex items-center gap-2">
                <p class="text-lg font-extrabold text-slate-900">{{ $hasLoginPin ? 'Configured' : 'Not set' }}</p>
                <span @class([
                    'rounded-full px-2 py-0.5 text-[10px] font-bold uppercase',
                    'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $hasLoginPin,
                    'bg-slate-100 text-slate-600' => ! $hasLoginPin,
                ])>{{ $hasLoginPin ? 'Active' : 'Optional' }}</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Secondary sign-in passcode</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-400 uppercase">Audit encryption</p>
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                    @include('partials.desk.icon', ['name' => 'verify'])
                </span>
            </div>
            <p class="mt-3 text-lg font-extrabold text-slate-900">Bcrypt + AES-256</p>
            <p class="mt-1 text-xs text-slate-500">PINs are hashed; full PANs are never stored</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Transfer PIN Card --}}
        <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300">
                        @include('partials.desk.icon', ['name' => 'shield'])
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Transfer PIN</h2>
                        <p class="text-xs text-slate-500">Transaction &amp; wire authorization</p>
                    </div>
                </div>
                <span @class([
                    'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                    'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $hasTransferPin,
                    'bg-amber-50 text-amber-800 ring-1 ring-amber-200' => ! $hasTransferPin,
                ])>{{ $hasTransferPin ? 'Set' : 'Not set' }}</span>
            </div>

            <p class="mt-3 text-xs leading-relaxed text-slate-500">
                Used only when sending money. Must be different from your login PIN. {{ $hasTransferPin ? 'A transfer PIN is already set.' : 'No transfer PIN is set yet.' }}
            </p>

            <form method="POST" action="{{ route('desk.security.update') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="kind" value="transfer">

                @if ($hasTransferPin)
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4">
                        <x-pin-boxes name="current_pin" label="Current transfer PIN" />
                    </div>
                @endif

                <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4">
                    <x-pin-boxes name="pin" label="New transfer PIN (4 digits)" />
                </div>

                <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4">
                    <x-pin-boxes name="pin_confirmation" label="Confirm transfer PIN" />
                </div>

                <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-full bg-desk-teal px-6 text-sm font-bold text-white shadow-xs transition hover:bg-[#17b889]">
                    Update transfer PIN
                </button>
            </form>
        </section>

        {{-- Login PIN Card --}}
        <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-700">
                        @include('partials.desk.icon', ['name' => 'lock'])
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Login PIN</h2>
                        <p class="text-xs text-slate-500">Secondary sign-in verification</p>
                    </div>
                </div>
                <span @class([
                    'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                    'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $hasLoginPin,
                    'bg-slate-100 text-slate-600' => ! $hasLoginPin,
                ])>{{ $hasLoginPin ? 'Set' : 'Not set' }}</span>
            </div>

            <p class="mt-3 text-xs leading-relaxed text-slate-500">
                Used after password when you sign in. This is not your transfer PIN. {{ $hasLoginPin ? 'A login PIN is already set.' : 'No login PIN is set yet.' }}
            </p>

            <form method="POST" action="{{ route('desk.security.update') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="kind" value="login">

                @if ($hasLoginPin)
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4">
                        <x-pin-boxes name="current_pin" label="Current login PIN" />
                    </div>
                @endif

                <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4">
                    <x-pin-boxes name="pin" label="New login PIN (4 digits)" />
                </div>

                <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4">
                    <x-pin-boxes name="pin_confirmation" label="Confirm login PIN" />
                </div>

                <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-full bg-desk-navy px-6 text-sm font-bold text-white shadow-xs transition hover:bg-slate-800">
                    Update login PIN
                </button>
            </form>
        </section>
    </div>

    <section class="mt-6 rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Recent alerts</h2>
                <p class="text-xs text-slate-500">Latest security and operational notifications on your book</p>
            </div>
            <a href="{{ route('desk.alerts') }}" class="text-xs font-semibold text-desk-teal hover:underline">View all alerts →</a>
        </div>

        @if ($events->isEmpty())
            <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center">
                <p class="text-sm text-slate-500">No recent alerts on this book.</p>
            </div>
        @else
            <ul class="mt-4 grid gap-2.5">
                @foreach ($events as $event)
                    <li class="flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 px-4 py-3 text-sm">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-desk-navy text-emerald-300">
                                @include('partials.desk.icon', ['name' => 'bell'])
                            </span>
                            <div>
                                <p class="font-semibold text-slate-900">{{ $event->data['title'] ?? 'Alert' }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $event->data['body'] ?? '' }}</p>
                            </div>
                        </div>
                        <time class="shrink-0 text-xs font-medium text-slate-400">{{ $event->created_at?->format('M j, Y g:i A') }}</time>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-desk-page>
@endsection
