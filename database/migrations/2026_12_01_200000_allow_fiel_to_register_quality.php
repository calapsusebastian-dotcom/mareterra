<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** El fiel de compras también registra el análisis físico y la catación. */
return new class extends Migration
{
    public function up(): void
    {
        $this->change(fn (array $permissions) => array_values(array_unique([...$permissions, 'quality'])));
    }

    public function down(): void
    {
        $this->change(fn (array $permissions) => array_values(array_diff($permissions, ['quality'])));
    }

    private function change(callable $edit): void
    {
        if ($role = DB::table('roles')->where('key', 'fiel')->first()) {
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($edit(json_decode($role->permissions, true))), 'updated_at' => now()]);
        }
    }
};
