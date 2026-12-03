<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Settings
{
    public static function all(): array
    {
        // once() evita consultar la tabla en cada lote dentro de la misma petición.
        return once(function () {
            $defaults = array_map(fn ($s) => $s['value'], config('microlotes.settings'));

            return array_map('floatval', array_merge($defaults, DB::table('settings')->pluck('value', 'key')->all()));
        });
    }

    public static function get(string $key): float
    {
        return self::all()[$key];
    }

    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => (string) $value]);
        }
        \Illuminate\Support\Once::flush();
    }
}