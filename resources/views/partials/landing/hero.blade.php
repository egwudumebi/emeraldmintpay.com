@php
    $livePairs = collect($fx['pairs'])->keyBy('pair');
    $tile = fn (string $pair): array => $livePairs->get($pair, ['pair' => $pair, 'display' => '—', 'change' => 0, 'positive' => true]);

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
        ['rate:USD/MXN', 'receipt', 'send', 'details'],
    ];

    $rim = 'border border-[rgba(16,185,129,0.12)] border-t-[rgba(16,185,129,0.16)] border-l-[rgba(16,185,129,0.1)] shadow-[0_18px_36px_rgba(0,0,0,0.65)]';
    $panel = 'rounded-3xl bg-[#0B1512] p-6 '.$rim;
@endphp

<section id="get-started" class="relative -mt-[4.5rem] flex min-h-svh items-center justify-center overflow-hidden bg-[#050B09]" aria-labelledby="hero-heading">
    {{-- Decorative mosaic of product screens: slanted lanes scrolling in alternating directions --}}
    <div class="hero-stage pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="hero-collage absolute top-1/2 left-1/2 grid w-[160rem] grid-cols-10 gap-[15px]">
            @foreach ($columns as $columnIndex => $column)
                @php $lane = [...$column, ...array_reverse($column), ...$column]; @endphp
                <div
                    @class(['hero-lane flex flex-col text-[#64748B]', 'hero-lane-down' => $columnIndex % 2 === 1])
                    style="animation-duration: {{ 24 + ($columnIndex % 3) * 4 }}s; animation-delay: -{{ $columnIndex * 3 }}s"
                >
                    @foreach ([0, 1] as $copy)
                        <div class="flex flex-col gap-6 pb-6">
                            @foreach ($lane as $kind)
                                @if (str_starts_with($kind, 'rate:'))
                                    @php $quote = $tile(substr($kind, 5)); @endphp
                                    <div class="{{ $panel }}">
                                        <div class="flex items-center justify-between">
                                            <p class="text-sm font-semibold">{{ $quote['pair'] }}</p>
                                            <span class="rounded-full bg-[#059669]/40 px-2.5 py-1 text-[11px] font-bold">LIVE</span>
                                        </div>
                                        <p class="mt-4 font-display text-6xl tracking-wide" data-fx-tile="{{ $quote['pair'] }}">{{ $quote['display'] }}</p>
                                        <p class="mt-1 text-sm font-semibold" data-fx-tile-change="{{ $quote['pair'] }}">
                                            {{ $quote['positive'] ? '▲' : '▼' }} {{ number_format(abs($quote['change']), 2) }}% today
                                        </p>
                                        <svg class="mt-4 h-16 w-full" viewBox="0 0 200 60" preserveAspectRatio="none">
                                            <path d="M0 44 C 20 40, 30 22, 52 28 S 86 48, 108 30 148 8, 170 18 196 12, 200 10" fill="none" stroke="#059669" stroke-opacity="0.4" stroke-width="2" />
                                        </svg>
                                    </div>
                                @elseif ($kind === 'balance')
                                    <div class="{{ $panel }}">
                                        <p class="text-xs font-semibold tracking-[0.18em] uppercase">Total balance</p>
                                        <p class="mt-3 text-4xl font-extrabold tracking-tight">€18,240.50</p>
                                        <div class="mt-5 grid grid-cols-3 gap-2 text-center text-xs font-semibold">
                                            <span class="rounded-2xl bg-[#1E293B] py-3">EUR</span>
                                            <span class="rounded-2xl bg-[#1E293B] py-3">GBP</span>
                                            <span class="rounded-2xl bg-[#1E293B] py-3">CAD</span>
                                        </div>
                                        <div class="mt-5 flex gap-2">
                                            <span class="flex-1 rounded-full bg-[#059669]/40 py-2.5 text-center text-xs font-bold">Send</span>
                                            <span class="flex-1 rounded-full bg-[#1E293B] py-2.5 text-center text-xs font-bold">Convert</span>
                                        </div>
                                    </div>
                                @elseif ($kind === 'receipt')
                                    <div class="{{ $panel }}">
                                        <div class="flex items-center gap-3">
                                            <span class="inline-flex size-10 items-center justify-center rounded-full bg-[#059669]/40">✓</span>
                                            <div>
                                                <p class="text-sm font-semibold">Transfer sent</p>
                                                <p class="text-xs">International wire</p>
                                            </div>
                                        </div>
                                        <p class="mt-5 text-3xl font-extrabold">£1,250.00</p>
                                        <div class="mt-4 space-y-2 text-xs">
                                            <p class="flex justify-between"><span>Recipient</span><span>A. Okafor</span></p>
                                            <p class="flex justify-between"><span>Arrives</span><span>Today</span></p>
                                            <p class="flex justify-between"><span>Fee</span><span>£2.50</span></p>
                                        </div>
                                    </div>
                                @elseif ($kind === 'card')
                                    <div class="aspect-[1.586] rounded-3xl {{ $rim }} bg-gradient-to-br from-[#064E3B] via-[#0B1512] to-[#050B09] p-6">
                                        <div class="flex h-full flex-col justify-between">
                                            <div class="flex items-center justify-between">
                                                <span class="text-sm font-extrabold tracking-wide">Emerald Mint</span>
                                                <span class="h-7 w-10 rounded-md bg-[#1E293B]"></span>
                                            </div>
                                            <p class="font-mono text-lg tracking-[0.2em]">•••• •••• •••• 4821</p>
                                            <div class="flex items-end justify-between text-[11px]">
                                                <span>VIRTUAL DEBIT</span>
                                                <span>09/29</span>
                                            </div>
                                        </div>
                                    </div>
                                @elseif ($kind === 'send')
                                    <div class="{{ $panel }}">
                                        <p class="text-sm font-semibold">Send money</p>
                                        <div class="mt-4 rounded-2xl bg-[#1E293B]/60 p-4">
                                            <p class="text-xs">You send</p>
                                            <p class="mt-1 flex justify-between text-2xl font-bold"><span>1,000.00</span><span class="text-base">EUR</span></p>
                                        </div>
                                        <div class="mt-2 rounded-2xl bg-[#1E293B]/60 p-4">
                                            <p class="text-xs">They get</p>
                                            <p class="mt-1 flex justify-between text-2xl font-bold"><span>857.40</span><span class="text-base">GBP</span></p>
                                        </div>
                                        <span class="mt-4 block rounded-full bg-[#059669]/40 py-2.5 text-center text-xs font-bold">Continue</span>
                                    </div>
                                @elseif ($kind === 'activity')
                                    <div class="{{ $panel }}">
                                        <p class="text-sm font-semibold">Recent activity</p>
                                        <ul class="mt-4 space-y-3 text-sm">
                                            <li class="flex justify-between"><span>Salary received</span><span class="font-semibold">+$4,200.00</span></li>
                                            <li class="flex justify-between"><span>Rent — Lisbon</span><span class="font-semibold">−€1,100.00</span></li>
                                            <li class="flex justify-between"><span>Converted to GBP</span><span class="font-semibold">£640.00</span></li>
                                            <li class="flex justify-between"><span>Card — Groceries</span><span class="font-semibold">−€84.20</span></li>
                                        </ul>
                                    </div>
                                @elseif ($kind === 'details')
                                    <div class="{{ $panel }}">
                                        <p class="text-sm font-semibold">Your account details</p>
                                        <div class="mt-4 space-y-3 text-xs">
                                            <p class="flex justify-between"><span>Account holder</span><span>Your name</span></p>
                                            <p class="flex justify-between"><span>Account number</span><span class="font-mono">•••• ••••</span></p>
                                            <p class="flex justify-between"><span>Routing (ACH)</span><span class="font-mono">•••• ••••</span></p>
                                            <p class="flex justify-between"><span>SWIFT / BIC</span><span class="font-mono">•••• ••••</span></p>
                                        </div>
                                        <span class="mt-5 block rounded-full bg-[#1E293B] py-2.5 text-center text-xs font-bold">Share details</span>
                                    </div>
                                @elseif ($kind === 'goal')
                                    <div class="{{ $panel }}">
                                        <div class="flex items-center justify-between">
                                            <p class="text-sm font-semibold">Savings pot</p>
                                            <p class="text-xs">68%</p>
                                        </div>
                                        <p class="mt-3 text-3xl font-extrabold">£6,800</p>
                                        <div class="mt-4 h-2 rounded-full bg-[#1E293B]"><div class="h-2 w-[68%] rounded-full bg-[#059669]/40"></div></div>
                                        <p class="mt-3 text-xs">Goal: £10,000 by June</p>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_50%_48%,rgba(5,11,9,0.78)_0%,rgba(5,11,9,0.45)_45%,rgba(5,11,9,0.96)_90%)]"></div>
        <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-[#050B09] via-[#050B09]/85 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-[#050B09] to-transparent"></div>
        <div class="absolute top-1/2 left-1/2 h-[26rem] w-[52rem] max-w-full -translate-x-1/2 -translate-y-1/2 rounded-full bg-[#10B981]/10 blur-3xl"></div>
    </div>

    <div class="relative mx-auto max-w-5xl px-6 pt-[4.5rem] text-center">
        <h1 id="hero-heading" class="font-display leading-[0.86] tracking-wide uppercase">
            <span class="block text-[clamp(4.5rem,13vw,10.5rem)] text-white">The new</span>
            <span class="block text-[clamp(4.5rem,13vw,10.5rem)] text-[#00E599] drop-shadow-[0_0_36px_rgba(16,185,129,0.35)]">Emerald Mint</span>
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-base leading-relaxed text-silver/85 sm:text-lg">
            Hold, send and convert money in plain words. Personal account details, local and international transfers, and live exchange rates across {{ count($fx['pairs']) }} currency pairs, in one place.
        </p>
        <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('register') }}" class="inline-flex h-12 items-center justify-center rounded-xl bg-[#00E599] px-7 text-sm font-bold text-[#050B09] shadow-[0_0_32px_rgba(16,185,129,0.35)] transition hover:bg-[#10B981]">
                Open an account
            </a>
            <a href="#rates" class="inline-flex h-12 items-center justify-center rounded-xl border border-white/80 px-7 text-sm font-bold text-white transition hover:bg-white hover:text-obsidian">
                Take a look
            </a>
        </div>
    </div>

    <a href="#rates" class="absolute bottom-6 left-1/2 -translate-x-1/2 text-xs font-semibold tracking-[0.3em] text-silver/50 uppercase transition hover:text-white">Scroll</a>
</section>
