@php
    $names = \App\Services\CurrencyRateBoard::NAMES;
    $currencies = collect($fx['pairs'])
        ->flatMap(fn (array $pair): array => [$pair['base'], $pair['quote']])
        ->unique()
        ->values();

    $pickers = [
        ['id' => 'fx-from', 'label' => 'From currency', 'attribute' => 'data-fx-from', 'selected' => 'EUR'],
        ['id' => 'fx-to', 'label' => 'To currency', 'attribute' => 'data-fx-to', 'selected' => 'GBP'],
    ];
@endphp

<section id="rates" class="relative bg-obsidian py-24" aria-labelledby="rates-heading" data-fx-board data-fx-endpoint="{{ route('rates.currencies') }}">
    <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#10B981]/30 to-transparent"></div>

    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold tracking-[0.22em] text-[#10B981] uppercase">Live exchange rates</p>
                <h2 id="rates-heading" class="mt-3 font-display text-5xl tracking-wide text-white uppercase sm:text-6xl">Money moves. So do rates.</h2>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-silver/70">Mid-market rates for the world's major currencies, refreshed every 30 seconds. Tap any pair to load it into the converter.</p>
            </div>
            <p class="inline-flex w-fit items-center gap-2 rounded-full border border-white/10 bg-white/[0.04] px-4 py-2 text-xs font-medium text-silver">
                <span class="relative flex size-2">
                    <span class="absolute inset-0 animate-ping rounded-full bg-[#10B981] opacity-60 motion-reduce:animate-none"></span>
                    <span class="relative size-2 rounded-full bg-[#10B981]"></span>
                </span>
                <span data-fx-status>{{ $fx['source'] === 'live' ? 'Live' : 'Indicative' }} · updated <time datetime="{{ $fx['quoted_at'] }}" data-fx-time>{{ \Illuminate\Support\Carbon::parse($fx['quoted_at'])->format('H:i:s') }} UTC</time></span>
            </p>
        </div>

        <div class="mt-12 grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:items-start">
            <div class="overflow-hidden rounded-3xl border border-white/[0.08] bg-[#0B1512]/80 shadow-[0_30px_60px_-30px_rgba(0,0,0,0.8)]">
                <div class="grid grid-cols-[minmax(0,1fr)_auto_5.5rem] gap-4 border-b border-white/[0.06] px-5 py-3.5 text-[11px] font-semibold tracking-[0.16em] text-[#64748B] uppercase sm:grid-cols-[minmax(0,1fr)_8rem_6.5rem] sm:px-6">
                    <p>Currency pair</p>
                    <p class="text-right">Rate</p>
                    <p class="text-right">Today</p>
                </div>
                <ul class="divide-y divide-white/[0.05]">
                    @foreach ($fx['pairs'] as $pair)
                        <li>
                            <button
                                type="button"
                                class="group grid w-full grid-cols-[minmax(0,1fr)_auto_5.5rem] items-center gap-4 px-5 py-3.5 text-left transition hover:bg-white/[0.03] focus-visible:bg-white/[0.05] focus-visible:outline-none sm:grid-cols-[minmax(0,1fr)_8rem_6.5rem] sm:px-6"
                                data-fx-pick="{{ $pair['base'] }}:{{ $pair['quote'] }}"
                                aria-label="Convert {{ $pair['base'] }} to {{ $pair['quote'] }}"
                            >
                                <span class="flex min-w-0 items-center gap-3.5">
                                    <span class="relative flex h-9 w-12 shrink-0">
                                        <x-currency-flag :code="$pair['base']" size="size-9" class="relative z-10 ring-2 ring-[#0B1512]" />
                                        <x-currency-flag :code="$pair['quote']" size="size-6" class="absolute right-0 bottom-0 z-20 ring-2 ring-[#0B1512]" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold text-white">{{ $pair['base'] }} <span class="font-medium text-[#64748B]">/</span> {{ $pair['quote'] }}</span>
                                        <span class="block truncate text-xs text-[#64748B]">{{ $names[$pair['base']] }} to {{ $names[$pair['quote']] }}</span>
                                    </span>
                                </span>
                                <span class="fx-rate text-right text-base font-semibold text-white tabular-nums" data-fx-rate="{{ $pair['pair'] }}">{{ $pair['display'] }}</span>
                                <span class="flex justify-end">
                                    <span @class([
                                        'inline-flex items-center gap-1 rounded-full px-2 py-1 text-[11px] font-bold tabular-nums',
                                        'bg-[#10B981]/12 text-[#34D399]' => $pair['positive'],
                                        'bg-rose-500/12 text-rose-300' => ! $pair['positive'],
                                    ]) data-fx-change="{{ $pair['pair'] }}">{{ $pair['positive'] ? '▲' : '▼' }} {{ number_format(abs($pair['change']), 2) }}%</span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="rounded-3xl border border-[#10B981]/20 bg-gradient-to-b from-[#0d2019] to-[#08130f] p-6 shadow-[0_30px_60px_-30px_rgba(0,0,0,0.8)] sm:p-7 lg:sticky lg:top-24" data-fx-converter>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-white">Currency converter</h3>
                        <p class="mt-1 text-sm text-silver/60">At today's live mid-market rate.</p>
                    </div>
                    <span class="rounded-full bg-[#10B981]/12 px-2.5 py-1 text-[11px] font-bold text-[#34D399]">Mid-market</span>
                </div>

                @foreach ($pickers as $index => $picker)
                    @if ($index === 1)
                        <div class="relative z-10 -my-3 flex justify-center">
                            <button type="button" class="flex size-11 items-center justify-center rounded-full border border-white/10 bg-[#0B1512] text-silver shadow-lg transition hover:rotate-180 hover:border-[#10B981] hover:text-[#10B981] motion-reduce:transition-none" data-fx-swap aria-label="Swap currencies">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16m0 0-3-3m3 3 3-3M17 20V4m0 0-3 3m3-3 3 3" /></svg>
                            </button>
                        </div>
                    @endif

                    <div @class(['rounded-2xl border border-white/10 bg-black/30 p-4 focus-within:border-[#10B981]/60', 'mt-6' => $index === 0])>
                        <label for="{{ $index === 0 ? 'fx-amount' : $picker['id'] }}" class="text-[11px] font-semibold tracking-[0.14em] text-[#64748B] uppercase">{{ $index === 0 ? 'You send' : 'They get' }}</label>
                        <div class="mt-2 flex items-center gap-3">
                            @if ($index === 0)
                                <input id="fx-amount" type="number" min="0" step="0.01" value="1000" inputmode="decimal" class="w-full min-w-0 bg-transparent text-2xl font-semibold text-white tabular-nums outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none" data-fx-amount>
                            @else
                                <output class="w-full min-w-0 truncate text-2xl font-semibold text-[#34D399] tabular-nums" data-fx-result for="fx-amount fx-from fx-to">—</output>
                            @endif

                            <div class="relative shrink-0" data-fx-picker>
                                <select id="{{ $picker['id'] }}" class="sr-only" {{ $picker['attribute'] }} aria-label="{{ $picker['label'] }}">
                                    @foreach ($currencies as $code)
                                        <option value="{{ $code }}" @selected($code === $picker['selected'])>{{ $code }} — {{ $names[$code] }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.06] py-1.5 pr-3 pl-1.5 text-sm font-bold text-white transition hover:border-white/25" data-fx-picker-toggle aria-haspopup="listbox" aria-expanded="false" tabindex="-1">
                                    <span data-fx-picker-flag><x-currency-flag :code="$picker['selected']" size="size-6" /></span>
                                    <span data-fx-picker-code>{{ $picker['selected'] }}</span>
                                    <svg class="size-3.5 text-silver/60" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 0 1 1.06.02L10 11.1l3.74-3.88a.75.75 0 1 1 1.08 1.04l-4.28 4.44a.75.75 0 0 1-1.08 0L5.18 8.26a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" /></svg>
                                </button>
                                <ul class="absolute right-0 z-30 mt-2 hidden max-h-72 w-60 overflow-y-auto rounded-2xl border border-white/10 bg-[#0B1512] p-1.5 shadow-2xl" role="listbox" aria-label="{{ $picker['label'] }}" data-fx-picker-menu>
                                    @foreach ($currencies as $code)
                                        <li>
                                            <button type="button" role="option" class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left text-sm transition hover:bg-white/[0.06]" data-fx-picker-option="{{ $code }}" aria-selected="{{ $code === $picker['selected'] ? 'true' : 'false' }}">
                                                <span data-fx-option-flag><x-currency-flag :code="$code" size="size-6" /></span>
                                                <span class="font-bold text-white">{{ $code }}</span>
                                                <span class="truncate text-xs text-[#64748B]">{{ $names[$code] }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endforeach

                <dl class="mt-5 space-y-2 rounded-2xl bg-white/[0.03] px-4 py-3 text-xs">
                    <div class="flex justify-between gap-4">
                        <dt class="text-[#64748B]">Exchange rate</dt>
                        <dd class="font-semibold text-white tabular-nums" data-fx-rate-line>—</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[#64748B]">Inverse</dt>
                        <dd class="font-semibold text-silver/80 tabular-nums" data-fx-inverse-line>—</dd>
                    </div>
                </dl>

                <a href="{{ route('register') }}" class="mt-6 flex h-12 items-center justify-center rounded-xl bg-[#00E599] text-sm font-bold text-[#050B09] transition hover:bg-[#10B981]">Open an account to send</a>
                <p class="mt-3 text-[11px] leading-relaxed text-silver/40">Rates shown are mid-market and for information only. The rate applied to a transfer is confirmed before you send.</p>
            </div>
        </div>
    </div>

    <script type="application/json" data-fx-initial>@json($fx)</script>
</section>
