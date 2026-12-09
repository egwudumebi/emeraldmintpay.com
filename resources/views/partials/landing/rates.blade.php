@php
    $currencies = collect($fx['pairs'])
        ->flatMap(fn (array $pair): array => [$pair['base'], $pair['quote']])
        ->unique()
        ->values();
@endphp

<section id="rates" class="relative bg-obsidian py-24" aria-labelledby="rates-heading" data-fx-board data-fx-endpoint="{{ route('rates.currencies') }}">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold tracking-[0.22em] text-mint uppercase">Live exchange rates</p>
                <h2 id="rates-heading" class="mt-3 font-display text-5xl tracking-wide text-white uppercase sm:text-6xl">Money moves. So do rates.</h2>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-silver/70">Mid-market rates for the world's major currencies, refreshed every 30 seconds. See exactly what you'll get before you send.</p>
            </div>
            <p class="inline-flex w-fit items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-xs font-medium text-silver">
                <span class="size-2 rounded-full bg-mint shadow-[0_0_12px_rgba(0,255,171,0.9)]" data-fx-pulse></span>
                <span data-fx-status>{{ $fx['source'] === 'live' ? 'Live' : 'Indicative' }} · updated <time datetime="{{ $fx['quoted_at'] }}" data-fx-time>{{ \Illuminate\Support\Carbon::parse($fx['quoted_at'])->format('H:i:s') }} UTC</time></span>
            </p>
        </div>

        <div class="mt-12 grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            <div class="overflow-hidden rounded-3xl border border-white/10 bg-white/[0.03]">
                <div class="grid grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_6rem] gap-4 border-b border-white/10 px-6 py-3 text-[11px] font-semibold tracking-[0.16em] text-silver/45 uppercase">
                    <p>Pair</p>
                    <p class="text-right">Rate</p>
                    <p class="text-right">Today</p>
                </div>
                <ul class="divide-y divide-white/[0.06]">
                    @foreach ($fx['pairs'] as $pair)
                        <li class="grid grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_6rem] items-center gap-4 px-6 py-3.5">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-8 w-11 shrink-0 items-center justify-center rounded-lg bg-white/[0.06] text-[11px] font-bold text-white">{{ $pair['base'] === 'USD' ? $pair['quote'] : $pair['base'] }}</span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-white">{{ $pair['pair'] }}</p>
                                    <p class="truncate text-xs text-silver/50">{{ $pair['name'] }}</p>
                                </div>
                            </div>
                            <p class="fx-rate text-right font-mono text-sm font-semibold text-white tabular-nums" data-fx-rate="{{ $pair['pair'] }}">{{ $pair['display'] }}</p>
                            <p @class([
                                'text-right text-xs font-semibold tabular-nums',
                                'text-mint' => $pair['positive'],
                                'text-rose-400' => ! $pair['positive'],
                            ]) data-fx-change="{{ $pair['pair'] }}">{{ $pair['positive'] ? '+' : '−' }}{{ number_format(abs($pair['change']), 2) }}%</p>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="rounded-3xl border border-mint/20 bg-gradient-to-b from-[#0b1f17] to-[#07120e] p-6 sm:p-7" data-fx-converter>
                <h3 class="text-lg font-bold text-white">Currency converter</h3>
                <p class="mt-1 text-sm text-silver/60">Estimate at today's live mid-market rate.</p>

                <label for="fx-amount" class="mt-6 block text-xs font-semibold tracking-[0.14em] text-silver/50 uppercase">You send</label>
                <div class="mt-2 flex rounded-2xl border border-white/10 bg-black/30 focus-within:border-mint">
                    <input id="fx-amount" type="number" min="0" step="0.01" value="1000" inputmode="decimal" class="w-full min-w-0 bg-transparent px-4 py-3.5 text-lg font-semibold text-white outline-none" data-fx-amount>
                    <label for="fx-from" class="sr-only">From currency</label>
                    <select id="fx-from" class="rounded-r-2xl border-l border-white/10 bg-transparent px-3 text-sm font-bold text-white outline-none" data-fx-from>
                        @foreach ($currencies as $code)
                            <option value="{{ $code }}" class="bg-obsidian" @selected($code === 'EUR')>{{ $code }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="button" class="mx-auto mt-3 flex size-10 items-center justify-center rounded-full border border-white/10 bg-white/5 text-silver transition hover:border-mint hover:text-mint" data-fx-swap aria-label="Swap currencies">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16m0 0-3-3m3 3 3-3M17 20V4m0 0-3 3m3-3 3 3" /></svg>
                </button>

                <label for="fx-to" class="mt-1 block text-xs font-semibold tracking-[0.14em] text-silver/50 uppercase">They get</label>
                <div class="mt-2 flex rounded-2xl border border-white/10 bg-black/30">
                    <output class="w-full min-w-0 px-4 py-3.5 text-lg font-semibold text-mint tabular-nums" data-fx-result for="fx-amount fx-from fx-to">—</output>
                    <select id="fx-to" class="rounded-r-2xl border-l border-white/10 bg-transparent px-3 text-sm font-bold text-white outline-none" data-fx-to>
                        @foreach ($currencies as $code)
                            <option value="{{ $code }}" class="bg-obsidian" @selected($code === 'GBP')>{{ $code }}</option>
                        @endforeach
                    </select>
                </div>

                <p class="mt-4 text-xs text-silver/50" data-fx-rate-line>&nbsp;</p>

                <a href="{{ route('register') }}" class="mt-6 flex h-12 items-center justify-center rounded-xl bg-mint text-sm font-bold text-obsidian transition hover:bg-neon">Open an account to send</a>
                <p class="mt-3 text-[11px] leading-relaxed text-silver/40">Rates shown are mid-market and for information only. The rate applied to a transfer is confirmed before you send.</p>
            </div>
        </div>
    </div>

    <script type="application/json" data-fx-initial>@json($fx)</script>
</section>
