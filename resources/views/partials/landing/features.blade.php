@php
    $features = [
        [
            'title' => 'Your own account details',
            'body' => 'Every approved account gets personal details for receiving money: account number, ACH routing and wire instructions, ready to share with your employer or clients.',
            'icon' => 'M3 10.5 12 4l9 6.5M5 10.5V19h14v-8.5M9 19v-5h6v5',
            'link' => ['Personal banking', route('banking')],
        ],
        [
            'title' => 'Local & international transfers',
            'body' => 'Pay anyone by ACH or wire. Save beneficiaries, approve large payments with a PIN, and track every transfer from sent to arrived.',
            'icon' => 'M7 7h11M15 4l3 3-3 3M17 17H6m3 3-3-3 3-3',
            'link' => ['See fees', route('legal.fees')],
        ],
        [
            'title' => 'Multi-currency balances',
            'body' => 'Hold and convert major currencies at live mid-market rates, with the fee shown upfront before you confirm.',
            'icon' => 'M12 3v18M16.5 7.5C16 6 14.3 5 12 5 9.2 5 7.5 6.4 7.5 8.3c0 4.4 9 2.4 9 7 0 2-1.9 3.7-4.5 3.7-2.5 0-4.3-1.1-4.8-2.8',
            'link' => ['Live rates', '#rates'],
        ],
        [
            'title' => 'Debit cards',
            'body' => 'Spend online and in store. Freeze a card in a tap, set limits, and see each purchase the moment it happens.',
            'icon' => 'M3 7.5A1.5 1.5 0 0 1 4.5 6h15A1.5 1.5 0 0 1 21 7.5v9a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 16.5v-9ZM3 10h18M7 15h3',
            'link' => ['Cards', route('cards')],
        ],
    ];

    $steps = [
        ['Sign up', 'Tell us who you are: your name, address and a photo of your passport or national ID.'],
        ['Get verified', 'Our team reviews your identity and approves your account.'],
        ['Receive your details', 'Once approved, your account details appear in your dashboard, ready to receive money.'],
    ];
@endphp

<section class="bg-obsidian py-24" aria-labelledby="features-heading">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-semibold tracking-[0.22em] text-mint uppercase">One account</p>
            <h2 id="features-heading" class="mt-3 font-display text-5xl tracking-wide text-white uppercase sm:text-6xl">Everything your money needs.</h2>
            <p class="mt-4 text-base leading-relaxed text-silver/70">Get paid, pay people, and move between currencies without juggling apps.</p>
        </div>

        <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($features as $feature)
                <article class="flex flex-col rounded-3xl border border-white/10 bg-white/[0.04] p-7 transition hover:border-mint/40 hover:bg-white/[0.06]">
                    <span class="inline-flex size-12 items-center justify-center rounded-2xl border border-mint/30 bg-mint/10 text-mint">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}" />
                        </svg>
                    </span>
                    <h3 class="mt-6 text-lg font-semibold tracking-tight text-white">{{ $feature['title'] }}</h3>
                    <p class="mt-3 flex-1 text-sm leading-relaxed text-silver/70">{{ $feature['body'] }}</p>
                    <a href="{{ $feature['link'][1] }}" class="mt-5 inline-flex text-sm font-semibold text-mint hover:text-neon">{{ $feature['link'][0] }} →</a>
                </article>
            @endforeach
        </div>

        <div class="mt-24 grid gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] lg:items-center">
            <div>
                <p class="text-xs font-semibold tracking-[0.22em] text-mint uppercase">How it works</p>
                <h2 class="mt-3 font-display text-5xl tracking-wide text-white uppercase sm:text-6xl">Open an account in minutes.</h2>
            </div>
            <ol class="grid gap-5 sm:grid-cols-3">
                @foreach ($steps as $index => [$title, $body])
                    <li class="rounded-3xl border border-white/10 bg-white/[0.03] p-6">
                        <span class="font-display text-5xl text-mint">0{{ $index + 1 }}</span>
                        <h3 class="mt-3 text-base font-semibold text-white">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-silver/65">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
