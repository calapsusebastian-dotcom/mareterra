<?php

namespace App\Support;

use App\Models\Lot;
use App\Models\PriceTable;
use DomainException;

class Pricing
{
    public const LB_PER_KG = 2.2046226;

    /** Centavos de dólar por libra → pesos por kilogramo. */
    public static function copPerKg(float $clb, float $trm): float
    {
        return $clb / 100 * self::LB_PER_KG * $trm;
    }

    /** < 200 bajo · 200 a 400 (inclusive) medio · > 400 alto. */
    public static function nyRange(float $ny): string
    {
        return $ny < 200 ? 'bajo' : ($ny <= 400 ? 'medio' : 'alto');
    }

    /** Banda de reconocimiento por puntaje; null si no alcanza el mínimo. */
    public static function scaBand(float $score): ?string
    {
        return match (true) {
            $score >= 87 => '87',
            $score >= 86 => '86',
            $score >= 85 => '85',
            default => null,
        };
    }

    /** Banda del modelo por receta: 0 a 3, "delux" desde 90, null si no llega a 86. */
    public static function modelBand(float $score): int|string|null
    {
        return match (true) {
            $score >= 90 => 'delux',
            $score >= 89 => 3,
            $score >= 88 => 2,
            $score >= 87 => 1,
            $score >= 86 => 0,
            default => null,
        };
    }

    /** Modelo Mare Terra: precio base (receta, rango NY, banda) + genética + MTCP; Delux es un precio fijo. */
    private static function byRecipe(PriceTable $table, array $in): array
    {
        $values = $table->values;
        $recipe = collect(array_keys($values['recipes']))->first(fn ($name) => mb_strtolower($name) === mb_strtolower(trim((string) ($in['recipe'] ?? ''))));
        if (! $recipe) {
            throw new DomainException(empty($in['recipe']) ? 'El lote no tiene receta: regístrela en la ficha técnica.' : 'La receta «'.$in['recipe'].'» no está en la tabla de precios.');
        }
        $band = self::modelBand($in['score']);
        if ($band === null) {
            throw new DomainException('El puntaje '.$in['score'].' es inferior a 86: el lote no califica en este modelo.');
        }
        $range = self::nyRange($in['ny']);
        if ($band === 'delux') {
            $concepts = ['Delux 90+ (precio fijo)' => (float) $values['delux']];
        } else {
            $base = $values['recipes'][$recipe][$range][$band] ?? null;
            if ($base === null) {
                throw new DomainException('La receta «'.$recipe.'» no tiene precio para la banda '.config("microlotes.model_bands.$band").'.');
            }
            $concepts = [
                'Base '.$recipe.' · '.config("microlotes.model_bands.$band") => (float) $base,
                'Genética '.config('microlotes.genetics.'.$in['genetics']) => (float) $values['genetics'][$in['genetics']],
                'Miembro MTCP' => empty($in['mtcp']) ? 0.0 : (float) $values['mtcp'],
            ];
        }

        return self::totals($table, ['recipe' => $recipe, 'differential' => 0.0] + $in, $range, (string) $band, $concepts) + ['recipe_model' => true];
    }

    private static function totals(PriceTable $table, array $in, string $range, string $band, array $concepts): array
    {
        $clb = array_sum($concepts);
        $priceKg = round(self::copPerKg($clb, $in['trm']), 2);
        $exportable = round($in['parchment_kg'] * 70 / $in['factor'], 2);
        $total = round($priceKg * $exportable, 0);

        return $in + [
            'range' => $range, 'band' => $band, 'table' => $table->name, 'official' => $table->official,
            'concepts' => $concepts, 'price_clb' => round($clb, 2), 'price_kg' => $priceKg,
            'exportable_kg' => $exportable, 'total' => $total,
            'price_kg_parchment' => round($total / $in['parchment_kg'], 2),
        ];
    }

    /**
     * Precio (Cnt/lb) = NY + diferencial + reconocimientos por SCA, proceso y genética,
     * tomados de la columna de la tabla que corresponde al rango de NY.
     */
    public static function calculate(PriceTable $table, array $in): array
    {
        if ($table->byRecipe()) {
            return self::byRecipe($table, $in);
        }
        $range = self::nyRange($in['ny']);
        $band = self::scaBand($in['score']);
        if (! $band) {
            throw new DomainException('El puntaje '.$in['score'].' es inferior a 85: el lote no califica para reconocimiento de microlote.');
        }
        $v = $table->values[$range];
        $concepts = [
            'NY' => $in['ny'],
            'Diferencial' => $in['differential'],
            'Reconocimiento '.config("microlotes.sca_bands.$band") => (float) $v['sca'][$band],
            'Reconocimiento proceso '.config('microlotes.processes.'.$in['process']) => (float) $v['process'][$in['process']],
            'Reconocimiento genética '.config('microlotes.genetics.'.$in['genetics']) => (float) $v['genetics'][$in['genetics']],
        ];

        return self::totals($table, $in, $range, $band, $concepts);
    }

    /** Datos del lote necesarios para liquidar; lanza error si falta alguno. */
    public static function inputsFromLot(Lot $lot): array
    {
        $missing = array_keys(array_filter([
            'recepción' => ! $lot->received_at, 'peso en pergamino' => ! $lot->parchment_kg,
            'análisis físico' => ! $lot->factor(), 'análisis sensorial' => $lot->score() === null,
            'proceso' => ! $lot->process, 'variedad' => ! $lot->genetics(),
        ]));
        if ($missing) {
            throw new DomainException('Al lote le falta: '.implode(', ', $missing).'.');
        }

        return [
            'score' => $lot->score(), 'process' => $lot->process, 'genetics' => $lot->genetics(),
            'factor' => $lot->factor(), 'parchment_kg' => (float) $lot->parchment_kg,
            'recipe' => $lot->recipeName(), 'mtcp' => (bool) $lot->producer->is_mtcp,
        ];
    }
}