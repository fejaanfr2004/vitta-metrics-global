<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_lead_stage_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('crm_lead_id');
            $table->foreignId('changed_by')->nullable();

            $table->string('from_stage', 40)->nullable();
            $table->string('to_stage', 40);
            $table->timestamp('changed_at');

            $table->timestamps();

            $table->index(
                ['unit_id', 'crm_lead_id', 'changed_at'],
                'crm_lead_histories_timeline_index'
            );

            $table->index(
                ['unit_id', 'changed_by'],
                'crm_lead_histories_actor_index'
            );

            // History must belong to a lead in the same clinic.
            $table->foreign(
                ['unit_id', 'crm_lead_id'],
                'crm_lead_histories_lead_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('crm_leads')
                ->cascadeOnDelete();

            // The actor must have a membership in the same clinic.
            $table->foreign(
                ['unit_id', 'changed_by'],
                'crm_lead_histories_actor_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_lead_stage_histories');
    }
};
