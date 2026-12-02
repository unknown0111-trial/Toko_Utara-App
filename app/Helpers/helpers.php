<?php

if (!function_exists('settings')) {
    function settings() {
        return cache()->remember('settings', 24 * 60, function () {
            return \Modules\Setting\Entities\Setting::firstOrFail();
        });
    }
}

if (!function_exists('format_currency')) {
    /**
     * Format nominal sesuai mata uang yang dipilih pada pengaturan sistem.
     * Rupiah ditampilkan tanpa pecahan desimal: Rp 10.000.
     */
    function format_currency($value, $format = true) {
        if (!$format) {
            return $value;
        }

        $settings = settings();
        $currency = $settings->currency;
        $code = strtoupper((string) ($currency->code ?? 'IDR'));
        $position = $settings->default_currency_position ?? 'prefix';
        $symbol = $currency->symbol ?? 'Rp';

        if ($code === 'IDR') {
            $decimals = 0;
            $decimalSeparator = ',';
            $thousandSeparator = '.';
            $symbol = 'Rp';
        } else {
            $decimals = 2;
            $decimalSeparator = $currency->decimal_separator ?? '.';
            $thousandSeparator = $currency->thousand_separator ?? ',';
        }

        $number = number_format(
            (float) ($value ?? 0),
            $decimals,
            $decimalSeparator,
            $thousandSeparator
        );

        if ($position === 'prefix') {
            return $code === 'IDR' ? $symbol . ' ' . $number : $symbol . $number;
        }

        return $code === 'IDR' ? $number . ' ' . $symbol : $number . $symbol;
    }
}

if (!function_exists('make_reference_id')) {
    function make_reference_id($prefix, $number) {
        return $prefix . '-' . str_pad($number, 5, 0, STR_PAD_LEFT);
    }
}

if (!function_exists('array_merge_numeric_values')) {
    function array_merge_numeric_values() {
        $arrays = func_get_args();
        $merged = [];

        foreach ($arrays as $array) {
            foreach ($array as $key => $value) {
                if (!is_numeric($value)) {
                    continue;
                }
                $merged[$key] = ($merged[$key] ?? 0) + $value;
            }
        }

        return $merged;
    }
}
