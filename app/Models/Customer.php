<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['processes' => 'array', 'genetics' => 'array'];

    public function allocations() { return $this->hasMany(Allocation::class); }
    public function commitments() { return $this->hasMany(Commitment::class); }
}
