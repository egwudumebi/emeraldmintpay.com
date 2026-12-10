@php
    $names = \App\Services\CurrencyRateBoard::NAMES;
@endphp

<section class="relative border-y border-white/[0.06] bg-[#050B09] py-7" aria-label="Supported currencies">
    <div class="mx-auto flex max-w-7xl items-center gap-8 px-6 lg:px-8">
        <p class="hidden shrink-0 text-[11px] font-semibold tracking-[0.22em] text-[#64748B] uppercase md:block">
            {{ count($names) }} currencies<br>supported
        </p>
        <div class="partner-marquee relative min-w-0 flex-1 overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]">
            <div class="partner-track">
                @foreach ([false, true] as $duplicate)
                    <ul class="flex shrink-0 items-center gap-10 pr-10" @if ($duplicate) aria-hidden="true" @endif>
                        @foreach ($names as $code => $name)
                            <li class="flex shrink-0 items-center gap-3">
                                <x-currency-flag :code="$code" size="size-8" />
                                <span class="leading-tight">
                                    <span class="block text-sm font-bold text-white">{{ $code }}</span>
                                    <span class="block text-[11px] text-[#64748B]">{{ $name }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </div>
</section>
