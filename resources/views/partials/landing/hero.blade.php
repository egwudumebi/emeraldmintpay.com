@php
    $livePairs = collect($fx['pairs'])->keyBy('pair');
    $tile = fn (string $pair): array => $livePairs->get($pair, ['pair' => $pair, 'display' => '—', 'change' => 0, 'positive' => true]);

    $accents = ['#00ffab', '#38bdf8', '#a78bfa', '#fbbf24', '#fb7185', '#3b82f6'];

    $columns = [
        ['balance', 'rate:EUR/USD', 'receipt', 'card'],
        ['rate:GBP/USD', 'send', 'activity', 'rate:USD/JPY'],
        ['card', 'details', 'rate:USD/CAD', 'goal'],
        ['activity', 'rate:USD/CHF', 'balance', 'send'],
        ['receipt', 'goal', 'rate:AUD/USD', 'details'],
        ['rate:USD/NGN', 'balance', 'card', 'activity'],
        ['send', 'rate:USD/ZAR', 'goal', 'receipt'],
        ['details', 'card', 'rate:USD/AED', 'balance'],
        ['goal', 'activity', 'rate:USD/INR', 'card'],
    ];
@endphp

<section id="get-started" class="relative -mt-[4.5rem] flex min-h-svh items-center justify-center overflow-hidden bg-[#050a08]" aria-labelledby="hero-heading">
    {{-- Decorative collage of product screens: tilted lanes scrolling in alternating directions --}}
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="hero-collage absolute top-1/2 left-1/2 grid w-[260rem] grid-cols-9 gap-7">
            @foreach ($columns as $columnIndex => $column)
                @php $lane = [...$column, ...array_reverse($column), ...$column]; @endphp
                <div
                    @class(['hero-lane flex flex-col', 'hero-lane-down' => $columnIndex % 2 === 1])
                    style="--accent: {{ $accents[$columnIndex % count($accents)] }}; animation-duration: {{ 30 + ($columnIndex % 3) * 5 }}s; animation-delay: -{{ $columnIndex * 4 }}s"
                >
                    @foreach ([0, 1] as $copy)
                        <div class="flex flex-col gap-7 pb-7">
                            @foreach ($lane as $kind)
                        @if (str_starts_with($kind, 'rate:'))
                            @php $quote = $tile(substr($kind, 5)); @endphp
                            <div class="rounded-3xl border border-(--accent)/20 bg-[#0d1714] p-6 shadow-[0_0_40px_-12px_var(--accent)]">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm font-semibold text-white/80">{{ $quote['pair'] }}</p>
                                    <span class="rounded-full bg-(--accent)/15 px-2.5 py-1 text-[11px] font-bold text-(--accent)">LIVE</span>
                                </div>
                                <p class="mt-4 font-display text-6xl tracking-wide text-white" data-fx-tile="{{ $quote['pair'] }}">{{ $quote['display'] }}</p>
                                <p @class(['mt-1 text-sm font-semibold', 'text-mint' => $quote['positive'], 'text-rose-400' => ! $quote['positive']]) data-fx-tile-change="{{ $quote['pair'] }}">
                                    {{ $quote['positive'] ? '▲' : '▼' }} {{ number_format(abs($quote['change']), 2) }}% today
                                </p>
                                <svg class="mt-4 h-16 w-full" viewBox="0 0 200 60" preserveAspectRatio="none">
                                    <path d="M0 44 C 20 40, 30 22, 52 28 S 86 48, 108 30 148 8, 170 18 196 12, 200 10" fill="none" stroke="var(--accent)" stroke-opacity="0.9" stroke-width="2" />
                                </svg>
                            </div>
                        @elseif ($kind === 'balance')
                            <div class="rounded-3xl border border-(--accent)/20 bg-[#0d1714] p-6 shadow-[0_0_40px_-12px_var(--accent)]">
                                <p class="text-xs font-semibold tracking-[0.18em] text-white/40 uppercase">Total balance</p>
                                <p class="mt-3 text-4xl font-extrabold tracking-tight text-white">€18,240.50</p>
                                <div class="mt-5 grid grid-cols-3 gap-2 text-center text-xs font-semibold text-white/60">
                                    <span class="rounded-2xl bg-sky-400/15 py-3 text-sky-300">EUR</span>
                                    <span class="rounded-2xl bg-violet-400/15 py-3 text-violet-300">GBP</span>
                                    <span class="rounded-2xl bg-amber-400/15 py-3 text-amber-300">CAD</span>
                                </div>
                                <div class="mt-5 flex gap-2">
                                    <span class="flex-1 rounded-full bg-(--accent) py-2.5 text-center text-xs font-bold text-obsidian">Send</span>
                                    <span class="flex-1 rounded-full bg-white/10 py-2.5 text-center text-xs font-bold text-white">Convert</span>
                                </div>
                            </div>
                        @elseif ($kind === 'receipt')
                            <div class="rounded-3xl border border-(--accent)/20 bg-[#0d1714] p-6 shadow-[0_0_40px_-12px_var(--accent)]">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex size-10 items-center justify-center rounded-full bg-(--accent)/20 text-(--accent)">✓</span>
                                    <div>
                                        <p class="text-sm font-semibold text-white">Transfer sent</p>
                                        <p class="text-xs text-white/40">International wire</p>
                                    </div>
                                </div>
                                <p class="mt-5 text-3xl font-extrabold text-white">£1,250.00</p>
                                <div class="mt-4 space-y-2 text-xs text-white/50">
                                    <p class="flex justify-between"><span>Recipient</span><span class="text-white/80">A. Okafor</span></p>
                                    <p class="flex justify-between"><span>Arrives</span><span class="text-white/80">Today</span></p>
                                    <p class="flex justify-between"><span>Fee</span><span class="text-white/80">£2.50</span></p>
                                </div>
                            </div>
                        @elseif ($kind === 'card')
                            <div class="aspect-[1.586] rounded-3xl bg-gradient-to-br from-(--accent) via-[#0b5d44] to-[#02170f] p-6 shadow-[0_20px_50px_rgba(0,0,0,0.5)]">
                                <div class="flex h-full flex-col justify-between">
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm font-extrabold tracking-wide text-white">Emerald Mint</span>
                                        <span class="h-7 w-10 rounded-md bg-gradient-to-br from-amber-200 to-amber-500"></span>
                                    </div>
                                    <p class="font-mono text-lg tracking-[0.2em] text-white/85">•••• •••• •••• 4821</p>
                                    <div class="flex items-end justify-between text-[11px] text-white/60">
                                        <span>VIRTUAL DEBIT</span>
                                        <span>09/29</span>
                                    </div>
                                </div>
                            </div>
                        @elseif ($kind === 'send')
                            <div class="rounded-3xl border border-(--accent)/20 bg-[#0d1714] p-6 shadow-[0_0_40px_-12px_var(--accent)]">
                                <p class="text-sm font-semibold text-white">Send money</p>
                                <div class="mt-4 rounded-2xl bg-white/5 p-4">
                                    <p class="text-xs text-white/40">You send</p>
                                    <p class="mt-1 flex justify-between text-2xl font-bold text-white"><span>1,000.00</span><span class="text-base text-white/60">EUR</span></p>
                                </div>
                                <div class="mt-2 rounded-2xl bg-white/5 p-4">
                                    <p class="text-xs text-white/40">They get</p>
                                    <p class="mt-1 flex justify-between text-2xl font-bold text-white"><span>857.40</span><span class="text-base text-white/60">GBP</span></p>
                                </div>
                                <span class="mt-4 block rounded-full bg-(--accent) py-2.5 text-center text-xs font-bold text-obsidian">Continue</span>
                            </div>
                        @elseif ($kind === 'activity')
                            <div class="rounded-3xl border border-(--accent)/20 bg-[#0d1714] p-6 shadow-[0_0_40px_-12px_var(--accent)]">
                                <p class="text-sm font-semibold text-white">Recent activity</p>
                                <ul class="mt-4 space-y-3 text-sm">
                                    <li class="flex justify-between"><span class="text-white/70">Salary received</span><span class="font-semibold text-mint">+$4,200.00</span></li>
                                    <li class="flex justify-between"><span class="text-white/70">Rent — Lisbon</span><span class="font-semibold text-white">−€1,100.00</span></li>
                                    <li class="flex justify-between"><span class="text-white/70">Converted to GBP</span><span class="font-semibold text-white">£640.00</span></li>
                                    <li class="flex justify-between"><span class="text-white/70">Card — Groceries</span><span class="font-semibold text-white">−€84.20</span></li>
                                </ul>
                            </div>
                        @elseif ($kind === 'details')
                            <div class="rounded-3xl border border-(--accent)/20 bg-[#0d1714] p-6 shadow-[0_0_40px_-12px_var(--accent)]">
                                <p class="text-sm font-semibold text-white">Your account details</p>
                                <div class="mt-4 space-y-3 text-xs">
                                    <p class="flex justify-between text-white/40"><span>Account holder</span><span class="text-white/80">Your name</span></p>
                                    <p class="flex justify-between text-white/40"><span>Account number</span><span class="font-mono text-white/80">•••• ••••</span></p>
                                    <p class="flex justify-between text-white/40"><span>Routing (ACH)</span><span class="font-mono text-white/80">•••• ••••</span></p>
                                    <p class="flex justify-between text-white/40"><span>SWIFT / BIC</span><span class="font-mono text-white/80">•••• ••••</span></p>
                                </div>
                                <span class="mt-5 block rounded-full bg-white/10 py-2.5 text-center text-xs font-bold text-white">Share details</span>
                            </div>
                        @elseif ($kind === 'goal')
                            <div class="rounded-3xl border border-(--accent)/20 bg-[#0d1714] p-6 shadow-[0_0_40px_-12px_var(--accent)]">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm font-semibold text-white">Savings pot</p>
                                    <p class="text-xs text-white/40">68%</p>
                                </div>
                                <p class="mt-3 text-3xl font-extrabold text-white">£6,800</p>
                                <div class="mt-4 h-2 rounded-full bg-white/10"><div class="h-2 w-[68%] rounded-full bg-gradient-to-r from-(--accent) to-mint"></div></div>
                                <p class="mt-3 text-xs text-white/40">Goal: £10,000 by June</p>
                            </div>
                        @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_60%_55%_at_center,rgba(5,10,8,0.9)_0%,rgba(5,10,8,0.7)_45%,rgba(5,10,8,0.3)_100%)]"></div>
        <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-obsidian to-transparent"></div>
    </div>

    <div class="relative mx-auto max-w-5xl px-6 pt-[4.5rem] text-center">
        <h1 id="hero-heading" class="font-display leading-[0.86] tracking-wide uppercase">
            <span class="block text-[clamp(4.5rem,13vw,10.5rem)] text-white">The new</span>
            <span class="block text-[clamp(4.5rem,13vw,10.5rem)] text-mint drop-shadow-[0_0_40px_rgba(0,255,171,0.25)]">Emerald Mint</span>
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-base leading-relaxed text-silver/85 sm:text-lg">
            Hold, send and convert money in plain words. Personal account details, local and international transfers, and live exchange rates across {{ count($fx['pairs']) }} currency pairs, in one place.
        </p>
        <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('register') }}" class="inline-flex h-12 items-center justify-center rounded-xl bg-mint px-7 text-sm font-bold text-obsidian shadow-[0_0_32px_rgba(0,255,171,0.35)] transition hover:bg-neon">
                Open an account
            </a>
            <a href="#rates" class="inline-flex h-12 items-center justify-center rounded-xl border border-white/80 px-7 text-sm font-bold text-white transition hover:bg-white hover:text-obsidian">
                Take a look
            </a>
        </div>
    </div>

    <a href="#rates" class="absolute bottom-6 left-1/2 -translate-x-1/2 text-xs font-semibold tracking-[0.3em] text-silver/50 uppercase transition hover:text-white">Scroll</a>
</section>
