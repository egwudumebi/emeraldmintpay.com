@extends('layouts.app')

@section('title', 'Yields — Emerald Mint')

@section('content')
<x-desk-page title="Treasury yield" lede="BTC, ETH, and USDC accrue daily yield directly to your custody balances.">
    @if (session('status'))
        <p class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-desk-teal">{{ session('status') }}</p>
    @endif

    @if ($blocked)
        <p class="mb-6 rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3 text-sm text-slate-600">{{ $blocked }}</p>
    @endif

    @error('yield')
        <p class="mb-6 text-sm text-red-600">{{ $message }}</p>
    @enderror

    <ul class="grid gap-4 lg:grid-cols-3">
        @foreach ($sleeves as $sleeve)
            <li class="rounded-3xl border border-slate-200 bg-white shadow-sm p-5">
                <p class="text-[11px] font-semibold tracking-[0.16em] text-slate-400 uppercase">{{ $sleeve['currency'] }}</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">{{ $sleeve['balance'] }}</p>
                <p class="mt-2 text-sm text-slate-500">{{ $sleeve['rate'] }}</p>
                <p class="mt-1 text-sm text-slate-500">Today {{ $sleeve['today'] }}</p>
                @if ($sleeve['posted'])
                    <p class="mt-3 text-xs font-semibold tracking-[0.14em] text-desk-teal uppercase">Posted today</p>
                @endif
            </li>
        @endforeach
    </ul>

    @unless ($blocked)
        <form method="POST" action="{{ route('desk.yield.store') }}" class="mt-6">
            @csrf
            <button type="submit" class="inline-flex h-12 items-center justify-center rounded-full bg-desk-teal px-6 text-sm font-semibold text-white transition hover:opacity-90">Post today's yield accrual</button>
        </form>
    @endunless

    <section class="mt-10" aria-labelledby="yield-history-heading">
        <h2 id="yield-history-heading" class="text-lg font-semibold text-slate-900">Posted accruals</h2>
        @if ($accruals->isEmpty())
            <p class="mt-3 text-sm text-slate-500">No yield has been posted yet.</p>
        @else
            <ul class="mt-4 grid gap-3">
                @foreach ($accruals as $accrual)
                    <li class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3 text-sm text-slate-600">
                        <span class="font-semibold text-slate-900">{{ $accrual->accrued_on?->toFormattedDateString() }}</span>
                        <span class="mt-1 block">{{ $accrual->formattedAmount() }} {{ $accrual->currency }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-desk-page>
@endsection
