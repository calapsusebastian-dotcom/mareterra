<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class ShipmentMilestone extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['planned_date' => 'date', 'done_at' => 'date'];

    public function shipment() { return $this->belongsTo(Shipment::class); }

    /** [texto, clase] según la fecha y si ya se cumplió. */
    public function state(): array
    {
        if ($this->done_at) {
            return ['Cumplido', 'ok'];
        }
        $days = today()->diffInDays($this->planned_date, false);

        return match (true) {
            $days < 0 => ['Atrasado', 'bad'],
            $days <= 14 => ['Próximo (≤14 días)', 'warn'],
            default => ['Pendiente', ''],
        };
    }
}
