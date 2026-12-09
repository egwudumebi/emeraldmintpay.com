@php
    $partners = [
        ['name' => 'Northline', 'mark' => 'hex'],
        ['name' => 'Helio Rails', 'mark' => 'orbit'],
        ['name' => 'Alder', 'mark' => 'diamond'],
        ['name' => 'Vanta Ledger', 'mark' => 'bars'],
        ['name' => 'Sable', 'mark' => 'node'],
        ['name' => 'Harbor Node', 'mark' => 'wave'],
        ['name' => 'Lumen', 'mark' => 'rings'],
        ['name' => 'Meridian', 'mark' => 'shield'],
    ];
@endphp

<section id="partners" class="border-y border-white/10 bg-obsidian py-8" aria-label="Collaborators and sponsors">
    <p class="text-center text-[11px] font-semibold tracking-[0.22em] text-silver/45 uppercase">Collaborators &amp; sponsors</p>
    <div class="partner-marquee mt-6 overflow-hidden">
        <div class="partner-track">
            @foreach ([false, true] as $hidden)
                <ul class="flex shrink-0 items-center gap-14 pr-14" @if ($hidden) aria-hidden="true" @endif>
                    @foreach (range(0, 1) as $repeat)
                        @foreach ($partners as $partner)
                        <li class="flex shrink-0 items-center gap-3 text-sm font-semibold tracking-wide text-silver/75">
                            <span class="inline-flex size-9 items-center justify-center rounded-full border border-mint/25 bg-mint/10 text-mint">
                                @switch($partner['mark'])
                                    @case('hex')
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M8 3.5h8L20 8.5v7L16 20.5H8L4 15.5v-7L8 3.5Z" /></svg>
                                        @break
                                    @case('orbit')
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="3" /><ellipse cx="12" cy="12" rx="9" ry="4" transform="rotate(-25 12 12)" /></svg>
                                        @break
                                    @case('diamond')
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 9.5 8 4h8l5 5.5L12 21 3 9.5Z" /></svg>
                                        @break
                                    @case('bars')
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" d="M5 19V11M12 19V5M19 19v-6" /></svg>
                                        @break
                                    @case('node')
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="6" cy="12" r="2" /><circle cx="18" cy="7" r="2" /><circle cx="18" cy="17" r="2" /><path d="M8 12h8M8 11l8-3M8 13l8 3" /></svg>
                                        @break
                                    @case('wave')
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" d="M3 14c2-4 4-4 6 0s4 4 6 0 4-4 6 0" /></svg>
                                        @break
                                    @case('rings')
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="3" /><circle cx="12" cy="12" r="7" /></svg>
                                        @break
                                    @default
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 3 5 6v6c0 4 2.6 6.8 7 8 4.4-1.2 7-4 7-8V6l-7-3Z" /></svg>
                                @endswitch
                            </span>
                            {{ $partner['name'] }}
                        </li>
                        @endforeach
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
</section>
