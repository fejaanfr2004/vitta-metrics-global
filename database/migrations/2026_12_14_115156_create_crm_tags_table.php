<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_tags', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('created_by')->nullable();

            $table->string('name', 80);
            $table->string('color', 20)->default('#d4af72');

            $table->timestamps();

            $table->unique(
                ['unit_id', 'name'],
                'crm_tags_unit_name_unique'
            );

            $table->unique(
                ['unit_id', 'id'],
                'crm_tags_unit_id_id_unique'
            );

            $table->index(
                ['unit_id', 'created_by'],
                'crm_tags_creator_index'
            );

            $table->foreign(
                ['unit_id', 'created_by'],
                'crm_tags_creator_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_tags');
    }
};
