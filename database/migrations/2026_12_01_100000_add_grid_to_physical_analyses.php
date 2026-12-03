<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Campos del formato "Registro análisis especiales". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('physical_analyses', function (Blueprint $t) {
            $t->json('grid')->nullable();
            $t->string('remission_number')->nullable();
            $t->decimal('peeled_g', 8, 2)->nullable();
            $t->decimal('unthreshed_g', 8, 2)->nullable();
            $t->string('huller')->nullable();
            $t->decimal('foreign_g', 8, 2)->nullable();
            $t->string('foreign_what')->nullable();
            $t->decimal('water_activity', 6, 3)->nullable()->change(); // el formato lo pide en %
        });
    }

    public function down(): void
    {
        Schema::table('physical_analyses', fn (Blueprint $t) => $t->dropColumn(['grid', 'remission_number', 'peeled_g', 'unthreshed_g', 'huller', 'foreign_g', 'foreign_what']));
    }
};
