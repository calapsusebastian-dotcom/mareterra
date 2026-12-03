<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

/** Aviso del caficultor: cuándo y cuánto café va a entregar. */
class DeliveryNotice extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'anunciada'];

    protected $casts = ['expected_date' => 'date', 'resolved_at' => 'datetime'];

    public const STATUSES = ['anunciada' => 'Por recibir', 'recibida' => 'Recibida', 'rechazada' => 'No recibida', 'cancelada' => 'Cancelada', 'anulada' => 'Anulada'];

    public function purchasePoint() { return $this->belongsTo(PurchasePoint::class); }

    /** Un fiel con ubicación asignada solo trabaja las entregas de ella (y las que no indican ubicación). */
    public function scopeAtPointOf($query, User $user)
    {
        return $query->when(! $user->isGrower() && $user->role !== 'admin' && $user->purchase_point_id,
            fn ($q) => $q->where(fn ($w) => $w->whereNull('purchase_point_id')->orWhere('purchase_point_id', $user->purchase_point_id)));
    }

    public function isAtPointOf(User $user): bool
    {
        return self::whereKey($this->id)->atPointOf($user)->exists();
    }

    public function producer() { return $this->belongsTo(Producer::class); }
    public function farm() { return $this->belongsTo(Farm::class); }
    public function commitment() { return $this->belongsTo(Commitment::class); }
    public function variety() { return $this->belongsTo(Variety::class); }
    public function lot() { return $this->belongsTo(Lot::class); }
    public function resolver() { return $this->belongsTo(User::class, 'resolved_by'); }

    /** Si el café no llega: borra el lote vacío; si ya tiene ficha o fotos, lo conserva como rechazado. */
    public function releaseLot(string $reason): void
    {
        $lot = $this->lot;
        if (! $lot || $lot->received_at) {
            return;
        }
        if ($lot->techSheet()->exists() || $lot->files()->exists()) {
            $lot->update(['status' => 'rechazado', 'notes' => trim($lot->notes."\n".$reason)]);

            return;
        }
        $this->update(['lot_id' => null]);
        $lot->delete();
    }
}
