<?php

if (! function_exists('bcadd')) {
    /**
     * Fallback bcadd implementation when the bcmath extension is unavailable.
     */
    function bcadd(string $num1, string $num2, ?int $scale = 0): string
    {
        $decimals = max(0, $scale ?? 0);
        $result = (float) $num1 + (float) $num2;

        return number_format($result, $decimals, '.', '');
    }
}

if (! function_exists('bcsub')) {
    /**
     * Fallback bcsub implementation when the bcmath extension is unavailable.
     */
    function bcsub(string $num1, string $num2, ?int $scale = 0): string
    {
        $decimals = max(0, $scale ?? 0);
        $result = (float) $num1 - (float) $num2;

        return number_format($result, $decimals, '.', '');
    }
}

if (! function_exists('bcmul')) {
    /**
     * Fallback bcmul implementation when the bcmath extension is unavailable.
     */
    function bcmul(string $num1, string $num2, ?int $scale = 0): string
    {
        $decimals = max(0, $scale ?? 0);
        $result = (float) $num1 * (float) $num2;

        return number_format($result, $decimals, '.', '');
    }
}

if (! function_exists('bcdiv')) {
    /**
     * Fallback bcdiv implementation when the bcmath extension is unavailable.
     */
    function bcdiv(string $num1, string $num2, ?int $scale = 0): ?string
    {
        $divisor = (float) $num2;
        if ($divisor === 0.0) {
            return null;
        }

        $decimals = max(0, $scale ?? 0);
        $result = (float) $num1 / $divisor;

        return number_format($result, $decimals, '.', '');
    }
}

if (! function_exists('bccomp')) {
    /**
     * Fallback bccomp implementation when the bcmath extension is unavailable.
     */
    function bccomp(string $num1, string $num2, ?int $scale = 0): int
    {
        $decimals = max(0, $scale ?? 0);
        $factor = 10 ** $decimals;
        $a = (int) round((float) $num1 * $factor);
        $b = (int) round((float) $num2 * $factor);

        return $a <=> $b;
    }
}

