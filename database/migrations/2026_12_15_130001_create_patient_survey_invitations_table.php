<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_survey_invitations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('appointment_id');
            $table->foreignId('patient_id');

            // Store only a hash for lookup and an encrypted copy for link recovery.
            $table->char('token_hash', 64)->unique();
            $table->longText('token');

            $table->string('status', 20)->default('pending');

            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['unit_id', 'id'],
                'survey_invitations_unit_id_id_unique'
            );

            $table->unique(
                ['unit_id', 'appointment_id'],
                'survey_invitations_unit_appointment_unique'
            );

            $table->index(
                ['unit_id', 'status', 'created_at'],
                'survey_invitations_status_index'
            );

            $table->foreign(
                ['unit_id', 'appointment_id'],
                'survey_invitations_appointment_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('appointments')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'patient_id'],
                'survey_invitations_patient_unit_fk'
            )->references(['unit_id', 'patient_id'])
                ->on('unit_patient')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_survey_invitations');
    }
};
