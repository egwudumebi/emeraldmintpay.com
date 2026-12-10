@extends('layouts.app')

@section('title', 'Conversion Desk — Emerald Mint')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js" defer></script>
@endpush

@section('content')
    <div class="convert-stage relative min-h-screen overflow-hidden">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="convert-orb convert-orb-a"></div>
            <div class="convert-orb convert-orb-b"></div>
            <div class="convert-floor"></div>
            <span class="convert-slab convert-slab-left-a"></span>
            <span class="convert-slab convert-slab-left-b"></span>
            <span class="convert-slab convert-slab-right-a"></span>
            <span class="convert-slab convert-slab-right-b"></span>
        </div>

        @include('partials.landing.nav')

        <main class="relative mx-auto max-w-7xl px-6 py-8 lg:px-8 lg:py-10">
            <div class="grid items-center gap-8 lg:grid-cols-[minmax(0,40rem)_minmax(0,1fr)]">
                <div class="convert-rise">
                    <p class="inline-flex items-center gap-2 text-[11px] font-semibold tracking-[0.2em] text-mint uppercase">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l5-5 4 4 7-8" />
                            <path stroke-linecap="round" d="M14 7h6v6" />
                        </svg>
                        Conversion &amp; analytics hub
                    </p>
                    <h1 class="mt-4 text-4xl font-extrabold tracking-tight text-white sm:text-5xl lg:text-[2.9rem] lg:leading-[1.05]">
                        <span class="lg:whitespace-nowrap">Move value across fiat and</span>
                        <span class="block text-mint">crypto.</span>
                    </h1>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-silver/65 sm:text-[15px]">
                        @if ($custody)
                            USD, EUR, GBP, BTC, ETH, and USDC. {{ $rateStatus['detail'] }} A BTC, ETH, or USDC trade locks a quote and settles on this book for Northvault Custody. No order is sent to the custodian.
                        @else
                            USD, EUR, GBP, BTC, ETH, and USDC. {{ $rateStatus['detail'] }} Signed-in conversions settle directly between your account balances.
                        @endif
                    </p>
                </div>

                <div class="convert-rise convert-rise-late flex items-center justify-center gap-5 lg:justify-end" aria-hidden="true">
                    <div class="convert-scene">
                        <span class="convert-spin convert-spin-a"><span class="convert-ring"></span></span>
                        <span class="convert-spin convert-spin-b"><span class="convert-ring convert-ring-tight"></span></span>
                        <div class="convert-globe"></div>
                        <span class="convert-coin convert-coin-btc">
                            <svg class="size-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M14.2 11.4c1.3-.5 2.1-1.6 1.9-3.1-.3-2-1.9-2.8-4.1-3V3.5h-1.6v1.7H8.8V3.5H7.2v1.8H4.8v1.6h1.3c.4 0 .6.2.6.6v8.9c0 .3-.2.5-.6.5H4.8V19h2.4v1.8h1.6V19h1.6v1.8h1.6V19c2.6-.2 4.4-1.2 4.6-3.5.2-1.8-.7-3-2.4-3.6v-.1c1.1-.5 1.8-1.4 1.6-2.8-.1-.4-.3-.7-.6-.9Zm-4.6-4.2c1.1 0 1.8.5 1.9 1.4.1 1-.6 1.6-1.9 1.6H9.6V7.2h.0Zm.4 8.4c1.3 0 2.1-.5 2.2-1.6.1-1.1-.6-1.7-2.1-1.7H9.6v3.3h.4Z" />
                            </svg>
                        </span>
                        <span class="convert-coin convert-coin-eth">
                            <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 1.5 4.5 12.2 12 16.2l7.5-4L12 1.5Zm0 16.1-7.2-4.1L12 22.5l7.2-9L12 17.6Z" />
                            </svg>
                        </span>
                    </div>
                    <div class="hidden border-l border-mint/35 py-1 pl-4 sm:block">
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-mint uppercase">Global markets</p>
                        <p class="mt-2.5 text-[11px] font-semibold tracking-[0.18em] text-mint uppercase">Real-time rates</p>
                        <p class="mt-2.5 text-[11px] font-semibold tracking-[0.18em] text-mint uppercase">Instant conversions</p>
                    </div>
                </div>
            </div>

            <div
                class="relative z-10 mt-8 grid min-w-0 grid-cols-1 items-stretch gap-5 lg:mt-6 lg:grid-cols-2"
                data-convert-desk
                data-rates-url="{{ route('convert.rates') }}"
                data-convert-url="{{ route('convert.store') }}"
                data-authenticated="{{ auth()->check() ? '1' : '0' }}"
                data-custody="{{ $custody ? '1' : '0' }}"
                data-quote-url="{{ route('desk.custody.quotes.store') }}"
                data-settle-base="{{ url('/desk/custody/quotes') }}"
                data-book='@json($book)'
            >
                <section class="convert-pane convert-rise min-w-0 rounded-[1.4rem] border border-mint/25 bg-[#041910]/80 p-5 shadow-[0_20px_60px_rgba(0,0,0,0.35)] backdrop-blur sm:p-6" aria-labelledby="convert-heading">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex size-8 items-center justify-center rounded-full border border-mint/30 text-mint">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h11M15 4l3 3-3 3M17 17H6m3 3-3-3 3-3" />
                                </svg>
                            </span>
                            <h2 id="convert-heading" class="text-base font-semibold text-white">Conversion panel</h2>
                        </div>
                        <p class="convert-live" data-rate-status>Waiting for the book</p>
                    </div>

                    <div class="relative mt-6">
                        <div>
                            <label for="convert-amount" class="text-[11px] font-semibold tracking-[0.16em] text-silver/55 uppercase">You send</label>
                            <div class="mt-2 flex h-14 items-center rounded-2xl border border-white/10 bg-black/50 pr-1.5">
                                <input
                                    id="convert-amount"
                                    data-convert-amount
                                    type="number"
                                    inputmode="decimal"
                                    min="0"
                                    step="any"
                                    value="1000"
                                    class="h-full min-w-0 flex-1 bg-transparent px-4 text-lg font-semibold text-white tabular-nums outline-none"
                                >
                                <div data-convert-from data-initial="BTC" data-picker-inset></div>
                            </div>
                        </div>

                        <div class="relative z-10 -my-3.5 flex justify-center">
                            <button type="button" data-convert-swap class="inline-flex size-10 items-center justify-center rounded-full border border-mint/45 bg-[#04140f] text-mint shadow-[0_0_18px_rgba(0,255,171,0.25)] transition hover:bg-mint hover:text-obsidian" aria-label="Swap currencies">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h11M15 4l3 3-3 3M17 17H6m3 3-3-3 3-3" />
                                </svg>
                            </button>
                        </div>

                        <div>
                            <label for="convert-output" class="text-[11px] font-semibold tracking-[0.16em] text-silver/55 uppercase">You receive</label>
                            <div class="mt-2 flex h-14 items-center rounded-2xl border border-mint/35 bg-black/50 pr-1.5 shadow-[0_0_28px_rgba(0,255,171,0.12)]">
                                <output id="convert-output" data-convert-output class="convert-quote flex h-full min-w-0 flex-1 items-center px-4 text-lg font-semibold text-mint tabular-nums" aria-live="polite">—</output>
                                <div data-convert-to data-initial="USD" data-picker-inset></div>
                            </div>
                        </div>
                    </div>

                    <p class="mt-4 text-xs text-silver/50" data-convert-pair>Indicative rate</p>

                    <div class="mt-5 grid gap-3 sm:grid-cols-[1.35fr_1fr]">
                        <button type="button" data-convert-execute class="inline-flex h-12 items-center justify-center gap-2 rounded-full bg-mint text-sm font-semibold text-obsidian shadow-[0_0_28px_rgba(0,255,171,0.4)] transition hover:bg-neon">
                            Execute Conversion
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                            </svg>
                        </button>
                        <button type="button" data-convert-transfer class="inline-flex h-12 items-center justify-center gap-2 rounded-full border border-white/15 bg-white/5 text-sm font-semibold text-white transition hover:border-mint hover:text-mint">
                            <svg class="size-4 text-mint" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <circle cx="12" cy="12" r="8" />
                                <path stroke-linecap="round" d="M4.5 12h15M12 4.2c2.2 2.4 3.3 5 3.3 7.8s-1.1 5.4-3.3 7.8c-2.2-2.4-3.3-5-3.3-7.8s1.1-5.4 3.3-7.8Z" />
                            </svg>
                            Initiate Transfer
                        </button>
                    </div>
                </section>

                <section class="convert-pane convert-rise convert-rise-late min-w-0 rounded-[1.4rem] border border-mint/25 bg-[#041910]/80 p-5 shadow-[0_20px_60px_rgba(0,0,0,0.35)] backdrop-blur sm:p-6" aria-labelledby="chart-heading">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-full border border-mint/30 text-mint">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.5-5 3.5 3.5L19 7" />
                                    <path stroke-linecap="round" d="M4 20h16" />
                                </svg>
                            </span>
                            <div>
                                <h2 id="chart-heading" class="text-base font-semibold text-white">Seven-day path</h2>
                                <p class="mt-1 text-xs text-silver/50" data-chart-caption>Simulated path anchored to the live quote</p>
                            </div>
                        </div>
                        <p class="inline-flex shrink-0 items-center gap-2 rounded-full border border-mint/30 bg-black/35 px-3 py-1.5 text-xs font-semibold text-white">
                            <span class="size-2 rounded-full bg-mint shadow-[0_0_8px_#00ffab]"></span>
                            <span data-chart-pair-label>BTC/USD</span>
                        </p>
                    </div>
                    <div class="relative mt-5 h-72 w-full min-w-0 overflow-hidden sm:h-80">
                        <canvas data-convert-chart class="block h-full w-full" aria-label="Seven day performance" role="img"></canvas>
                    </div>
                </section>
            </div>

            <ul class="relative z-10 mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <li class="flex items-start gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-mint/30 text-mint">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" /></svg>
                    </span>
                    <span>
                        <span class="block text-sm font-semibold text-white">Lightning Fast</span>
                        <span class="mt-0.5 block text-xs text-silver/50">Real-time rates, instant execution.</span>
                    </span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-mint/30 text-mint">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v6c0 4.2 2.8 7.4 7 9 4.2-1.6 7-4.8 7-9V6l-7-3Z" /></svg>
                    </span>
                    <span>
                        <span class="block text-sm font-semibold text-white">Bank-Grade Security</span>
                        <span class="mt-0.5 block text-xs text-silver/50">Your assets, our top priority.</span>
                    </span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-mint/30 text-mint">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8" /><path stroke-linecap="round" d="M4.5 12h15M12 4.2c2.2 2.4 3.3 5 3.3 7.8s-1.1 5.4-3.3 7.8c-2.2-2.4-3.3-5-3.3-7.8s1.1-5.4 3.3-7.8Z" /></svg>
                    </span>
                    <span>
                        <span class="block text-sm font-semibold text-white">Global Access</span>
                        <span class="mt-0.5 block text-xs text-silver/50">Send and receive worldwide.</span>
                    </span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-mint/30 text-mint">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 19V9M10 19V5M16 19v-7M22 19H2" /></svg>
                    </span>
                    <span>
                        <span class="block text-sm font-semibold text-white">Better Rates</span>
                        <span class="mt-0.5 block text-xs text-silver/50">Competitive, transparent pricing.</span>
                    </span>
                </li>
            </ul>

            <p class="relative z-10 mt-8 max-w-3xl text-xs leading-relaxed text-silver/40">
                {{ \App\BankPartner::disclosure() }} {{ \App\BankPartner::digitalAssetNotice() }} Crypto services are subject to market risk. The buttons on this desk simulate order routing and do not move funds.
            </p>
        </main>
    </div>

    <div data-convert-toast class="convert-toast pointer-events-none fixed inset-x-0 bottom-6 z-50 flex justify-center px-4" role="status" aria-live="polite">
        <p data-convert-toast-copy class="pointer-events-auto max-w-lg rounded-2xl border border-mint/30 bg-obsidian/85 px-5 py-4 text-sm leading-relaxed text-white shadow-[0_0_40px_rgba(0,255,171,0.28)] backdrop-blur"></p>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/convert.js')
@endpush
