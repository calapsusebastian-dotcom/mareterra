<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Lot;

class Matching
{
    /** Compara un lote con los requisitos de un comprador. Cada fila: [requisito, exigido, lote, cumple]. */
    public static function check(Lot $lot, Customer $c): array
    {
        $rows = [];
        $add = function (string $name, string $wanted, $got, bool $ok) use (&$rows) {
            $rows[] = ['name' => $name, 'wanted' => $wanted, 'got' => $got ?? 'Sin dato', 'ok' => $got !== null && $ok];
        };
        $score = $lot->score();
        $factor = $lot->factor();
        $humidity = $lot->physical() ? (float) $lot->physical()->humidity : null;

        if ($c->min_score) { $add('Puntaje SCA', '≥ '.(float) $c->min_score, $score, $score >= $c->min_score); }
        if ($c->processes) { $add('Proceso', implode(', ', $c->processes), $lot->process, in_array($lot->process, $c->processes)); }
        if ($c->genetics) { $add('Genética', implode(', ', $c->genetics), $lot->genetics(), in_array($lot->genetics(), $c->genetics)); }
        if ($c->max_factor) { $add('Factor de rendimiento', '≤ '.(float) $c->max_factor, $factor, $factor <= $c->max_factor); }
        if ($c->min_humidity) { $add('Humedad mínima', '≥ '.(float) $c->min_humidity.' %', $humidity, $humidity >= $c->min_humidity); }
        if ($c->max_humidity) { $add('Humedad máxima', '≤ '.(float) $c->max_humidity.' %', $humidity, $humidity <= $c->max_humidity); }
        if ($c->min_lot_kg) { $add('Volumen disponible', '≥ '.(float) $c->min_lot_kg.' kg', $lot->availableKg(), $lot->availableKg() >= $c->min_lot_kg); }
        if ($c->profile_keywords) {
            $profile = $lot->sensory()?->profile;
            $found = array_filter(array_map('trim', explode(',', $c->profile_keywords)), fn ($w) => $w !== '' && mb_stripos((string) $profile, $w) !== false);
            $add('Perfil de taza (alguna nota)', $c->profile_keywords, $profile === null ? null : (implode(', ', $found) ?: 'Ninguna coincide'), (bool) $found);
        }

        return $rows;
    }

    /** True/false según cumpla todo; null si el cliente no tiene requisitos definidos. */
    public static function passes(Lot $lot, Customer $c): ?bool
    {
        $rows = self::check($lot, $c);

        return $rows ? ! in_array(false, array_column($rows, 'ok'), true) : null;
    }
}