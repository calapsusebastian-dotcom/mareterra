<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Catálogo de recetas: el único lugar donde se crean. Las demás pantallas las toman de aquí. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->string('process', 20)->nullable(); // lavado, honey o natural
            $t->string('ferment_hours', 40)->nullable();
            $t->string('ph', 40)->nullable();
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        $rows = [];
        $path = database_path('data/mare_terra.json');
        if (is_file($path)) {
            foreach (json_decode(file_get_contents($path), true)['procs'] as $p) {
                $rows[$p['name']] = [mb_strtolower($p['fam']), isset($p['ferm']) ? (string) $p['ferm'] : null, isset($p['ph']) ? str_replace('.', ',', (string) $p['ph']) : null];
            }
        } else {
            foreach (config('microlotes.recipes') as $name) {
                $process = str_contains($name, 'Washed') ? 'lavado' : (str_contains($name, 'Honey') ? 'honey' : (str_contains($name, 'Natural') ? 'natural' : null));
                $rows[$name] = [$process, null, null];
            }
        }
        // Recetas que ya estaban en tablas de precios, compromisos o lotes.
        $used = DB::table('commitments')->whereNotNull('recipe')->pluck('recipe')->merge(DB::table('lots')->whereNotNull('recipe')->pluck('recipe'));
        foreach (DB::table('price_tables')->pluck('values') as $values) {
            $used = $used->merge(array_keys(json_decode($values, true)['recipes'] ?? []));
        }
        foreach ($used->filter()->unique() as $name) {
            $rows[$name] ??= [null, null, null];
        }
        foreach ($rows as $name => [$process, $hours, $ph]) {
            DB::table('recipes')->insert(['name' => $name, 'process' => $process, 'ferment_hours' => $hours, 'ph' => $ph, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
