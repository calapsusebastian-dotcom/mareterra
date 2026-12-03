<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Recipe extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean'];

    /** Nombres de las recetas activas, en el orden en que se crearon. */
    public static function activeNames(): array
    {
        return self::where('active', true)->orderBy('id')->pluck('name')->all();
    }

    /** @return array<string, string> nombre => nombre, para listas; incluye la receta ya elegida aunque se haya desactivado. */
    public static function options(?string $keep = null): array
    {
        $names = self::activeNames();
        if ($keep && ! in_array($keep, $names)) {
            $names[] = $keep;
        }

        return array_combine($names, $names);
    }

    /** Posición de cada receta (en minúsculas) para ordenar listados. */
    public static function order(): array
    {
        return array_flip(array_map('mb_strtolower', self::orderBy('id')->pluck('name')->all()));
    }

    /** Recetas desactivadas: no se ofrecen en listas ni tablas, pero sus datos se conservan. */
    public static function inactiveNames(): array
    {
        return self::where('active', false)->pluck('name')->all();
    }
}
