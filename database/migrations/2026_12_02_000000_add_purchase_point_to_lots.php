<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** El lote queda ligado a la ubicación de compra donde se recibió, para ver el inventario por ubicación. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lots', fn (Blueprint $t) => $t->foreignId('purchase_point_id')->nullable()->constrained()->nullOnDelete());

        // Lotes que ya tenían una entrega con ubicación, o cuyo texto de ubicación coincide con el nombre de una.
        foreach (DB::table('delivery_notices')->whereNotNull('lot_id')->whereNotNull('purchase_point_id')->get() as $n) {
            DB::table('lots')->where('id', $n->lot_id)->update(['purchase_point_id' => $n->purchase_point_id]);
        }
        foreach (DB::table('purchase_points')->get() as $p) {
            DB::table('lots')->whereNull('purchase_point_id')->whereRaw('lower(location) = ?', [mb_strtolower($p->name)])->update(['purchase_point_id' => $p->id]);
        }
    }

    public function down(): void
    {
        Schema::table('lots', fn (Blueprint $t) => $t->dropConstrainedForeignId('purchase_point_id'));
    }
};
