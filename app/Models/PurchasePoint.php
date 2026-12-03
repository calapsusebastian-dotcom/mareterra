<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

/** Ubicación de compra: el caficultor elige en cuál entrega su café. */
class PurchasePoint extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean'];

    public function users() { return $this->hasMany(User::class); }
    public function notices() { return $this->hasMany(DeliveryNotice::class); }

    /** Texto para las listas: nombre y municipio. */
    public function label(): string
    {
        return $this->name.($this->municipality ? ' · '.$this->municipality : '');
    }

    /** @return array<int, string> Ubicaciones activas, más la indicada aunque ya no lo esté. */
    public static function options(?int $keep = null): array
    {
        return self::where('active', true)->when($keep, fn ($q) => $q->orWhere('id', $keep))->orderBy('name')->get()
            ->mapWithKeys(fn ($p) => [$p->id => $p->label()])->all();
    }
}
