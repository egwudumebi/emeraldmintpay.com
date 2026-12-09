@extends('layouts.app')

@section('title', 'Company — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Company"
    title="The Emerald Mint desk"
    lede="A private-client preview for dollar accounts, liquid crypto, and instant conversion. The product is the desk. There is no deposit-taking bank behind this site."
>
    <div class="grid gap-4 sm:grid-cols-3">
        <article class="desk-rise rounded-3xl border border-white/10 bg-white/5 p-5">
            <span class="inline-flex size-10 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M6 19V10M10 19V10M14 19V10M18 19V10M3 10h18L12 4 3 10Z" /></svg>
            </span>
            <h2 class="mt-4 text-base font-semibold text-white">Banking</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/70">USD checking, wires, and the corporate card story.</p>
        </article>
        <article class="desk-rise desk-rise-late rounded-3xl border border-white/10 bg-white/5 p-5">
            <span class="inline-flex size-10 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" d="M4 16l5-6 3 3 8-9" /></svg>
            </span>
            <h2 class="mt-4 text-base font-semibold text-white">Markets</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/70">A public rate book and a simulated conversion path.</p>
        </article>
        <article class="desk-rise rounded-3xl border border-white/10 bg-white/5 p-5" style="animation-delay: 180ms">
            <span class="inline-flex size-10 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v6c0 4.2 2.8 7.4 7 9 4.2-1.6 7-4.8 7-9V6l-7-3Z" /></svg>
            </span>
            <h2 class="mt-4 text-base font-semibold text-white">Custody posture</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/70">Passwords are not stored. Orders are not sent. Funds do not move.</p>
        </article>
    </div>
    <p class="mt-8 text-sm leading-relaxed text-silver/70">Collaborators and sponsors shown on the home page are desk marks for the preview. They are not live endorsements.</p>
    <a href="{{ route('home') }}#partners" class="mt-6 inline-flex text-sm font-semibold text-mint hover:text-neon">See the collaborator rail</a>
</x-site-page>
@endsection
