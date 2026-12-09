@props(['name'])

<svg {{ $attributes->merge(['class' => 'size-4', 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.6', 'aria-hidden' => 'true']) }}>
    @switch($name)
        @case('personal')
            <path stroke-linecap="round" d="M12 12a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4Z" />
            <path stroke-linecap="round" d="M5.5 19.2c1.2-2.6 3.4-3.8 6.5-3.8s5.3 1.2 6.5 3.8" />
            @break
        @case('business')
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 20.25h16.5M5.25 20.25V5.25A1.5 1.5 0 0 1 6.75 3.75h6.75A1.5 1.5 0 0 1 15 5.25v15M15 9.75h3.75a1.5 1.5 0 0 1 1.5 1.5v9M8.25 7.5h3M8.25 11.25h3M8.25 15h3" />
            @break
        @default
            <path stroke-linecap="round" d="M4 20h16M7 20V9M12 20V5M17 20V12" />
    @endswitch
</svg>
