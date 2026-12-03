<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('key', 20)->unique();
            $t->string('name', 60)->unique();
            $t->json('permissions');
            $t->timestamps();
        });

        foreach (config('microlotes.default_roles') as $key => [$name, $permissions]) {
            DB::table('roles')->insert([
                'key' => $key, 'name' => $name, 'permissions' => json_encode($permissions),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
