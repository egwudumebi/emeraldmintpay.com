@php
    $methods = [
        ['ACH transfers', 'Direct deposits and local payments', 'M3 10.5 12 4l9 6.5M5 10.5V19h14v-8.5M9 19v-5h6v5'],
        ['Domestic wires', 'Bank-to-bank within the US', 'M13 3 4 14h7l-1 7 9-11h-7l1-7Z'],
        ['International wires', 'Send abroad via SWIFT', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0c2.5-2.4 3.8-5.4 3.8-9S14.5 5.4 12 3m0 18c-2.5-2.4-3.8-5.4-3.8-9S9.5 5.4 12 3M3.5 9h17M3.5 15h17'],
        ['Debit card', 'Spend online and in store', 'M3 7.5A1.5 1.5 0 0 1 4.5 6h15A1.5 1.5 0 0 1 21 7.5v9a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 16.5v-9ZM3 10h18M7 15h3'],
    ];

    $assurances = [
        ['Identity-verified customers', 'M12 3 5 6v6c0 4.2 2.8 7.2 7 9 4.2-1.8 7-4.8 7-9V6l-7-3Zm-3 9 2 2 4-4'],
        ['PIN-approved transfers', 'M8 11V8a4 4 0 1 1 8 0v3M6.5 11h11a1.5 1.5 0 0 1 1.5 1.5v6A1.5 1.5 0 0 1 17.5 20h-11A1.5 1.5 0 0 1 5 18.5v-6A1.5 1.5 0 0 1 6.5 11Z'],
        ['Encrypted documents', 'M7 3.75h7.5L19 8.25V20.25H7a1.5 1.5 0 0 1-1.5-1.5V5.25A1.5 1.5 0 0 1 7 3.75ZM14 3.75v4.5h5M10 14.5l1.5 1.5 3-3'],
    ];
@endphp

<section class="bg-[#050B09] py-14" aria-labelledby="capabilities-heading">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <h2 id="capabilities-heading" class="text-center text-[11px] font-semibold tracking-[0.22em] text-[#64748B] uppercase">Send and receive by</h2>

        <ul class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($methods as [$title, $body, $icon])
                <li class="flex items-center gap-4 rounded-2xl border border-white/[0.07] bg-[#0B1512] px-5 py-4 transition hover:border-[#10B981]/30">
                    <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-[#10B981]/25 bg-[#10B981]/10 text-[#34D399]">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                        </svg>
                    </span>
                    <span>
                        <span class="block text-sm font-bold text-white">{{ $title }}</span>
                        <span class="block text-xs text-[#64748B]">{{ $body }}</span>
                    </span>
                </li>
            @endforeach
        </ul>

        <ul class="mt-6 flex flex-wrap items-center justify-center gap-3" aria-label="How we protect your account">
            @foreach ($assurances as [$label, $icon])
                <li class="inline-flex items-center gap-2 rounded-full border border-white/[0.08] bg-white/[0.03] px-4 py-2 text-xs font-semibold text-silver/80">
                    <svg class="size-4 text-[#34D399]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                    </svg>
                    {{ $label }}
                </li>
            @endforeach
        </ul>
    </div>
</section>
