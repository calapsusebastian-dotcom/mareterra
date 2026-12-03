<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Farm extends Model
{
    use Audited;

    protected $guarded = ['id'];

    public function producer() { return $this->belongsTo(Producer::class); }
}
