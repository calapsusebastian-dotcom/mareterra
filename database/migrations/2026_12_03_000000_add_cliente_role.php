<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Rol «Cliente»: solo consulta el calendario de embarques y las fichas de sus lotes. */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('roles')->where('key', 'cliente')->exists()) {
            DB::table('roles')->insert(['key' => 'cliente', 'name' => 'Cliente', 'permissions' => json_encode(['embarques.ver']), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('roles')->where('key', 'cliente')->delete();
    }
};
