<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_leads', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('created_by')->nullable();
            $table->foreignId('assigned_to')->nullable();
            $table->foreignId('converted_patient_id')->nullable();

            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();

            $table->string('source', 100)->nullable();
            $table->text('source_details')->nullable();

            $table->string('stage', 40)->default('new_lead');

            // CRM notes must not contain medical or clinical information.
            $table->text('notes')->nullable();
            $table->text('lost_reason')->nullable();

            $table->timestamp('last_contacted_at')->nullable();
            $table->timestamp('converted_at')->nullable();

            $table->timestamps();

            // Composite parent key for clinic-safe child relationships.
            $table->unique(
                ['unit_id', 'id'],
                'crm_leads_unit_id_id_unique'
            );

            $table->index(['unit_id', 'stage']);
            $table->index(['unit_id', 'assigned_to']);
            $table->index(['unit_id', 'created_by']);
            $table->index(['unit_id', 'converted_patient_id']);
            $table->index(['unit_id', 'created_at']);
            $table->index(['unit_id', 'email']);
            $table->index(['unit_id', 'phone']);

            // Creator and assignee must have a membership in this clinic.
            // RESTRICT preserves CRM history if someone tries to remove membership.
            $table->foreign(
                ['unit_id', 'created_by'],
                'crm_leads_creator_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'assigned_to'],
                'crm_leads_assignee_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();

            // A converted patient must be associated with this clinic.
            $table->foreign(
                ['unit_id', 'converted_patient_id'],
                'crm_leads_patient_unit_fk'
            )->references(['unit_id', 'patient_id'])
                ->on('unit_patient')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_leads');
    }
};
