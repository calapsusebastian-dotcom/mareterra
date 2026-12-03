<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Variety extends Model
{
    use Audited;

    protected $guarded = ['id'];
}
