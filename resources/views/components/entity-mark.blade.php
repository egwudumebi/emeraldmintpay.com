@props(['name'])

<svg {{ $attributes->merge(['class' => 'size-4', 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.6', 'aria-hidden' => 'true']) }}>
    @switch($name)
        @case('personal')
            <path stroke-linecap="round" d="M12 12a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4Z" />
            <path stroke-linecap="round" d="M5.5 19.2c1.2-2.6 3.4-3.8 6.5-3.8s5.3 1.2 6.5 3.8" />
            @break
        @case('treasury')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M6 19V10M10 19V10M14 19V10M18 19V10M3 10h18L12 4 3 10Z" />
            @break
        @case('family-office')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 11.5 12 4l8 7.5V20H4v-8.5Z" />
            <path stroke-linecap="round" d="M10 20v-5h4v5" />
            @break
        @default
            <path stroke-linecap="round" d="M4 20h16M7 20V9M12 20V5M17 20V12" />
    @endswitch
</svg>
