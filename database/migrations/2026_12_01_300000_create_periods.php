<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** El café requerido cambia por periodos: cada compromiso pertenece a uno. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periods', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->date('starts_at');
            $t->date('ends_at');
            $t->timestamps();
        });
        Schema::table('commitments', function (Blueprint $t) {
            $t->foreignId('period_id')->nullable()->constrained()->restrictOnDelete();
        });

        // Los compromisos que ya existen quedan en un primer periodo (nombre y fechas se pueden editar).
        if (DB::table('commitments')->exists()) {
            $id = DB::table('periods')->insertGetId(['name' => 'Plan Mare Terra 2026-2027', 'starts_at' => '2026-01-01', 'ends_at' => '2027-12-31', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('commitments')->update(['period_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('commitments', fn (Blueprint $t) => $t->dropConstrainedForeignId('period_id'));
        Schema::dropIfExists('periods');
    }
};
