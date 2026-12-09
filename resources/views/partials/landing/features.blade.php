<section class="bg-obsidian py-24" aria-labelledby="pillars-heading">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-semibold tracking-[0.22em] text-mint uppercase">Core pillars</p>
            <h2 id="pillars-heading" class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Banking, yield, and conversion in one ledger.</h2>
            <p class="mt-4 text-base leading-relaxed text-silver/70">Three infrastructures, one private client experience. Hold dollars, grow crypto, and move between them without leaving the platform.</p>
        </div>

        <div class="mt-14 grid gap-6 lg:grid-cols-3">
            <article id="personal-banking" class="rounded-3xl border border-white/10 bg-white/5 p-7 shadow-[0_0_32px_rgba(0,255,171,0.06)] backdrop-blur transition hover:border-mint/40 hover:shadow-[0_0_36px_rgba(0,255,171,0.16)]">
                <div class="inline-flex size-12 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 4l9 6.5M5 10.5V19h14v-8.5M9 19v-5h6v5" />
                    </svg>
                </div>
                <h3 class="mt-6 text-xl font-semibold tracking-tight text-white">Sovereign USD Accounts</h3>
                <p class="mt-3 text-sm leading-relaxed text-silver/70">Elite US-dollar checking accounts, instant domestic Wire/ACH rails, and multi-currency global access.</p>
                <a href="{{ route('banking') }}" class="mt-5 inline-flex text-sm font-semibold text-mint hover:text-neon">Open USD Checking</a>
            </article>

            <article id="crypto-yields" class="rounded-3xl border border-white/10 bg-white/5 p-7 shadow-[0_0_32px_rgba(0,255,171,0.06)] backdrop-blur transition hover:border-mint/40 hover:shadow-[0_0_36px_rgba(0,255,171,0.16)]">
                <div class="inline-flex size-12 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16.5 9 11l3.5 3.5L20 7M14 7h6v6" />
                    </svg>
                </div>
                <h3 class="mt-6 text-xl font-semibold tracking-tight text-white">Liquid Crypto Portfolios</h3>
                <p class="mt-3 text-sm leading-relaxed text-silver/70">Buy, hold, and stake high-liquidity crypto assets (BTC, ETH, USDC) with algorithmic yield optimizations.</p>
                <a href="{{ route('yields') }}" class="mt-5 inline-flex text-sm font-semibold text-mint hover:text-neon">Open Crypto Yields</a>
            </article>

            <article class="rounded-3xl border border-white/10 bg-white/5 p-7 shadow-[0_0_32px_rgba(0,255,171,0.06)] backdrop-blur transition hover:border-mint/40 hover:shadow-[0_0_36px_rgba(0,255,171,0.16)]">
                <div class="inline-flex size-12 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h11M15 4l3 3-3 3M17 17H6m3 3-3-3 3-3" />
                    </svg>
                </div>
                <h3 class="mt-6 text-xl font-semibold tracking-tight text-white">Instant Conversion Engine</h3>
                <p class="mt-3 text-sm leading-relaxed text-silver/70">Zero-slippage, deep liquidity bridge converting fiat USD to native crypto tokens instantly with hyper-low transaction costs.</p>
                <a href="{{ route('convert') }}" class="mt-5 inline-flex text-sm font-semibold text-mint hover:text-neon">Open the conversion desk</a>
            </article>
        </div>
    </div>
</section>
