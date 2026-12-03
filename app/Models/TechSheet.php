<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class TechSheet extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['ferment_start' => 'date', 'finished_at' => 'date'];

    /** Variables obligatorias del proceso productivo. */
    public const REQUIRED = [
        'process_name' => 'Nombre del proceso', 'cherry_kg' => 'Cereza utilizada (kg)', 'brix_in' => 'Brix de entrada',
        'ferment_start' => 'Fecha de inicio', 'ferment_place' => 'Lugar de fermentación', 'ferment_hours' => 'Duración de fermentación',
        'ph_final' => 'pH final', 'brix_post' => 'Brix post-fermentación', 'drying_technique' => 'Técnica de secado',
        'drying_place' => 'Lugar de secado', 'drying_days' => 'Días de secado', 'finished_at' => 'Fecha de finalización',
        'output_kg' => 'Peso final (kg)', 'humidity' => 'Humedad final',
    ];

    public function lot() { return $this->belongsTo(Lot::class); }
}
