<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['detail' => 'array', 'approved_at' => 'datetime', 'settled_at' => 'datetime'];

    public function lot() { return $this->belongsTo(Lot::class); }
    public function priceTable() { return $this->belongsTo(PriceTable::class); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
