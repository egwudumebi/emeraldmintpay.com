@extends('layouts.app')

@section('title', 'Cookie Settings — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Legal and compliance"
    title="Cookie Settings"
    lede="Choose what this preview session may remember. Essential cookies stay on, because the forms need them."
>
    @if (session('status'))
        <p class="mb-6 rounded-2xl border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('legal.cookies.update') }}" class="space-y-4">
        @csrf
        <fieldset class="space-y-3">
            <legend class="text-sm font-semibold text-white">Preference</legend>
            <label class="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/5 p-4">
                <input type="radio" name="preference" value="essential" class="mt-1 accent-mint" @checked(old('preference', $preference) === 'essential')>
                <span>
                    <span class="block text-sm font-semibold text-white">Essential only</span>
                    <span class="mt-1 block text-sm text-silver/65">Session cookie for form security, and this choice. No other preference is kept.</span>
                </span>
            </label>
            <label class="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/5 p-4">
                <input type="radio" name="preference" value="all" class="mt-1 accent-mint" @checked(old('preference', $preference) === 'all')>
                <span>
                    <span class="block text-sm font-semibold text-white">Essential and preview preferences</span>
                    <span class="mt-1 block text-sm text-silver/65">The same session, plus room for a future preview preference. This site still does not load a tracker.</span>
                </span>
            </label>
        </fieldset>
        @error('preference')
            <p class="text-sm text-red-300">{{ $message }}</p>
        @enderror
        <button type="submit" class="inline-flex h-12 items-center justify-center rounded-full bg-mint px-6 text-sm font-semibold text-obsidian transition hover:bg-neon">Save preference</button>
    </form>
</x-site-page>
@endsection
