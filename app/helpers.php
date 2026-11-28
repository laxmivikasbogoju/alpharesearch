<?php

use App\Models\Setting;

if (! function_exists('ra_setting')) {
    /**
     * Read an RA identity/compliance value: admin override (settings table) first,
     * then config('ra.*') from .env. Use dot notation relative to config/ra.php,
     * e.g. ra_setting('sebi_reg_no'), ra_setting('compliance_officer.email').
     */
    function ra_setting(string $key, mixed $default = null): mixed
    {
        if (in_array($key, config('ra.editable', []), true)) {
            try {
                $overrides = Setting::allCached();
                if (array_key_exists($key, $overrides) && $overrides[$key] !== null && $overrides[$key] !== '') {
                    return $overrides[$key];
                }
            } catch (Throwable) {
                // DB not migrated yet (fresh install) — fall back to config.
            }
        }

        return config('ra.'.$key, $default);
    }
}

if (! function_exists('inr')) {
    /** Format an amount as Indian Rupees with Indian digit grouping, e.g. ₹1,23,456.00 */
    function inr(float|int|string|null $amount, int $decimals = 2): string
    {
        $amount = (float) $amount;
        $negative = $amount < 0;
        [$int, $frac] = array_pad(explode('.', number_format(abs($amount), $decimals, '.', '')), 2, '');

        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        if ($rest !== '' && $rest !== false) {
            $last3 = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3;
        }

        return ($negative ? '-' : '').'₹'.$last3.($decimals > 0 ? '.'.$frac : '');
    }
}

if (! function_exists('mask_pan')) {
    /** ABCDE1234F => ABCDE****F */
    function mask_pan(?string $pan): ?string
    {
        if (! $pan) {
            return null;
        }

        return strlen($pan) === 10 ? substr($pan, 0, 5).'****'.substr($pan, -1) : str_repeat('*', strlen($pan));
    }
}
