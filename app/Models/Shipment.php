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

    /** Hitos de un embarque nuevo: [número, nombre, responsable, días respecto a la salida del barco]. */
    public const DEFAULT_MILESTONES = [
        [1, 'Recibir los cafés', 'Coocentral', -101],
        [2, 'Recibir información, foto y video', 'Coocentral', -96],
        [3, 'Enviar muestras de auditoría (sin preparación)', 'Coocentral', -91],
        [4, 'Compartir datos de los procesos, foto y video', 'Coocentral', -91],
        [5, 'Compartir reporte de análisis físico-sensorial', 'MTC', -71],
        [6, 'Fijar y compartir precios', 'MTC', -71],
        [7, 'Enviar PSS', 'Coocentral', -54],
        [8, 'Compartir reporte de análisis físico-sensorial del PSS', 'MTC', -40],
        [9, 'Enviar diseño de sacos', 'MTC', -35],
        [10, 'Enviar foto de sacos', 'Coocentral', -24],
        [11, 'Confirmar marcas de sacos', 'MTC', -20],
        [12, 'Ajuste final del peso y firma del contrato definido', 'MTC + Coocentral', -20],
        [13, 'Confirmar fecha de embarque', 'MTC + Coocentral', -20],
        [14, 'Enviar foto y video de preparación para exportación', 'Coocentral', -15],
        [15, 'Salida del barco', 'MTC + Coocentral', 0],
        [16, 'Compartir copias de documentos', 'Coocentral', 11],
        [17, 'Pago', 'MTC', 16],
        [18, 'Entrada a almacén', 'MTC', 38],
        [19, 'Compartir reporte de análisis físico-sensorial de llegada', 'MTC', 52],
        [20, 'Productor 100% pagado', 'Coocentral', 52],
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
