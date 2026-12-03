<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('consulta');
            $t->boolean('active')->default(true);
        });

        Schema::create('producers', function (Blueprint $t) {
            $t->id();
            $t->string('document', 30)->nullable()->unique();
            $t->string('name');
            $t->string('phone', 40)->nullable();
            $t->string('email')->nullable();
            $t->string('municipality')->nullable();
            $t->string('village')->nullable();
            $t->boolean('is_associate')->default(true);
            $t->boolean('is_mtcp')->default(false);
            $t->string('status', 20)->default('postulado');
            $t->date('joined_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('farms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producer_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('municipality')->nullable();
            $t->string('village')->nullable();
            $t->unsignedInteger('altitude')->nullable();
            $t->decimal('coffee_area', 8, 2)->nullable();
            $t->unsignedInteger('trees')->nullable();
            $t->string('varieties')->nullable();
            $t->decimal('annual_production_kg', 12, 2)->nullable();
            $t->text('infrastructure')->nullable();
            $t->timestamps();
        });

        Schema::create('varieties', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('genetics', 2);
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('type', 20)->default('nacional');
            $t->string('country')->nullable();
            $t->string('contact')->nullable();
            $t->string('email')->nullable();
            $t->string('phone', 40)->nullable();
            // Requisitos de compra
            $t->decimal('min_score', 5, 2)->nullable();
            $t->json('processes')->nullable();
            $t->json('genetics')->nullable();
            $t->decimal('max_factor', 6, 2)->nullable();
            $t->decimal('min_humidity', 4, 1)->nullable();
            $t->decimal('max_humidity', 4, 1)->nullable();
            $t->decimal('min_lot_kg', 10, 2)->nullable();
            $t->string('presentation', 20)->nullable();
            $t->string('profile_keywords')->nullable();
            $t->text('specifications')->nullable();
            $t->timestamps();
        });

        Schema::create('commitments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producer_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->date('due_date')->nullable();
            $t->decimal('kg', 12, 2); // kg de excelso
            $t->foreignId('variety_id')->nullable()->constrained()->nullOnDelete();
            $t->string('genetics', 2)->nullable();
            $t->string('process', 20);
            $t->string('recipe')->nullable();
            $t->string('status', 20)->default('vigente');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('lots', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('producer_id')->constrained()->restrictOnDelete();
            $t->foreignId('farm_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('commitment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('variety_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete(); // cliente destino
            $t->string('process', 20)->nullable();
            $t->string('recipe')->nullable();
            $t->string('status', 20)->default('registrado');
            $t->date('received_at')->nullable();
            $t->decimal('parchment_kg', 12, 2)->nullable();
            $t->date('stored_at')->nullable();
            $t->string('location')->nullable();
            $t->string('presentation', 20)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('tech_sheets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lot_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('process_name')->nullable();
            $t->decimal('cherry_kg', 12, 2)->nullable();
            $t->decimal('brix_in', 5, 2)->nullable();
            $t->date('ferment_start')->nullable();
            $t->string('ferment_place')->nullable();
            $t->decimal('ferment_hours', 7, 2)->nullable();
            $t->decimal('ph_final', 4, 2)->nullable();
            $t->decimal('brix_post', 5, 2)->nullable();
            $t->string('drying_technique')->nullable();
            $t->string('drying_place')->nullable();
            $t->unsignedInteger('drying_days')->nullable();
            $t->date('finished_at')->nullable();
            $t->decimal('output_kg', 12, 2)->nullable();
            $t->decimal('humidity', 4, 1)->nullable();
            $t->text('comments')->nullable();
            $t->timestamps();
        });

        Schema::create('lot_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lot_id')->constrained()->cascadeOnDelete();
            $t->string('category', 30);
            $t->string('path');
            $t->string('original_name');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('physical_analyses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lot_id')->constrained()->cascadeOnDelete();
            $t->date('analyzed_at');
            $t->decimal('humidity', 4, 1);
            $t->decimal('density', 7, 2)->nullable();
            $t->decimal('water_activity', 4, 3)->nullable();
            $t->decimal('sample_g', 8, 2);
            $t->decimal('almond_g', 8, 2)->nullable();
            $t->decimal('exportable_g', 8, 2);
            $t->decimal('defects_g', 8, 2)->nullable();
            $t->decimal('broca_pct', 5, 2)->nullable();
            $t->decimal('mesh18', 5, 2)->nullable();
            $t->decimal('mesh17', 5, 2)->nullable();
            $t->decimal('mesh16', 5, 2)->nullable();
            $t->decimal('mesh15', 5, 2)->nullable();
            $t->decimal('mesh14', 5, 2)->nullable();
            $t->decimal('mesh_under', 5, 2)->nullable();
            $t->string('color')->nullable();
            $t->string('smell')->nullable();
            $t->decimal('factor', 7, 2);
            $t->string('analyst');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('sensory_analyses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lot_id')->constrained()->cascadeOnDelete();
            $t->string('source', 20)->default('a-catar');
            $t->string('sample_number', 40)->nullable();
            $t->dateTime('cupped_at');
            $t->string('cupper');
            foreach (['fragrance', 'flavor', 'aftertaste', 'acidity', 'body', 'uniformity', 'balance', 'clean_cup', 'sweetness', 'overall'] as $a) {
                $t->decimal($a, 4, 2)->nullable();
            }
            $t->decimal('defects', 5, 2)->default(0);
            $t->decimal('score', 5, 2);
            $t->text('profile')->nullable();
            $t->string('certificate_url', 500)->nullable();
            $t->string('certificate_path')->nullable();
            $t->timestamps();
            $t->unique(['source', 'sample_number']);
        });

        Schema::create('price_tables', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->boolean('official')->default(false);
            $t->boolean('active')->default(false);
            $t->json('values'); // [rango][concepto][clave] = Cnt/lb
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('market_quotes', function (Blueprint $t) {
            $t->id();
            $t->date('quoted_at');
            $t->decimal('ny', 8, 2);
            $t->decimal('differential', 8, 2);
            $t->decimal('trm', 10, 2);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lot_id')->constrained()->restrictOnDelete();
            $t->foreignId('price_table_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->default('simulada');
            $t->decimal('exportable_kg', 12, 2);
            $t->decimal('price_clb', 10, 2);
            $t->decimal('price_kg', 14, 2); // COP por kg excelso
            $t->decimal('total', 16, 2);
            $t->json('detail');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('approved_at')->nullable();
            $t->dateTime('settled_at')->nullable();
            $t->string('payment_reference')->nullable();
            $t->timestamps();
        });

        Schema::create('allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lot_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->decimal('kg', 12, 2);
            $t->string('status', 20)->default('reservado');
            $t->decimal('sale_clb', 10, 2)->nullable();
            $t->decimal('trm', 10, 2)->nullable();
            $t->string('presentation', 20)->nullable();
            $t->date('reserved_at');
            $t->date('sold_at')->nullable();
            $t->date('dispatched_at')->nullable();
            $t->string('exception_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('value');
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 20);
            $t->string('model', 60);
            $t->string('model_id', 40);
            $t->json('changes')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'settings', 'allocations', 'purchases', 'market_quotes', 'price_tables', 'sensory_analyses', 'physical_analyses', 'lot_files', 'tech_sheets', 'lots', 'commitments', 'customers', 'varieties', 'farms', 'producers'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'active']));
    }
};
