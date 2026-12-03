<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un usuario con perfil "caficultor" queda ligado a su registro de productor.
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('producer_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('delivery_notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producer_id')->constrained()->restrictOnDelete();
            $t->foreignId('farm_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('commitment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('variety_id')->nullable()->constrained()->nullOnDelete();
            $t->string('process', 20);
            $t->date('expected_date');
            $t->decimal('expected_kg', 12, 2); // kg en pergamino
            $t->text('notes')->nullable();
            $t->string('status', 20)->default('anunciada');
            $t->foreignId('lot_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('resolved_at')->nullable();
            $t->string('rejection_reason')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_notices');
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('producer_id'));
    }
};
