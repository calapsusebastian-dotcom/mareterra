<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class PriceTable extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['values' => 'array', 'official' => 'boolean', 'active' => 'boolean'];

    /** Verdadero si la tabla usa el modelo por receta (dashboard Mare Terra) y no NY + diferencial. */
    public function byRecipe(): bool
    {
        return isset($this->values['recipes']);
    }

    /** Valores del dashboard Mare Terra 2026-2027: precio base por receta, rango NY y banda. */
    public static function mareTerraValues(): array
    {
        $path = database_path('data/mare_terra.json');
        if (! is_file($path)) {
            // Sin el archivo del plan: las recetas activas con las casillas vacías y los suplementos habituales.
            $empty = array_fill_keys(['bajo', 'medio', 'alto'], [null, null, null, null]);

            return ['recipes' => array_fill_keys(Recipe::activeNames(), $empty), 'genetics' => ['V1' => 0, 'V2' => 100, 'V3' => 400], 'mtcp' => 40, 'delux' => 1500];
        }
        $data = json_decode(file_get_contents($path), true);
        $recipes = [];
        foreach ($data['procs'] as $p) {
            $recipes[$p['name']] = ['bajo' => $p['tiers']['u'], 'medio' => $p['tiers']['m'], 'alto' => $p['tiers']['o']];
        }
        $first = $data['procs'][0];

        return ['recipes' => $recipes, 'genetics' => array_combine(['V1', 'V2', 'V3'], $first['var']), 'mtcp' => $first['mtcp'], 'delux' => $first['delux']];
    }

    /** Recetas que se pueden elegir en la ficha: las activas del catálogo. */
    public static function recipeNames(): array
    {
        return Recipe::activeNames();
    }

    public static function emptyValues(): array
    {
        $out = [];
        foreach (array_keys(config('microlotes.ny_ranges')) as $range) {
            $out[$range] = [
                'sca' => array_fill_keys(array_keys(config('microlotes.sca_bands')), 0),
                'process' => array_fill_keys(array_keys(config('microlotes.processes')), 0),
                'genetics' => array_fill_keys(array_keys(config('microlotes.genetics')), 0),
            ];
        }

        return $out;
    }
}
