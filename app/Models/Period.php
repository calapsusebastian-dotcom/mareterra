<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

/** Periodo (cosecha, semestre, plan) para el que se define el café requerido. */
class Period extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'date', 'ends_at' => 'date'];

    public function commitments() { return $this->hasMany(Commitment::class); }

    /** El que incluye la fecha de hoy; si ninguno la incluye, el más reciente. */
    public static function current(): ?self
    {
        return self::whereDate('starts_at', '<=', today())->whereDate('ends_at', '>=', today())->orderByDesc('starts_at')->first()
            ?? self::orderByDesc('starts_at')->first();
    }

    /** Periodo elegido en un filtro: un id, "todos" (null) o, sin elegir, el actual. */
    public static function selected(?string $value): ?self
    {
        if ($value === 'todos') {
            return null;
        }

        return $value ? self::findOrFail($value) : self::current();
    }

    /** Un lote es del periodo de su compromiso; sin compromiso, del periodo en que entró (o se anunció). */
    public function includes(Lot $lot): bool
    {
        if ($lot->commitment) {
            return $lot->commitment->period_id === $this->id;
        }
        $date = $lot->received_at ?? $lot->created_at;

        return $date->toDateString() >= $this->starts_at->toDateString() && $date->toDateString() <= $this->ends_at->toDateString();
    }
}
