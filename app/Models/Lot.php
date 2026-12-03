<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Lot extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['received_at' => 'date', 'stored_at' => 'date'];

    public const WITH = ['producer', 'purchasePoint', 'variety', 'customer', 'physicals', 'sensories', 'allocations', 'purchases', 'techSheet', 'files'];

    /** Estados cuyo café no cuenta para inventario, compromisos ni compras. */
    public const EXCLUDED = ['rechazado', 'anulado'];

    public function deliveryNotice() { return $this->hasOne(DeliveryNotice::class); }
    public function shipment() { return $this->belongsTo(Shipment::class); }
    public function purchasePoint() { return $this->belongsTo(PurchasePoint::class); }
    public function producer() { return $this->belongsTo(Producer::class); }
    public function farm() { return $this->belongsTo(Farm::class); }
    public function commitment() { return $this->belongsTo(Commitment::class); }
    public function variety() { return $this->belongsTo(Variety::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function techSheet() { return $this->hasOne(TechSheet::class); }
    public function files() { return $this->hasMany(LotFile::class); }
    public function physicals() { return $this->hasMany(PhysicalAnalysis::class)->orderByDesc('analyzed_at')->orderByDesc('id'); }
    public function sensories() { return $this->hasMany(SensoryAnalysis::class)->orderByDesc('cupped_at')->orderByDesc('id'); }
    public function purchases() { return $this->hasMany(Purchase::class); }
    public function allocations() { return $this->hasMany(Allocation::class); }

    public static function nextCode(): string
    {
        $prefix = 'ML-'.now()->year.'-';
        $last = self::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Manda lo que realmente se hizo: receta del lote, luego la de la ficha y por último la comprometida. */
    public function recipeName(): ?string
    {
        return $this->recipe ?: ($this->techSheet?->process_name ?: $this->commitment?->recipe);
    }

    public function physical(): ?PhysicalAnalysis { return $this->physicals->first(); }
    public function sensory(): ?SensoryAnalysis { return $this->sensories->first(); }
    public function score(): ?float { return $this->sensory() ? (float) $this->sensory()->score : null; }
    public function factor(): ?float { return $this->physical() ? (float) $this->physical()->factor : null; }
    public function genetics(): ?string { return $this->variety?->genetics; }

    /** Compra vigente (aprobada o liquidada). */
    public function purchase(): ?Purchase
    {
        return $this->purchases->whereIn('status', ['aprobada', 'liquidada'])->first();
    }

    public function exportableKg(): ?float
    {
        return $this->factor() && $this->parchment_kg ? round($this->parchment_kg * 70 / $this->factor(), 2) : null;
    }

    public function committedKg(?string $status = null): float
    {
        $statuses = $status ? [$status] : Allocation::ACTIVE;

        return (float) $this->allocations->whereIn('status', $statuses)->sum('kg');
    }

    public function availableKg(): float
    {
        if (! $this->received_at || in_array($this->status, self::EXCLUDED)) {
            return 0;
        }

        return max(0, round(($this->exportableKg() ?? 0) - $this->committedKg(), 2));
    }

    public function presentations(): ?array
    {
        if (! $kg = $this->exportableKg()) {
            return null;
        }
        $units = ['saco70' => 70, 'saco35' => 35, 'caja' => (float) \App\Support\Settings::get('box_kg')];

        return collect($units)->map(fn ($u) => ['unit' => $u, 'full' => (int) floor($kg / $u + 0.0001), 'rest' => round(fmod($kg, $u), 2), 'exact' => round($kg / $u, 2)])->all();
    }

    /** Lista de lo que falta para considerar completa la información del lote. */
    public function missingSheet(): array
    {
        $missing = [];
        if (! $this->variety_id) { $missing[] = 'Variedad del lote'; }
        if (! $this->process) { $missing[] = 'Proceso (lavado, honey o natural)'; }
        if (! $this->farm_id) { $missing[] = 'Finca'; }
        if (! $this->producer?->document) { $missing[] = 'Cédula del productor'; }
        foreach (TechSheet::REQUIRED as $field => $label) {
            if ($this->techSheet?->{$field} === null || $this->techSheet?->{$field} === '') { $missing[] = $label; }
        }
        $min = (int) \App\Support\Settings::get('min_photos');
        foreach (config('microlotes.file_categories') as $key => $label) {
            if ($this->files->where('category', $key)->count() < $min) { $missing[] = 'Fotografía: '.$label; }
        }

        return $missing;
    }

    public function storageDays(): ?int
    {
        $from = $this->stored_at ?? $this->received_at;
        if (! $from) { return null; }
        $dispatched = $this->status === 'despachado' ? $this->allocations->max('dispatched_at') : null;

        return (int) $from->diffInDays($dispatched ?? today());
    }

    /** Semáforo de conservación: [color, motivos]. Null si el lote no está en bodega. */
    public function semaphore(): ?array
    {
        if (! $this->received_at || in_array($this->status, ['despachado', ...self::EXCLUDED])) {
            return null;
        }
        $s = \App\Support\Settings::all();
        $level = 0;
        $reasons = [];
        $flag = function (int $l, string $why) use (&$level, &$reasons) { $level = max($level, $l); $reasons[] = $why; };

        $days = $this->storageDays();
        if ($days > $s['yellow_days']) { $flag(2, "$days días en almacenamiento"); }
        elseif ($days > $s['green_days']) { $flag(1, "$days días en almacenamiento"); }

        $p = $this->physical();
        if (! $p) {
            $flag(1, 'Sin análisis físico');
        } else {
            if ($p->humidity > $s['max_humidity'] || $p->humidity < $s['min_humidity']) { $flag(2, 'Humedad fuera de rango: '.(float) $p->humidity.' %'); }
            if ($p->analyzed_at->diffInDays(today()) > $s['reanalysis_days']) { $flag(1, 'Requiere nuevo análisis (último: '.$p->analyzed_at->format('d/m/Y').')'); }
        }
        if ($this->status === 'retenido') { $flag(2, 'Retenido por calidad'); }

        return [['verde', 'amarillo', 'rojo'][$level], $reasons];
    }

    /** Anulación por el administrador, en cualquier estado: arrastra ventas, compras y el aviso de entrega. */
    public function annul(string $reason, User $user): void
    {
        DB::transaction(function () use ($reason, $user) {
            // Uno por uno para que cada cambio quede en el historial.
            $this->allocations()->where('status', '!=', 'anulado')->get()->each->update(['status' => 'anulado']);
            $this->purchases()->where('status', '!=', 'anulada')->get()->each->update(['status' => 'anulada']);
            $this->deliveryNotice?->update(['status' => 'anulada', 'rejection_reason' => mb_substr($reason, 0, 255), 'resolved_by' => $user->id, 'resolved_at' => now()]);
            $note = trim($this->notes."\n".now()->format('d/m/Y H:i').' '.$user->name.' → anulado: '.$reason);
            $this->update(['status' => 'anulado', 'notes' => $note]);
        });
        $this->unsetRelations();
    }

    /** Recalcula el estado operativo a partir de los datos del lote. */
    public function refreshStatus(): void
    {
        $this->unsetRelations();
        if (in_array($this->status, config('microlotes.manual_statuses'))) {
            return;
        }
        $exportable = $this->exportableKg() ?? 0;
        $full = fn (array $st) => $exportable > 0 && $this->allocations->whereIn('status', $st)->sum('kg') >= $exportable - 0.5;

        $status = match (true) {
            ! $this->received_at => 'registrado',
            $full(['despachado']) => 'despachado',
            $full(['vendido', 'despachado']) => 'vendido',
            $full(Allocation::ACTIVE) => 'reservado',
            (bool) ($this->physical() && $this->sensory()) => 'disponible',
            (bool) ($this->physical() || $this->sensory()) => 'en_analisis',
            default => 'recibido',
        };
        $this->update(['status' => $status]);
    }
}
