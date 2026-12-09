@props([
    'code',
    'size' => 'size-7',
])

@php
    $code = strtoupper($code);

    /**
     * Five-point star polygon centred on ($cx, $cy).
     */
    $star = function (float $cx, float $cy, float $outer): string {
        $points = [];

        for ($i = 0; $i < 10; $i++) {
            $radius = $i % 2 === 0 ? $outer : $outer * 0.4;
            $angle = deg2rad(-90 + $i * 36);
            $points[] = round($cx + $radius * cos($angle), 2).','.round($cy + $radius * sin($angle), 2);
        }

        return implode(' ', $points);
    };

    $ring = function (float $cx, float $cy, float $radius, int $count, float $dot): array {
        $dots = [];

        for ($i = 0; $i < $count; $i++) {
            $angle = deg2rad($i * (360 / $count));
            $dots[] = [round($cx + $radius * cos($angle), 2), round($cy + $radius * sin($angle), 2), $dot];
        }

        return $dots;
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex shrink-0 overflow-hidden rounded-full ring-1 ring-white/15 {$size}"]) }} role="img" aria-label="{{ $code }} flag">
    <svg class="size-full" viewBox="0 0 32 32" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        @switch($code)
            @case('USD')
                <rect width="32" height="32" fill="#fff" />
                @foreach (range(0, 6) as $stripe)
                    <rect y="{{ $stripe * 4.92 }}" width="32" height="2.46" fill="#B22234" />
                @endforeach
                <rect width="15" height="17.2" fill="#3C3B6E" />
                @foreach ([[3, 3], [7.5, 3], [12, 3], [5.2, 7], [9.8, 7], [3, 11], [7.5, 11], [12, 11], [5.2, 14.6], [9.8, 14.6]] as [$x, $y])
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="0.9" fill="#fff" />
                @endforeach
                @break

            @case('EUR')
                <rect width="32" height="32" fill="#003399" />
                @foreach ($ring(16, 16, 8.5, 12, 1.25) as [$x, $y, $r])
                    <polygon points="{{ $star($x, $y, $r * 1.4) }}" fill="#FFCC00" />
                @endforeach
                @break

            @case('GBP')
                <rect width="32" height="32" fill="#012169" />
                <path d="M0 0 32 32M32 0 0 32" stroke="#fff" stroke-width="6" />
                <path d="M0 0 32 32M32 0 0 32" stroke="#C8102E" stroke-width="2" />
                <path d="M16 0v32M0 16h32" stroke="#fff" stroke-width="10" />
                <path d="M16 0v32M0 16h32" stroke="#C8102E" stroke-width="6" />
                @break

            @case('JPY')
                <rect width="32" height="32" fill="#fff" />
                <circle cx="16" cy="16" r="7.5" fill="#BC002D" />
                @break

            @case('CAD')
                <rect width="32" height="32" fill="#fff" />
                <rect width="8" height="32" fill="#D80621" />
                <rect x="24" width="8" height="32" fill="#D80621" />
                <path d="M16 7.5l1.6 3.1 1.9-1-.6 4.3 2.5-1.7.7 1.7 2.3-.4-1.3 2.8 1.1.6-4.6 3.4.6 2-3.7-.6V25h-1v-3.3l-3.7.6.6-2-4.6-3.4 1.1-.6-1.3-2.8 2.3.4.7-1.7 2.5 1.7-.6-4.3 1.9 1z" fill="#D80621" />
                @break

            @case('CHF')
                <rect width="32" height="32" fill="#DA291C" />
                <rect x="13" y="7" width="6" height="18" fill="#fff" />
                <rect x="7" y="13" width="18" height="6" fill="#fff" />
                @break

            @case('AUD')
                <rect width="32" height="32" fill="#012169" />
                <g transform="scale(0.5)">
                    <path d="M0 0 32 32M32 0 0 32" stroke="#fff" stroke-width="6" />
                    <path d="M0 0 32 32M32 0 0 32" stroke="#E4002B" stroke-width="2" />
                    <path d="M16 0v32M0 16h32" stroke="#fff" stroke-width="10" />
                    <path d="M16 0v32M0 16h32" stroke="#E4002B" stroke-width="6" />
                </g>
                <polygon points="{{ $star(8, 24, 3.4) }}" fill="#fff" />
                @foreach ([[24, 8, 1.6], [20, 15, 1.6], [27, 14, 1.6], [24, 26, 1.8], [25.5, 19.5, 0.9]] as [$x, $y, $r])
                    <polygon points="{{ $star($x, $y, $r) }}" fill="#fff" />
                @endforeach
                @break

            @case('CNY')
                <rect width="32" height="32" fill="#EE1C25" />
                <polygon points="{{ $star(9, 10, 5) }}" fill="#FFFF00" />
                @foreach ([[16, 5], [18.5, 8.5], [18.5, 13], [16, 16]] as [$x, $y])
                    <polygon points="{{ $star($x, $y, 1.6) }}" fill="#FFFF00" />
                @endforeach
                @break

            @case('NGN')
                <rect width="32" height="32" fill="#fff" />
                <rect width="10.67" height="32" fill="#008751" />
                <rect x="21.33" width="10.67" height="32" fill="#008751" />
                @break

            @case('ZAR')
                <rect width="32" height="16" fill="#E03C31" />
                <rect y="16" width="32" height="16" fill="#001489" />
                <path d="M0 2 14 16 0 30" stroke="#fff" stroke-width="9" fill="none" />
                <rect x="12" y="11" width="20" height="10" fill="#fff" />
                <path d="M0 2 14 16 0 30" stroke="#007749" stroke-width="5.5" fill="none" />
                <rect x="12" y="13" width="20" height="6" fill="#007749" />
                <path d="M0 6 10 16 0 26Z" fill="#FFB81C" />
                <path d="M0 8.5 7.5 16 0 23.5Z" fill="#000" />
                @break

            @case('AED')
                <rect width="32" height="10.67" fill="#00732F" />
                <rect y="10.67" width="32" height="10.67" fill="#fff" />
                <rect y="21.33" width="32" height="10.67" fill="#000" />
                <rect width="9" height="32" fill="#FF0000" />
                @break

            @case('INR')
                <rect width="32" height="10.67" fill="#FF9933" />
                <rect y="10.67" width="32" height="10.67" fill="#fff" />
                <rect y="21.33" width="32" height="10.67" fill="#138808" />
                <circle cx="16" cy="16" r="3.6" fill="none" stroke="#000080" stroke-width="0.9" />
                <circle cx="16" cy="16" r="0.9" fill="#000080" />
                @break

            @case('MXN')
                <rect width="32" height="32" fill="#fff" />
                <rect width="10.67" height="32" fill="#006847" />
                <rect x="21.33" width="10.67" height="32" fill="#CE1126" />
                <circle cx="16" cy="16" r="3" fill="#8C5A2B" />
                <path d="M13.4 17.6c1.6 1.4 3.6 1.4 5.2 0" stroke="#006847" stroke-width="0.9" fill="none" />
                @break

            @default
                <rect width="32" height="32" fill="#1E293B" />
                <text x="16" y="20" text-anchor="middle" font-size="9" font-weight="700" fill="#94A3B8" font-family="sans-serif">{{ $code }}</text>
        @endswitch
    </svg>
</span>
