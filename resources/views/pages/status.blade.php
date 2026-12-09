@extends('layouts.app')

@section('title', 'Live Status — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Safety and resources"
    title="Live Status"
    lede="A preview board. It describes what this site actually runs. It is not an external uptime monitor."
    wide
>
    <p class="text-sm text-silver/60">Checked {{ \Illuminate\Support\Carbon::parse($report['checked_at'])->timezone(config('app.timezone'))->format('M j, Y g:i A') }}.</p>
    <ul class="mt-4 grid gap-4 sm:grid-cols-2">
        @foreach ($report['components'] as $component)
            <li class="rounded-3xl border border-white/10 bg-white/5 p-5">
                <p class="flex items-center justify-between gap-3">
                    <span class="font-semibold text-white">{{ $component['name'] }}</span>
                    @if ($component['state'] === \App\ServiceState::Live->label())
                        <span class="inline-flex items-center gap-2 text-xs font-semibold text-mint"><span class="desk-pulse size-1.5 rounded-full bg-mint"></span>{{ $component['state'] }}</span>
                    @else
                        <span class="inline-flex items-center gap-2 text-xs font-semibold text-silver/70"><span class="size-1.5 rounded-full bg-silver/50"></span>{{ $component['state'] }}</span>
                    @endif
                </p>
                <p class="mt-2 text-sm text-silver/65">{{ $component['detail'] }}</p>
            </li>
        @endforeach
    </ul>
    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
        <a href="{{ route('convert') }}" class="inline-flex text-sm font-semibold text-mint hover:text-neon">Open the conversion desk</a>
        <a href="{{ route('status.feed') }}" class="inline-flex text-sm font-semibold text-mint hover:text-neon">Status feed</a>
    </div>
</x-site-page>
@endsection
