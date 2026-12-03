<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class SensoryAnalysis extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['cupped_at' => 'datetime'];

    public const ATTRIBUTES = [
        'fragrance' => 'Fragancia / Aroma', 'flavor' => 'Sabor', 'aftertaste' => 'Sabor residual', 'acidity' => 'Acidez',
        'body' => 'Cuerpo', 'uniformity' => 'Uniformidad', 'balance' => 'Balance', 'clean_cup' => 'Taza limpia',
        'sweetness' => 'Dulzor', 'overall' => 'Catador',
    ];

    public function lot() { return $this->belongsTo(Lot::class); }
}
