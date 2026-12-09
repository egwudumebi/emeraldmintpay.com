@php
    $pillars = [
        ['Encrypted end to end', 'Sessions, account details and documents are encrypted in transit and at rest, behind layered access controls.', 'M8 11V8a4 4 0 1 1 8 0v3M6.5 11h11a1.5 1.5 0 0 1 1.5 1.5v6A1.5 1.5 0 0 1 17.5 20h-11A1.5 1.5 0 0 1 5 18.5v-6A1.5 1.5 0 0 1 6.5 11Z'],
        ['Verified customers only', 'Every account holder passes identity and sanctions checks before an account is opened.', 'M12 3 5 6v6c0 4.2 2.8 7.2 7 9 4.2-1.8 7-4.8 7-9V6l-7-3Zm-3 9 2 2 4-4'],
        ['You approve every payment', 'Transfers need your transaction PIN, and large payments get a second review before they leave.', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    ];
@endphp

<section id="security" class="border-y border-white/10 bg-gradient-to-r from-forest to-canopy py-20" aria-labelledby="trust-heading">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <h2 id="trust-heading" class="font-display text-5xl tracking-wide text-white uppercase sm:text-6xl">Security you don't have to think about.</h2>
        <div class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach ($pillars as [$title, $body, $icon])
                <article class="rounded-3xl border border-white/10 bg-obsidian/40 p-7 backdrop-blur">
                    <div class="inline-flex size-11 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                        </svg>
                    </div>
                    <h3 class="mt-5 text-xl font-semibold text-white">{{ $title }}</h3>
                    <p class="mt-3 text-sm leading-relaxed text-silver/75">{{ $body }}</p>
                </article>
            @endforeach
        </div>
        <a href="{{ route('security') }}" class="mt-8 inline-flex text-sm font-semibold text-mint hover:text-neon">Visit the security center →</a>
    </div>
</section>

<section class="bg-obsidian py-24" aria-labelledby="cta-heading">
    <div class="mx-auto max-w-4xl px-6 text-center lg:px-8">
        <h2 id="cta-heading" class="font-display text-6xl leading-[0.9] tracking-wide text-white uppercase sm:text-7xl">Ready when <span class="text-mint">you are.</span></h2>
        <p class="mx-auto mt-5 max-w-xl text-base text-silver/70">Open your account today. Have your passport or national ID handy.</p>
        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('register') }}" class="inline-flex h-12 items-center justify-center rounded-xl bg-mint px-7 text-sm font-bold text-obsidian transition hover:bg-neon">Open an account</a>
            <a href="{{ route('login') }}" class="inline-flex h-12 items-center justify-center rounded-xl border border-white/80 px-7 text-sm font-bold text-white transition hover:bg-white hover:text-obsidian">Log in</a>
        </div>
        <p class="mx-auto mt-10 max-w-3xl text-xs leading-relaxed text-silver/45">
            Emerald Mint Pay is a financial technology platform, not a bank.
        </p>
    </div>
</section>
