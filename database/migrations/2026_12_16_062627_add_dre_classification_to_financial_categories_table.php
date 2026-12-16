<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_categories', function (Blueprint $table) {
            $table->string('dre_classification', 40)
                ->nullable()
                ->after('entry_type');

            $table->index(
                ['unit_id', 'dre_classification'],
                'financial_categories_unit_dre_classification_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('financial_categories', function (Blueprint $table) {
            $table->dropIndex('financial_categories_unit_dre_classification_index');
            $table->dropColumn('dre_classification');
        });
    }
};
