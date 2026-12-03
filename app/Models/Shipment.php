<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    use Audited;

    protected $guarded = ['id'];

    /** Fases del embarque: [nombre, primer hito, último hito] (números de hito). */
    public const PHASES = [
        ['Recepción y auditoría de muestras', 1, 4],
        ['Análisis sensorial y fijación de precios', 5, 6],
        ['Preparación: PSS y diseño de sacos', 7, 11],
        ['Contrato y confirmación de embarque', 12, 14],
        ['Salida del barco', 15, 15],
        ['Documentos y pago', 16, 17],
        ['Llegada, análisis y pago al productor', 18, 20],
    ];

    public function assigned() { return $this->hasMany(Lot::class); }

    /** Lotes recibidos que cuentan como acopio (no anulados ni rechazados). */
    public function stockedLots()
    {
        return $this->assigned->filter(fn (Lot $l) => $l->received_at && ! in_array($l->status, Lot::EXCLUDED));
    }

    /** Acopio: kg exportables de los lotes del embarque (con análisis físico). */
    public function stockKg(): float
    {
        return (float) $this->stockedLots()->sum(fn (Lot $l) => $l->exportableKg() ?? 0);
    }

    /** Kg de pergamino recibidos que aún no tienen análisis físico y por eso no suman. */
    public function unanalyzedKg(): float
    {
        return (float) $this->stockedLots()->filter(fn (Lot $l) => $l->exportableKg() === null)->sum('parchment_kg');
    }

    public function milestones() { return $this->hasMany(ShipmentMilestone::class)->orderBy('number'); }

    public function sailsAt(): ?\Illuminate\Support\Carbon
    {
        return $this->milestones->firstWhere('number', 15)?->planned_date;
    }
}
