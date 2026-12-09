<section id="conversions" class="border-t border-white/10 bg-obsidian py-24" aria-labelledby="matrix-heading">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold tracking-[0.22em] text-mint uppercase">Crypto matrix</p>
                <h2 id="matrix-heading" class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">Spot conversions against the dollar.</h2>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-silver/70">Live USD pairs for Bitcoin, Ethereum, and stablecoins with instant treasury settlement.</p>
            </div>
            <a href="{{ route('convert') }}" class="inline-flex w-fit items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm font-medium text-silver transition hover:border-mint/40 hover:text-white">
                <span class="size-2 rounded-full bg-mint shadow-[0_0_12px_rgba(0,255,171,0.9)]"></span>
                Open the conversion desk
            </a>
        </div>

        <div class="mt-10 overflow-hidden rounded-3xl border border-white/10 bg-white/[0.03] shadow-[0_0_48px_rgba(0,255,171,0.07)]">
            <div class="hidden grid-cols-[minmax(0,1.5fr)_8rem_9rem_6.5rem_auto] items-center gap-4 border-b border-white/10 px-6 py-3 text-[11px] font-semibold tracking-[0.16em] text-silver/45 uppercase lg:grid">
                <p>Asset</p>
                <p>Pair</p>
                <p>USD value</p>
                <p>24h</p>
                <p class="text-right">Action</p>
            </div>

            <ul class="divide-y divide-white/10">
                @foreach ($markets as $market)
                    <li class="flex flex-col gap-4 px-5 py-5 lg:grid lg:grid-cols-[minmax(0,1.5fr)_8rem_9rem_6.5rem_auto] lg:items-center lg:px-6">
                        <div class="flex items-center gap-3">
                            @switch($market['symbol'])
                                @case('BTC')
                                    <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl bg-amber-400 text-base font-bold text-black">₿</span>
                                    @break
                                @case('ETH')
                                    <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-400 text-white">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2 5 12.2 12 16l7-3.8L12 2Zm0 15.2L5.2 13.4 12 22l6.8-8.6L12 17.2Z" /></svg>
                                    </span>
                                    @break
                                @default
                                    <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-500 text-sm font-bold text-white">$</span>
                            @endswitch
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-white">{{ $market['symbol'] }}</p>
                                <p class="mt-0.5 text-xs text-silver/55">{{ $market['name'] }} <span class="lg:hidden">· {{ $market['pair'] }}</span></p>
                            </div>
                        </div>

                        <p class="hidden text-sm text-silver/75 lg:block">{{ $market['pair'] }}</p>

                        <div class="flex items-center justify-between gap-4 lg:contents">
                            <p class="text-base font-semibold tracking-tight text-white">{{ $market['price'] }}</p>
                            <p class="inline-flex w-fit items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $market['positive'] ? 'bg-mint/10 text-mint' : 'bg-red-400/10 text-red-300' }}">
                                {{ $market['change'] }}
                            </p>
                            <a href="{{ route('convert') }}" class="inline-flex items-center justify-center rounded-full bg-mint px-4 py-2 text-xs font-semibold text-obsidian transition hover:bg-neon">
                                Convert
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="flex flex-col gap-3 border-t border-white/10 px-5 py-4 text-xs text-silver/50 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>Illustrative book. Nothing here is a live executable quote.</p>
                <a href="{{ route('convert') }}" class="font-semibold text-mint hover:text-neon">View all markets</a>
            </div>
        </div>
    </div>
</section>
