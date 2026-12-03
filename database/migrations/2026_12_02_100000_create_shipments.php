<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Embarques y sus hitos, con las fechas estimadas del plan Mare Terra 2026-2027. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('number')->unique();
            $t->unsignedInteger('lots')->nullable();
            $t->decimal('kg', 12, 2)->nullable(); // kg de excelso
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('shipment_milestones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('number');
            $t->string('name');
            $t->string('responsible', 60);
            $t->date('planned_date');
            $t->date('done_at')->nullable();
            $t->timestamps();
            $t->unique(['shipment_id', 'number']);
        });

        $path = database_path('data/mare_terra.json');
        if (! is_file($path)) {
            return;
        }
        $data = json_decode(file_get_contents($path), true);
        foreach ($data['ships'] as $ship) {
            $id = DB::table('shipments')->insertGetId(['number' => $ship['n'], 'lots' => (int) $ship['lots'], 'kg' => $ship['kg'], 'created_at' => now(), 'updated_at' => now()]);
            foreach ($data['hitos'] as $i => $h) {
                DB::table('shipment_milestones')->insert([
                    'shipment_id' => $id, 'number' => (int) $h['n'], 'name' => $h['name'], 'responsible' => $h['who'],
                    'planned_date' => $ship['dates'][$i], 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_milestones');
        Schema::dropIfExists('shipments');
    }
};
