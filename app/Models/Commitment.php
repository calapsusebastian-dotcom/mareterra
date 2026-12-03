<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Commitment extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['due_date' => 'date'];

    public function period() { return $this->belongsTo(Period::class); }
    public function producer() { return $this->belongsTo(Producer::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function variety() { return $this->belongsTo(Variety::class); }
    public function lots() { return $this->hasMany(Lot::class); }

    /** Kg de pergamino recibidos contra este compromiso. */
    public function receivedParchmentKg(): float
    {
        return (float) $this->lots->whereNotNull('received_at')->whereNotIn('status', Lot::EXCLUDED)->sum('parchment_kg');
    }

    /** Kg exportables recibidos (requiere análisis físico). */
    public function deliveredKg(): float
    {
        return (float) $this->lots->whereNotNull('received_at')->whereNotIn('status', Lot::EXCLUDED)->sum(fn (Lot $l) => $l->exportableKg() ?? 0);
    }

    public function compliance(): float
    {
        return $this->kg > 0 ? $this->deliveredKg() / $this->kg * 100 : 0;
    }

    public function isOverdue(): bool
    {
        return $this->status === 'vigente' && $this->due_date && $this->due_date->lt(today()) && $this->compliance() < 100;
    }
}
