@extends('layouts.app')

@section('title', 'Sanctions — Emerald Mint')

@section('content')
<x-desk-page title="Sanctions" :lede="$notice">
    @if (session('status'))
        <p class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-desk-teal">{{ session('status') }}</p>
    @endif

    @if ($blocked)
        <p class="mb-6 rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3 text-sm text-slate-600">{{ $blocked }}</p>
    @endif

    <form method="POST" action="{{ route('desk.screening.store') }}" class="rounded-3xl border border-slate-200 bg-white shadow-sm p-5">
        @csrf
        <h2 class="text-sm font-semibold text-slate-900">Screen a name</h2>
        <label class="mt-4 block text-xs font-medium text-slate-500">
            Name
            <input name="name" value="{{ old('name') }}" class="mt-2 h-12 w-full rounded-2xl border bg-white px-4 text-sm text-slate-900 outline-none focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('name') ? 'border-red-400' : 'border-slate-200' }}">
        </label>
        <p class="mt-3 text-xs text-slate-500">A held name cannot be used on a wire, an ACH, or a card purchase until staff clear it.</p>
        @if ($errors->any())
            <p class="mt-3 text-sm text-red-600">{{ $errors->first() }}</p>
        @endif
        <button type="submit" class="mt-4 inline-flex h-12 items-center justify-center rounded-full bg-desk-teal px-6 text-sm font-semibold text-white transition hover:opacity-90">Screen name</button>
    </form>

    <section class="mt-10" aria-labelledby="screenings-heading">
        <h2 id="screenings-heading" class="text-lg font-semibold text-slate-900">Your screenings</h2>
        @if ($screenings->isEmpty())
            <p class="mt-3 text-sm text-slate-500">No names have been screened.</p>
        @else
            <ul class="mt-4 grid gap-3">
                @foreach ($screenings as $screening)
                    <li class="rounded-3xl border border-slate-200 bg-white shadow-sm p-5">
                        <p class="text-[11px] font-semibold tracking-[0.16em] text-slate-400 uppercase">{{ $screening->status->label() }} · {{ $screening->source->label() }}</p>
                        <p class="mt-2 text-sm text-slate-900">{{ $screening->name }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $screening->matched ? 'Flagged on sanctions list' : 'Clear on sanctions list' }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-desk-page>
@endsection
