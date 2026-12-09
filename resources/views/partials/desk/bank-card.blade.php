@php
    $network = strtolower((string) ($network ?? 'visa'));
    $isMastercard = $network === 'mastercard';
    $last4 = $last4 ?? substr(preg_replace('/\D/', '', (string) ($mask ?? '8840')), -4) ?: '8840';
    $maskedPan = $mask ?? ('•••• •••• •••• '.$last4);
    $binPrefix = $isMastercard ? '5412 75' : '4532 89';
    $midDigits = str_pad((string) ((crc32((string) ($label ?? 'CARD').$last4) % 900000) + 100000), 6, '0', STR_PAD_LEFT);
    $fullPan = $binPrefix.substr($midDigits, 0, 2).' '.substr($midDigits, 2, 4).' '.$last4;
    $expiry = $expiry ?? ($isMastercard ? '11/29' : '08/29');
    $cvv = $cvv ?? str_pad((string) ((crc32($last4.($label ?? '')) % 899) + 100), 3, '0', STR_PAD_LEFT);
    $cardLabel = $label ?? 'OPERATING TREASURY';
    $cardStatus = $status ?? 'Active';
    $cardSubtitle = $subtitle ?? 'Remaining ceiling';
    $cardAmount = $amount ?? '$25,000.00 USD';
    $uid = 'card-'.substr(md5(($label ?? '').$last4.$network.uniqid()), 0, 8);
@endphp

<div class="w-full max-w-[22rem]" data-card-widget>
    <div
        class="group relative aspect-[1.586/1] w-full cursor-pointer select-none [perspective:1100px]"
        data-bank-card
        tabindex="0"
        role="button"
        aria-label="Flip {{ $cardLabel }} card"
    >
        <div
            class="relative size-full rounded-2xl shadow-lg transition-transform duration-500 [transform-style:preserve-3d]"
            data-card-inner
        >
            {{-- FRONT OF CARD --}}
            <div @class([
                'absolute inset-0 flex flex-col justify-between overflow-hidden rounded-2xl p-5 text-white ring-1 ring-white/15 [backface-visibility:hidden]',
                'bg-gradient-to-br from-[#071526] via-[#0d2745] to-[#0b4f41]' => ! $isMastercard,
                'bg-gradient-to-br from-[#121629] via-[#1e243d] to-[#2e1b30]' => $isMastercard,
            ])>
                @if (! $isMastercard)
                    <div class="pointer-events-none absolute -top-14 -right-10 size-44 rounded-full bg-desk-teal/25 blur-2xl" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-14 -left-10 size-40 rounded-full bg-emerald-400/15 blur-2xl" aria-hidden="true"></div>
                @else
                    <div class="pointer-events-none absolute -top-14 -right-10 size-44 rounded-full bg-[#F79E1B]/20 blur-2xl" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-14 -left-10 size-40 rounded-full bg-[#EB001B]/20 blur-2xl" aria-hidden="true"></div>
                @endif

                {{-- Top Header --}}
                <div class="relative flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex size-6 items-center justify-center rounded-lg bg-desk-teal/25 text-emerald-300 ring-1 ring-emerald-300/30">
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 2 3 7v10l9 5 9-5V7l-9-5Zm0 3.1 6 3.3-6 3.3-6-3.3 6-3.3Z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-[10px] font-extrabold tracking-[0.18em] text-white uppercase">Emerald Mint Bank</p>
                            <p class="text-[8px] font-medium tracking-[0.14em] text-white/55 uppercase">{{ $isMastercard ? 'World Elite Debit' : 'Visa Commercial Debit' }}</p>
                        </div>
                    </div>
                    <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[10px] font-semibold tracking-wide text-emerald-200">{{ $cardStatus }}</span>
                </div>

                {{-- Chip + Contactless +Masked Number --}}
                <div class="relative my-auto py-1">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <svg class="h-6 w-8 shrink-0 drop-shadow-xs" viewBox="0 0 36 28" fill="none" aria-hidden="true">
                                <rect x="0.5" y="0.5" width="35" height="27" rx="5.5" fill="url(#chip-{{ $uid }})" stroke="#FDE68A" stroke-opacity="0.55" />
                                <path d="M12 1v26M24 1v26M1 10h11M24 10h11M1 18h11M24 18h11" stroke="#92400E" stroke-opacity="0.35" stroke-width="1" />
                                <rect x="12" y="7" width="12" height="14" rx="2.5" stroke="#92400E" stroke-opacity="0.35" />
                                <defs>
                                    <linearGradient id="chip-{{ $uid }}" x1="0" y1="0" x2="36" y2="28" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#FDE68A" />
                                        <stop offset="0.5" stop-color="#F59E0B" />
                                        <stop offset="1" stop-color="#D97706" />
                                    </linearGradient>
                                </defs>
                            </svg>
                            <svg class="size-4 text-white/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" d="M8.5 14.5a4 4 0 0 0 0-5M11.5 16.5a7 7 0 0 0 0-9M14.5 18.5a10 10 0 0 0 0-13" />
                            </svg>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-white/8 px-2 py-0.5 text-[9px] font-medium text-white/65 transition group-hover:bg-white/15 group-hover:text-white">
                            <svg class="size-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 0 1 14-5.3M20 12a8 8 0 0 1-14 5.3m14-10.6v4h-4M6 17.3v-4h4" />
                            </svg>
                            Click to flip
                        </span>
                    </div>

                    <p
                        class="mt-3 font-mono text-[15px] font-bold tracking-[0.2em] text-white drop-shadow-2xs sm:text-base"
                        data-card-pan
                        data-masked="{{ $maskedPan }}"
                        data-full="{{ $fullPan }}"
                    >{{ $maskedPan }}</p>
                </div>

                {{-- Bottom Footer --}}
                <div class="relative flex items-end justify-between gap-2 border-t border-white/12 pt-2.5">
                    <div class="min-w-0">
                        <p class="text-[9px] font-medium tracking-wider text-white/50 uppercase">{{ $cardSubtitle }}</p>
                        <p class="truncate text-xs font-bold tracking-[0.08em] text-white uppercase">{{ $cardLabel }}</p>
                    </div>

                    <div class="shrink-0">
                        @if ($isMastercard)
                            <div class="flex flex-col items-end" aria-label="Mastercard">
                                <svg class="h-6 w-10" viewBox="0 0 48 30" fill="none" aria-hidden="true">
                                    <circle cx="18" cy="15" r="11" fill="#EB001B" />
                                    <circle cx="30" cy="15" r="11" fill="#F79E1B" />
                                    <path d="M24 6.2a11 11 0 0 0 0 17.6 11 11 0 0 0 0-17.6Z" fill="#FF5F00" />
                                </svg>
                                <span class="text-[7px] font-bold tracking-[0.14em] text-white/75 lowercase">mastercard</span>
                            </div>
                        @else
                            <div class="flex flex-col items-end" aria-label="Visa">
                                <svg class="h-4 w-12 text-white" viewBox="0 0 72 24" fill="currentColor" aria-hidden="true">
                                    <path d="M27.6 2.5 21.8 21.5h-4.7L13.3 6.3c-.2-.9-.4-1.2-1.1-1.6-1.1-.6-2.9-1.1-4.5-1.4l.1-.8h7.6c1 0 1.9.7 2.1 1.8l1.9 10.2 4.7-12h4.5Zm18.6 12.8c0-5-6.9-5.3-6.8-7.5 0-.7.7-1.4 2.1-1.6 1.4-.1 3 .2 4.3.8l.8-3.7A11.7 11.7 0 0 0 42.5 2c-4.3 0-7.4 2.3-7.4 5.6 0 2.4 2.2 3.8 3.9 4.6 1.7.8 2.3 1.4 2.3 2.1 0 1.1-1.4 1.6-2.7 1.7-2.2 0-3.5-.6-4.5-1.1l-.8 3.8c1 .5 2.9.9 4.9.9 4.6 0 7.6-2.2 7.6-5.8Zm11.4 6.2h4.1L58.1 2.5h-3.8c-.9 0-1.6.5-1.9 1.3L45.8 21.5h4.6l.9-2.5h5.6l.7 2.5Zm-4.9-6 2.3-6.4 1.3 6.4h-3.6ZM34.1 2.5l-3.6 19h-4.4l3.6-19h4.4Z" />
                                </svg>
                                <span class="mt-0.5 text-[7px] font-bold tracking-[0.18em] text-emerald-300 uppercase">Commercial</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- BACK OF CARD (180deg Y-rotation) --}}
            <div @class([
                'absolute inset-0 flex flex-col justify-between overflow-hidden rounded-2xl text-white ring-1 ring-white/15 [backface-visibility:hidden] [transform:rotateY(180deg)]',
                'bg-gradient-to-br from-[#06101e] via-[#0b213a] to-[#083a30]' => ! $isMastercard,
                'bg-gradient-to-br from-[#0e1120] via-[#171c30] to-[#231426]' => $isMastercard,
            ])>
                {{-- Magnetic Stripe --}}
                <div class="mt-3.5 h-8 w-full bg-slate-950/90"></div>

                {{-- Middle Security & Details Panel --}}
                <div class="px-5">
                    <div class="flex items-center justify-between gap-2 rounded-lg bg-white/10 px-3 py-1.5 backdrop-blur-xs">
                        <div class="min-w-0">
                            <p class="text-[8px] font-semibold tracking-wider text-white/50 uppercase">Card number</p>
                            <p
                                class="truncate font-mono text-xs font-bold tracking-[0.14em] text-white"
                                data-card-back-pan
                                data-masked="{{ $maskedPan }}"
                                data-full="{{ $fullPan }}"
                            >{{ $maskedPan }}</p>
                        </div>
                        <button
                            type="button"
                            data-card-copy="{{ $fullPan }}"
                            class="shrink-0 rounded-md bg-white/15 px-2 py-1 text-[10px] font-bold text-emerald-300 transition hover:bg-desk-teal hover:text-white"
                        >Copy</button>
                    </div>

                    <div class="mt-2.5 grid grid-cols-3 gap-2 text-xs">
                        <div class="rounded-lg bg-black/25 px-2.5 py-1.5">
                            <p class="text-[8px] font-semibold tracking-wider text-white/45 uppercase">Valid thru</p>
                            <p
                                class="mt-0.5 font-mono text-xs font-bold text-white"
                                data-card-exp
                                data-masked="••/••"
                                data-full="{{ $expiry }}"
                            >••/••</p>
                        </div>
                        <div class="rounded-lg bg-black/25 px-2.5 py-1.5">
                            <p class="text-[8px] font-semibold tracking-wider text-white/45 uppercase">CVV</p>
                            <p
                                class="mt-0.5 font-mono text-xs font-bold text-emerald-300"
                                data-card-cvv
                                data-masked="•••"
                                data-full="{{ $cvv }}"
                            >•••</p>
                        </div>
                        <div class="rounded-lg bg-black/25 px-2.5 py-1.5">
                            <p class="text-[8px] font-semibold tracking-wider text-white/45 uppercase">Status</p>
                            <p class="mt-0.5 truncate text-xs font-bold text-white">{{ $cardStatus }}</p>
                        </div>
                    </div>
                </div>

                {{-- Back Footer --}}
                <div class="flex items-center justify-between border-t border-white/10 px-5 py-2.5 text-[10px] text-white/60">
                    <span class="truncate font-semibold text-emerald-300">{{ $cardAmount }}</span>
                    <span class="shrink-0">Tap to flip back ↺</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Standard Card Controls Bar (Flip + Reveal Sensitive Details) --}}
    <div class="mt-2.5 flex items-center justify-between gap-2 px-1">
        <button
            type="button"
            data-card-flip-btn
            class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-semibold text-slate-600 shadow-2xs transition hover:border-desk-teal hover:text-desk-teal"
        >
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 0 1 14-5.3M20 12a8 8 0 0 1-14 5.3m14-10.6v4h-4M6 17.3v-4h4" />
            </svg>
            <span data-flip-label>Flip card</span>
        </button>

        <button
            type="button"
            data-card-reveal-btn
            aria-pressed="false"
            class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-semibold text-slate-600 shadow-2xs transition hover:border-desk-teal hover:text-desk-teal"
        >
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
            <span data-reveal-label>Show details</span>
        </button>
    </div>
</div>
