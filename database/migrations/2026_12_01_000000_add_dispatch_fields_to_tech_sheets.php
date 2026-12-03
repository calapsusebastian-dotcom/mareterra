<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = ['remission_number', 'acatar_code', 'ocaf_number', 'dispatcher_name', 'agency', 'receiver_name', 'pic', 'driver_name', 'driver_document', 'vehicle'];

    public function up(): void
    {
        Schema::table('tech_sheets', function (Blueprint $t) {
            foreach (self::COLUMNS as $column) {
                $t->string($column)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tech_sheets', fn (Blueprint $t) => $t->dropColumn(self::COLUMNS));
    }
};
