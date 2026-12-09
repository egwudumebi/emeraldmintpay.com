@extends('layouts.app')

@section('title', 'Alerts — Emerald Mint')

@section('content')
<x-desk-page title="Alerts" lede="Sign-ins, conversions, and dollar moves on this book. These notices stay here. Nothing is emailed.">
    @if ($unreadAlerts > 0)
        <form method="POST" action="{{ route('desk.alerts.read') }}" class="mb-6">
            @csrf
            <button type="submit" class="inline-flex h-10 items-center justify-center rounded-full border border-slate-200 px-4 text-sm font-semibold text-slate-900 transition hover:border-desk-teal hover:text-desk-teal">Mark all read</button>
        </form>
    @endif

    <section aria-labelledby="alerts-heading">
        <h2 id="alerts-heading" class="sr-only">Alert list</h2>
        @if ($alerts->isEmpty())
            <p class="text-sm text-slate-500">No alerts yet.</p>
        @else
            <ul class="grid gap-3">
                @foreach ($alerts as $alert)
                    <li @class(['rounded-2xl border px-4 py-3 text-sm', 'border-emerald-200 bg-emerald-50' => $alert->unread(), 'border-slate-200 bg-white shadow-sm' => $alert->read()])>
                        <p class="font-semibold text-slate-900">{{ $alert->data['title'] ?? 'Alert' }}</p>
                        <p class="mt-1 text-slate-600">{{ $alert->data['body'] ?? '' }}</p>
                        <time class="mt-2 block text-xs text-slate-400" datetime="{{ $alert->created_at?->toAtomString() }}">{{ $alert->created_at?->format('M j, Y g:i A') }}</time>
                        @if ($alert->unread())
                            <form method="POST" action="{{ route('desk.alerts.update', $alert) }}" class="mt-3">
                                @csrf
                                <button type="submit" class="text-sm font-semibold text-desk-teal hover:text-desk-navy">Mark read</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($alerts->hasPages())
            <nav class="mt-6 flex items-center justify-between text-sm" aria-label="Alert pages">
                @if ($alerts->onFirstPage())
                    <span class="text-slate-300">Previous</span>
                @else
                    <a href="{{ $alerts->previousPageUrl() }}" class="font-semibold text-desk-teal hover:text-desk-navy">Previous</a>
                @endif
                @if ($alerts->hasMorePages())
                    <a href="{{ $alerts->nextPageUrl() }}" class="font-semibold text-desk-teal hover:text-desk-navy">Next</a>
                @else
                    <span class="text-slate-300">Next</span>
                @endif
            </nav>
        @endif
    </section>
</x-desk-page>
@endsection
