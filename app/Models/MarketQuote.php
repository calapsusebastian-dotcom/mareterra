<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class MarketQuote extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected $casts = ['quoted_at' => 'date'];

    public static function latestQuote(): ?self
    {
        return self::orderByDesc('quoted_at')->orderByDesc('id')->first();
    }
}
