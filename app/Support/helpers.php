<?php

if (! function_exists('n')) {
    /** Número en formato colombiano; guion si no hay dato. */
    function n($value, int $decimals = 0): string
    {
        return $value === null || $value === '' ? '—' : number_format((float) $value, $decimals, ',', '.');
    }
}
