<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_lead_tag', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('crm_lead_id');
            $table->foreignId('crm_tag_id');

            $table->timestamps();

            $table->unique(
                ['crm_lead_id', 'crm_tag_id'],
                'crm_lead_tag_pair_unique'
            );

            $table->index(
                ['unit_id', 'crm_lead_id'],
                'crm_lead_tag_lead_index'
            );

            $table->index(
                ['unit_id', 'crm_tag_id'],
                'crm_lead_tag_tag_index'
            );

            // Both sides of the relationship must belong to this clinic.
            $table->foreign(
                ['unit_id', 'crm_lead_id'],
                'crm_lead_tag_lead_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('crm_leads')
                ->cascadeOnDelete();

            $table->foreign(
                ['unit_id', 'crm_tag_id'],
                'crm_lead_tag_tag_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('crm_tags')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_lead_tag');
    }
};
