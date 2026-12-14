<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_lead_activities', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('crm_lead_id');
            $table->foreignId('created_by')->nullable();

            $table->string('activity_type', 40);
            $table->string('subject', 150)->nullable();

            // Do not store patient medical or clinical information here.
            $table->text('description')->nullable();

            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(
                ['unit_id', 'crm_lead_id', 'created_at'],
                'crm_lead_activities_timeline_index'
            );

            $table->index(
                ['unit_id', 'due_at'],
                'crm_lead_activities_due_index'
            );

            $table->index(
                ['unit_id', 'created_by'],
                'crm_lead_activities_actor_index'
            );

            $table->foreign(
                ['unit_id', 'crm_lead_id'],
                'crm_activities_lead_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('crm_leads')
                ->cascadeOnDelete();

            $table->foreign(
                ['unit_id', 'created_by'],
                'crm_activities_actor_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_lead_activities');
    }
};
