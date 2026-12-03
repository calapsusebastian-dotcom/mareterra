<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ubicaciones donde los fieles de compras reciben el café. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_points', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->string('municipality', 100)->nullable();
            $t->string('address')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        foreach (['users', 'delivery_notices'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->foreignId('purchase_point_id')->nullable()->constrained()->restrictOnDelete());
        }
    }

    public function down(): void
    {
        foreach (['users', 'delivery_notices'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropConstrainedForeignId('purchase_point_id'));
        }
        Schema::dropIfExists('purchase_points');
    }
};
