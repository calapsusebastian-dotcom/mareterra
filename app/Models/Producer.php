<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Producer extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['is_associate' => 'boolean', 'is_mtcp' => 'boolean', 'joined_at' => 'date'];

    public function farms() { return $this->hasMany(Farm::class); }
    public function commitments() { return $this->hasMany(Commitment::class); }
    public function lots() { return $this->hasMany(Lot::class); }
}
