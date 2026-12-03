<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cada lote se asigna a un embarque para medir el acopio frente a lo requerido. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lots', fn (Blueprint $t) => $t->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('lots', fn (Blueprint $t) => $t->dropConstrainedForeignId('shipment_id'));
    }
};
