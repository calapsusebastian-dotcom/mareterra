<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class LotFile extends Model
{
    use Audited;

    protected $guarded = ['id'];

    public function lot() { return $this->belongsTo(Lot::class); }
}
