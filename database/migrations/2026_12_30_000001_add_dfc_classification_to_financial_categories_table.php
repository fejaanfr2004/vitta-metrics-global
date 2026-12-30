<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_categories', function (Blueprint $table) {
            $table->string('dfc_classification', 20)
                ->nullable()
                ->after('dre_classification');

            $table->index(
                ['unit_id', 'dfc_classification'],
                'financial_categories_unit_dfc_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('financial_categories', function (Blueprint $table) {
            $table->dropIndex('financial_categories_unit_dfc_index');
            $table->dropColumn('dfc_classification');
        });
    }
};
