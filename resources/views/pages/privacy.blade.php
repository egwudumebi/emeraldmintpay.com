@extends('layouts.app')

@section('title', 'Privacy Policy — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Legal &amp; Compliance"
    title="Privacy Policy"
    lede="How Emerald Mint Pay collects, encrypts, and protects your account and compliance data. Version {{ $version }}."
>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/10 bg-white/5 px-5 py-3.5">
        <span class="text-xs font-medium text-silver/70">Privacy &amp; Data Protection · Version {{ $version }}</span>
        <a href="{{ route('legal.download', 'privacy') }}" class="inline-flex items-center gap-2 rounded-full bg-mint px-4 py-2 text-xs font-bold text-obsidian transition hover:bg-neon">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
            Download PDF
        </a>
    </div>

    <div class="space-y-6">
        <section class="rounded-3xl border border-white/10 bg-white/5 p-6">
            <h2 class="text-base font-bold text-white">1. Information We Collect</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/75">
                We collect your name, email address, corporate entity classification, hashed credentials (password and 4-digit Transaction PIN), and compliance details submitted during identity verification (KYC) and beneficial ownership review.
            </p>
        </section>

        <section class="rounded-3xl border border-white/10 bg-white/5 p-6">
            <h2 class="text-base font-bold text-white">2. Financial &amp; Card Data Protection</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/75">
                We store your password hash and Transaction PIN using one-way cryptographic hashing. Bank routing references and the full card number are not stored in plaintext (retaining only the last 4 digits where applicable) to minimize exposure.
            </p>
        </section>

        <section class="rounded-3xl border border-white/10 bg-white/5 p-6">
            <h2 class="text-base font-bold text-white">3. Audit Trails &amp; Security Monitoring</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/75">
                All deposits, card applications, transfers, and administrative actions are recorded in an append-only audit log to protect account integrity, prevent fraud, and satisfy regulatory compliance requirements.
            </p>
        </section>

        <section class="rounded-3xl border border-white/10 bg-white/5 p-6">
            <h2 class="text-base font-bold text-white">4. Communications &amp; Cookies</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/75">
                We send automated transactional emails for verification, deposits, card issuance, and account updates. Essential session cookies are used strictly for authentication and security. This policy is version {{ $version }}.
            </p>
        </section>
    </div>

    <a href="{{ route('legal.cookies') }}" class="mt-8 inline-flex text-sm font-semibold text-mint hover:text-neon">Cookie Settings →</a>
</x-site-page>
@endsection
