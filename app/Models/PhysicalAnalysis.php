<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class PhysicalAnalysis extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['analyzed_at' => 'date', 'grid' => 'array'];

    /** Filas de la tabla de mallas del formato. */
    public const MESHES = ['18', '17', '16', '15', '14', '13', '12', '0'];

    /** Mallas cuya almendra sana suma en el total y en el factor de rendimiento. */
    public const SOUND_MESHES = ['18', '17', '16', '15'];

    /** Defectos con gramos y número de granos, por grupo. */
    public const DEFECTS = [
        '1er Grupo' => ['black' => 'Negros', 'sour' => 'Avinagrados'],
        '2do Grupo' => ['broken' => 'Partidos', 'borer' => 'Brocas'],
    ];

    public function lot() { return $this->belongsTo(Lot::class); }

    /** Factor de rendimiento: kg de pergamino para obtener 70 kg de excelso (Cenicafé AT 370). */
    public static function factorFor(float $sample, float $exportable): float
    {
        return round($sample / $exportable * 70, 2);
    }

    public static function defectKeys(): array
    {
        return array_merge(...array_values(array_map('array_keys', self::DEFECTS)));
    }

    /** Pasilla de una malla: suma de los gramos de todos sus defectos. */
    public static function rowPasilla(array $row): float
    {
        return round(array_sum(array_map(fn ($d) => (float) ($row[$d.'_g'] ?? 0), self::defectKeys())), 2);
    }

    /** Totales de la tabla: almendra sana (mallas del total), toda la sana y pasilla. */
    public static function totals(array $grid): array
    {
        $sound = $all = $pasilla = 0;
        foreach (self::MESHES as $mesh) {
            $row = $grid[$mesh] ?? [];
            $sana = (float) ($row['sana'] ?? 0);
            $all += $sana;
            $sound += in_array($mesh, self::SOUND_MESHES) ? $sana : 0;
            $pasilla += self::rowPasilla($row);
        }

        return ['sound' => round($sound, 2), 'all' => round($all, 2), 'pasilla' => round($pasilla, 2)];
    }

    /** Porcentaje sobre la almendra total, cortado a dos decimales como en el formato. */
    public function pctOfAlmond(?float $grams): ?float
    {
        return $this->almond_g > 0 && $grams !== null ? floor($grams / $this->almond_g * 10000 + 0.000001) / 100 : null;
    }

    protected static function booted(): void
    {
        static::saving(function (self $a) {
            if ($a->grid) {
                $t = self::totals($a->grid);
                $a->exportable_g = $t['sound'];
                $a->defects_g = $t['pasilla'];
                $a->almond_g ??= round($t['all'] + $t['pasilla'], 2);
            }
            $a->factor = self::factorFor((float) $a->sample_g, (float) $a->exportable_g);
        });
    }

    public function mermaPct(): ?float
    {
        return $this->almond_g ? ($this->sample_g - $this->almond_g) / $this->sample_g * 100 : null;
    }
}
