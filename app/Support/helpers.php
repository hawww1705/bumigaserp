<?php

use Carbon\Carbon;

if (! function_exists('rp')) {
    /**
     * Format nominal Rupiah Indonesia: "Rp 1.234.567" atau "Rp 1.234.567,89"
     */
    function rp(float|int|string|null $value, int $decimals = 0, bool $withPrefix = true): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $num = (float) $value;
        $isNegative = $num < 0;
        $abs = abs($num);

        $formatted = number_format($abs, $decimals, ',', '.');
        $prefix = $withPrefix ? 'Rp ' : '';

        return ($isNegative ? '-' : '') . $prefix . $formatted;
    }
}

if (! function_exists('rp_exact')) {
    /**
     * Format Rupiah dengan 2 desimal (untuk angka finansial detail seperti Excel).
     */
    function rp_exact(float|int|string|null $value, bool $withPrefix = true): string
    {
        return rp($value, 2, $withPrefix);
    }
}

if (! function_exists('usd')) {
    function usd(float|int|string|null $value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $num = (float) $value;
        $isNegative = $num < 0;
        $formatted = number_format(abs($num), $decimals, ',', '.');

        return ($isNegative ? '-' : '') . 'US$ ' . $formatted;
    }
}

if (! function_exists('num_id')) {
    function num_id(float|int|string|null $value, int $decimals = 2, bool $trimTrailingZeros = false): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $formatted = number_format((float) $value, $decimals, ',', '.');

        if ($trimTrailingZeros && $decimals > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted;
    }
}

if (! function_exists('pct_id')) {
    function pct_id(float|int|string|null $value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return number_format((float) $value, $decimals, ',', '.') . '%';
    }
}

if (! function_exists('tgl_id')) {
    function tgl_id(Carbon|string|null $date, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);
        $carbon->locale('id');

        return $withTime
            ? $carbon->translatedFormat('d M Y, H:i') . ' WIB'
            : $carbon->translatedFormat('d M Y');
    }
}
