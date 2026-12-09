@php
    $arrow = '<svg class="size-4 transition group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-3.22-3.22a.75.75 0 1 1 1.06-1.06l4.5 4.5a.75.75 0 0 1 0 1.06l-4.5 4.5a.75.75 0 1 1-1.06-1.06l3.22-3.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" /></svg>';
    $card = 'group relative flex flex-col overflow-hidden rounded-3xl border border-white/[0.07] bg-[#0B1512] transition duration-300 hover:-translate-y-1 hover:border-[#10B981]/30 hover:shadow-[0_30px_60px_-30px_rgba(16,185,129,0.35)]';
    $stage = 'relative overflow-hidden border-b border-white/[0.05] bg-[radial-gradient(ellipse_at_top,rgba(16,185,129,0.12),transparent_70%)]';
@endphp

<section class="bg-obsidian py-24" aria-labelledby="features-heading">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="max-w-2xl" data-reveal>
            <p class="text-xs font-semibold tracking-[0.22em] text-[#10B981] uppercase">One account</p>
            <h2 id="features-heading" class="mt-3 font-display text-5xl tracking-wide text-white uppercase sm:text-6xl">Everything your money needs.</h2>
            <p class="mt-4 text-base leading-relaxed text-silver/70">Get paid, pay people, and move between currencies without juggling apps.</p>
        </div>

        <div class="mt-14 grid gap-5 lg:grid-cols-3">
            {{-- Account details --}}
            <article class="{{ $card }} lg:col-span-2" data-reveal>
                <div class="{{ $stage }} flex h-72 items-center justify-center px-6" aria-hidden="true">
                    <div class="feature-float w-full max-w-sm rounded-2xl border border-[#10B981]/20 bg-[#050B09]/90 p-5 shadow-[0_24px_48px_-12px_rgba(0,0,0,0.8)]">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <x-currency-flag code="USD" size="size-7" />
                                <div>
                                    <p class="text-xs font-bold text-white">USD account</p>
                                    <p class="text-[10px] text-[#64748B]">Checking · Receiving details</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-[#10B981]/15 px-2 py-0.5 text-[10px] font-bold text-[#34D399]">Active</span>
                        </div>
                        <dl class="mt-4 space-y-2.5 text-[11px]">
                            @foreach (['Account holder' => 'Your name', 'Account number' => '•••• •••• 2048', 'ACH routing' => '•••• ••••', 'SWIFT / BIC' => '•••• ••••'] as $label => $value)
                                <div class="feature-row flex items-center justify-between rounded-lg bg-white/[0.03] px-3 py-2" style="animation-delay: {{ $loop->index * 0.6 }}s">
                                    <dt class="text-[#64748B]">{{ $label }}</dt>
                                    <dd class="flex items-center gap-2 font-mono text-white/85">
                                        {{ $value }}
                                        <svg class="size-3.5 text-[#34D399]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="8" y="8" width="12" height="12" rx="2" /><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" /></svg>
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                    <div class="feature-ping absolute top-10 right-[12%] hidden rounded-xl border border-[#10B981]/25 bg-[#0B1512] px-3 py-2 text-[11px] font-semibold text-[#34D399] shadow-lg sm:block">
                        + $4,200.00 received
                    </div>
                </div>
                <div class="flex flex-1 flex-col p-7">
                    <h3 class="text-lg font-semibold tracking-tight text-white">Your own account details</h3>
                    <p class="mt-2 max-w-xl flex-1 text-sm leading-relaxed text-silver/65">Every approved account gets personal details for receiving money: account number, ACH routing and wire instructions, ready to share with your employer or clients.</p>
                    <a href="{{ route('banking') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-[#34D399] hover:text-[#00E599]">Personal banking {!! $arrow !!}</a>
                </div>
            </article>

            {{-- Transfers --}}
            <article class="{{ $card }}" data-reveal style="--reveal-delay: 120ms">
                <div class="{{ $stage }} flex h-72 items-center" aria-hidden="true">
                    <div class="relative mx-auto h-64 w-[320px]">
                    <svg class="absolute inset-0 size-full" viewBox="0 0 320 256">
                        <path id="transfer-route" d="M70 150 C 120 60, 200 60, 250 150" fill="none" stroke="#10B981" stroke-opacity="0.35" stroke-width="2" stroke-dasharray="4 6" class="feature-dash" />
                        <circle r="5" fill="#00E599">
                            <animateMotion dur="2.6s" repeatCount="indefinite" rotate="auto" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                <mpath href="#transfer-route" />
                            </animateMotion>
                        </circle>
                        <circle r="12" fill="#00E599" opacity="0.15">
                            <animateMotion dur="2.6s" repeatCount="indefinite">
                                <mpath href="#transfer-route" />
                            </animateMotion>
                        </circle>
                    </svg>
                    <div class="absolute top-[128px] left-[48px] flex flex-col items-center gap-1.5">
                        <x-currency-flag code="USD" size="size-11" class="ring-4 ring-[#0B1512]" />
                        <span class="text-[10px] font-bold text-white/70">$1,000</span>
                    </div>
                    <div class="absolute top-[128px] right-[48px] flex flex-col items-center gap-1.5">
                        <x-currency-flag code="GBP" size="size-11" class="feature-pulse-ring ring-4 ring-[#0B1512]" />
                        <span class="text-[10px] font-bold text-white/70">£786</span>
                    </div>
                    </div>
                    <div class="absolute inset-x-6 bottom-5">
                        <div class="flex justify-between text-[10px] font-semibold text-[#64748B]">
                            <span>Sent</span><span>Processing</span><span class="text-[#34D399]">Arrived</span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-white/[0.06]">
                            <div class="feature-progress h-full rounded-full bg-gradient-to-r from-[#059669] to-[#00E599]"></div>
                        </div>
                    </div>
                </div>
                <div class="flex flex-1 flex-col p-7">
                    <h3 class="text-lg font-semibold tracking-tight text-white">Local &amp; international transfers</h3>
                    <p class="mt-2 flex-1 text-sm leading-relaxed text-silver/65">Pay anyone by ACH or wire. Save beneficiaries, approve large payments with a PIN, and track every transfer from sent to arrived.</p>
                    <a href="{{ route('legal.fees') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-[#34D399] hover:text-[#00E599]">See fees {!! $arrow !!}</a>
                </div>
            </article>

            {{-- Multi-currency --}}
            <article class="{{ $card }}" data-reveal>
                <div class="{{ $stage }} flex h-72 items-center justify-center gap-6 px-6" aria-hidden="true">
                    <div class="relative size-32 shrink-0">
                        <svg class="size-full -rotate-90" viewBox="0 0 42 42">
                            <circle cx="21" cy="21" r="15.9" fill="none" stroke="rgba(255,255,255,0.06)" stroke-width="5" />
                            @foreach ([['#00E599', 45, 0], ['#059669', 30, 45], ['#34D399', 15, 75], ['#1E293B', 10, 90]] as [$color, $share, $offset])
                                <circle cx="21" cy="21" r="15.9" fill="none" stroke="{{ $color }}" stroke-width="5" stroke-dasharray="{{ $share }} {{ 100 - $share }}" stroke-dashoffset="{{ -$offset }}" pathLength="100" class="feature-arc" style="animation-delay: {{ $loop->index * 0.15 }}s" />
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-[10px] text-[#64748B]">Total</span>
                            <span class="text-sm font-bold text-white">$24.6k</span>
                        </div>
                    </div>
                    <ul class="space-y-2">
                        @foreach ([['USD', '$11,070', '#00E599'], ['EUR', '€6,800', '#059669'], ['GBP', '£2,900', '#34D399'], ['NGN', '₦3.8M', '#1E293B']] as [$code, $amount, $color])
                            <li class="feature-chip flex items-center gap-2 rounded-full bg-white/[0.04] py-1 pr-3 pl-1" style="animation-delay: {{ $loop->index * 0.12 }}s">
                                <x-currency-flag :code="$code" size="size-5" />
                                <span class="text-[11px] font-bold text-white">{{ $amount }}</span>
                                <span class="size-1.5 rounded-full" style="background: {{ $color }}"></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="flex flex-1 flex-col p-7">
                    <h3 class="text-lg font-semibold tracking-tight text-white">Multi-currency balances</h3>
                    <p class="mt-2 flex-1 text-sm leading-relaxed text-silver/65">Hold and convert major currencies at live mid-market rates, with the fee shown upfront before you confirm.</p>
                    <a href="#rates" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-[#34D399] hover:text-[#00E599]">Live rates {!! $arrow !!}</a>
                </div>
            </article>

            {{-- Debit card --}}
            <article class="{{ $card }} lg:col-span-2" data-reveal style="--reveal-delay: 120ms">
                <div class="{{ $stage }} flex h-72 items-center justify-center gap-8 px-6" aria-hidden="true">
                    <div class="feature-card-tilt relative aspect-[1.586] w-64 shrink-0 overflow-hidden rounded-2xl border border-[#10B981]/25 bg-gradient-to-br from-[#065F46] via-[#0B1512] to-[#050B09] p-5 shadow-[0_30px_50px_-15px_rgba(0,0,0,0.9)]">
                        <div class="feature-shine pointer-events-none absolute inset-0"></div>
                        <div class="relative flex h-full flex-col justify-between">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold text-white">Emerald Mint</span>
                                <svg class="size-5 text-white/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" d="M8.5 7.5a6 6 0 0 1 0 9M12 5a9.5 9.5 0 0 1 0 14M15.5 3a13 13 0 0 1 0 18" /></svg>
                            </div>
                            <div class="h-6 w-8 rounded-md bg-gradient-to-br from-slate-300/70 to-slate-500/70"></div>
                            <div class="flex items-end justify-between">
                                <p class="font-mono text-xs tracking-[0.18em] text-white/85">•••• 4821</p>
                                <span class="text-[10px] font-bold tracking-wider text-white/60">DEBIT</span>
                            </div>
                        </div>
                    </div>
                    <div class="hidden w-56 space-y-2.5 sm:block">
                        <div class="flex items-center justify-between rounded-xl bg-white/[0.04] px-3 py-2.5">
                            <span class="text-[11px] font-semibold text-white/80">Freeze card</span>
                            <span class="feature-toggle relative h-5 w-9 rounded-full bg-[#1E293B]"><span class="absolute top-0.5 left-0.5 size-4 rounded-full bg-white"></span></span>
                        </div>
                        @foreach ([['Coffee — Lisbon', '−€4.20'], ['Online — Books', '−$18.99'], ['Groceries', '−£32.10']] as [$merchant, $amount])
                            <div class="feature-chip flex items-center justify-between rounded-xl bg-white/[0.04] px-3 py-2" style="animation-delay: {{ $loop->index * 0.15 }}s">
                                <span class="flex items-center gap-2 text-[11px] text-white/75">
                                    <span class="size-1.5 rounded-full bg-[#34D399]"></span>{{ $merchant }}
                                </span>
                                <span class="text-[11px] font-bold text-white">{{ $amount }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="flex flex-1 flex-col p-7">
                    <h3 class="text-lg font-semibold tracking-tight text-white">Debit cards</h3>
                    <p class="mt-2 max-w-xl flex-1 text-sm leading-relaxed text-silver/65">Spend online and in store. Freeze a card in a tap, set limits, and see each purchase the moment it happens.</p>
                    <a href="{{ route('cards') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-[#34D399] hover:text-[#00E599]">Cards {!! $arrow !!}</a>
                </div>
            </article>
        </div>

        {{-- How it works --}}
        <div class="mt-28" data-reveal>
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-xs font-semibold tracking-[0.22em] text-[#10B981] uppercase">How it works</p>
                    <h2 class="mt-3 font-display text-5xl tracking-wide text-white uppercase sm:text-6xl">Open an account in minutes.</h2>
                </div>
                <a href="{{ route('register') }}" class="group inline-flex w-fit items-center gap-1.5 rounded-xl border border-white/15 px-5 py-3 text-sm font-bold text-white transition hover:border-[#10B981] hover:text-[#34D399]">Start now {!! $arrow !!}</a>
            </div>

            <ol class="relative mt-12 grid gap-5 md:grid-cols-3">

                {{-- 01 Sign up --}}
                <li class="relative rounded-3xl border border-white/[0.07] bg-[#0B1512] p-6" data-reveal>
                    <div class="relative mx-auto mb-4 flex h-32 w-full items-center justify-center" aria-hidden="true">
                        <div class="w-40 rounded-xl border border-white/10 bg-[#050B09] p-3 shadow-xl">
                            @foreach ([70, 90, 55] as $width)
                                <div class="mb-2 h-2 rounded-full bg-white/[0.07]"><div class="feature-type h-full rounded-full bg-[#10B981]/50" style="--type-width: {{ $width }}%; animation-delay: {{ $loop->index * 0.5 }}s"></div></div>
                            @endforeach
                            <div class="mt-3 flex items-center gap-2 rounded-lg border border-dashed border-[#10B981]/40 px-2 py-1.5">
                                <svg class="size-4 text-[#34D399]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="3" width="16" height="18" rx="2" /><circle cx="12" cy="10" r="3" /><path d="M8 17h8" /></svg>
                                <span class="text-[9px] font-semibold text-white/60">passport.jpg</span>
                            </div>
                        </div>
                    </div>
                    <span class="font-display text-4xl text-[#00E599]">01</span>
                    <h3 class="mt-1 text-base font-semibold text-white">Sign up</h3>
                    <p class="mt-2 text-sm leading-relaxed text-silver/60">Tell us who you are: your name, address and a photo of your passport or national ID.</p>
                </li>

                {{-- 02 Get verified --}}
                <li class="relative rounded-3xl border border-white/[0.07] bg-[#0B1512] p-6" data-reveal style="--reveal-delay: 150ms">
                    <div class="relative mx-auto mb-4 flex h-32 w-full items-center justify-center" aria-hidden="true">
                        <div class="relative h-24 w-36 overflow-hidden rounded-xl border border-white/10 bg-[#050B09] p-3 shadow-xl">
                            <div class="flex gap-2.5">
                                <div class="flex size-12 items-center justify-center rounded-lg bg-white/[0.06]">
                                    <svg class="size-7 text-white/40" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="8" r="4" /><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" /></svg>
                                </div>
                                <div class="flex-1 space-y-1.5 pt-1">
                                    <div class="h-1.5 w-full rounded-full bg-white/10"></div>
                                    <div class="h-1.5 w-3/4 rounded-full bg-white/10"></div>
                                    <div class="h-1.5 w-1/2 rounded-full bg-white/10"></div>
                                </div>
                            </div>
                            <p class="mt-3 font-mono text-[7px] leading-tight tracking-wider text-white/25">P&lt;NGAOKAFOR&lt;&lt;ADA&lt;&lt;&lt;&lt;<br>A12345678&lt;9NGA9004021</p>
                            <div class="feature-scan absolute inset-x-0 h-8 bg-gradient-to-b from-transparent via-[#00E599]/30 to-transparent"></div>
                        </div>
                        <span class="feature-badge absolute right-[22%] bottom-1 flex size-8 items-center justify-center rounded-full bg-[#10B981] text-[#050B09] shadow-[0_0_20px_rgba(16,185,129,0.6)]">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7.5" /></svg>
                        </span>
                    </div>
                    <span class="font-display text-4xl text-[#00E599]">02</span>
                    <h3 class="mt-1 text-base font-semibold text-white">Get verified</h3>
                    <p class="mt-2 text-sm leading-relaxed text-silver/60">Our team reviews your identity and approves your account.</p>
                </li>

                {{-- 03 Receive details --}}
                <li class="relative rounded-3xl border border-white/[0.07] bg-[#0B1512] p-6" data-reveal style="--reveal-delay: 300ms">
                    <div class="relative mx-auto mb-4 flex h-32 w-full items-center justify-center" aria-hidden="true">
                        <div class="feature-float w-40 rounded-xl border border-[#10B981]/25 bg-[#050B09] p-3 shadow-xl">
                            <div class="flex items-center gap-2">
                                <x-currency-flag code="USD" size="size-5" />
                                <span class="text-[10px] font-bold text-white">Account ready</span>
                            </div>
                            @foreach (['Account', 'Routing', 'SWIFT'] as $label)
                                <div class="mt-2 flex items-center justify-between text-[9px]">
                                    <span class="text-[#64748B]">{{ $label }}</span>
                                    <span class="feature-reveal-dots font-mono text-white/70" style="animation-delay: {{ $loop->index * 0.4 }}s">•••• ••••</span>
                                </div>
                            @endforeach
                        </div>
                        <span class="feature-confetti absolute top-2 right-[24%] size-1.5 rounded-full bg-[#00E599]"></span>
                        <span class="feature-confetti absolute top-6 left-[22%] size-1 rounded-full bg-[#34D399]" style="animation-delay: .4s"></span>
                        <span class="feature-confetti absolute bottom-3 right-[20%] size-1 rounded-full bg-white/60" style="animation-delay: .8s"></span>
                    </div>
                    <span class="font-display text-4xl text-[#00E599]">03</span>
                    <h3 class="mt-1 text-base font-semibold text-white">Receive your details</h3>
                    <p class="mt-2 text-sm leading-relaxed text-silver/60">Once approved, your account details appear in your dashboard, ready to receive money.</p>
                </li>
            </ol>
        </div>
    </div>
</section>
