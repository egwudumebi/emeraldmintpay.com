@extends('layouts.app')

@section('title', 'Terms of Service — Emerald Mint')

@section('content')
<x-site-page
    eyebrow="Legal &amp; Compliance"
    title="Terms of Service"
    lede="Master Service Agreement governing Emerald Mint Pay accounts, digital asset deposits, transfers, and corporate cards. Version {{ $version }}."
>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/10 bg-white/5 px-5 py-3.5">
        <span class="text-xs font-medium text-silver/70">Master Service Agreement · Version {{ $version }}</span>
        <a href="{{ route('legal.download', 'terms') }}" class="inline-flex items-center gap-2 rounded-full bg-mint px-4 py-2 text-xs font-bold text-obsidian transition hover:bg-neon">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
            Download PDF
        </a>
    </div>

    <div class="space-y-6">
        <section class="rounded-3xl border border-white/10 bg-white/5 p-6">
            <h2 class="text-base font-bold text-white">1. Account Eligibility &amp; Verification</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/75">
                By opening an Emerald Mint Pay account, you agree to provide accurate identity and corporate entity information, verify your email address, and allow us to store your password as a hash alongside a secure 4-digit Transaction PIN. Accounts may be subject to compliance review and sanctions screening prior to full settlement privileges.
            </p>
        </section>

        <section class="rounded-3xl border border-white/10 bg-white/5 p-6">
            <h2 class="text-base font-bold text-white">2. Digital Asset Deposits &amp; Treasury Custody</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/75">
                Account funding is conducted via supported cryptocurrency rails (USDT, USDC, BTC, ETH) to your assigned Emerald Mint Treasury address. Transfers sent on unsupported networks or to incorrect addresses cannot be recovered. Deposits are verified on-chain by Treasury operations before crediting your Operating USD or Spot Custody balance.
            </p>
        </section>

        <section class="rounded-3xl border border-white/10 bg-white/5 p-6">
            <h2 class="text-base font-bold text-white">3. Corporate Cards &amp; Spend Limits</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/75">
                Corporate cards (Visa Infinite Business, World Elite Mastercard, and Visa Commercial Virtual) are issued subject to tier issuance fees and monthly spend limits. Cardholders must authorize balance-funded applications with their Transaction PIN. Cards may be frozen or revoked if suspicious activity is detected.
            </p>
        </section>

        <section class="rounded-3xl border border-white/10 bg-white/5 p-6">
            <h2 class="text-base font-bold text-white">4. Transfers &amp; Dual-Control Approvals</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/75">
                Outbound ACH, Wire, and internal transfers from your USD balance require your Transaction PIN. Transfers of $5,000.00 USD or more may require secondary entity approval and sanctions clearance before execution.
            </p>
        </section>

        <section class="rounded-3xl border border-white/10 bg-white/5 p-6">
            <h2 class="text-base font-bold text-white">5. Amendments &amp; Versioning</h2>
            <p class="mt-2 text-sm leading-relaxed text-silver/75">
                This agreement is version {{ $version }}. Material updates to these Terms of Service, the Privacy Policy, or the Fee Schedule will require renewed acceptance before continuing account operations.
            </p>
        </section>
    </div>
</x-site-page>
@endsection
