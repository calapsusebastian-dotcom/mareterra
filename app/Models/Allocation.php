<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Allocation extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['reserved_at' => 'date', 'sold_at' => 'date', 'dispatched_at' => 'date'];

    public const ACTIVE = ['reservado', 'vendido', 'despachado'];

    public function lot() { return $this->belongsTo(Lot::class); }
    public function customer() { return $this->belongsTo(Customer::class); }

    public function revenue(): ?float
    {
        return $this->sale_clb && $this->trm ? \App\Support\Pricing::copPerKg((float) $this->sale_clb, (float) $this->trm) * $this->kg : null;
    }

    /** Costo de compra proporcional a los kg asignados. */
    public function cost(): ?float
    {
        $p = $this->lot->purchase();

        return $p ? (float) $p->price_kg * $this->kg : null;
    }
}
