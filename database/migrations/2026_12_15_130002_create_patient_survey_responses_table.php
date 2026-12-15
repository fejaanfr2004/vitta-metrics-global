<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_survey_responses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('invitation_id');
            $table->foreignId('patient_id');

            $table->unsignedTinyInteger('nps_score');
            $table->unsignedTinyInteger('satisfaction_score');

            // Patient feedback is encrypted by the Eloquent model.
            $table->text('feedback')->nullable();

            $table->timestamp('submitted_at');

            $table->timestamps();

            $table->unique(
                'invitation_id',
                'survey_responses_invitation_unique'
            );

            $table->index(
                ['unit_id', 'submitted_at'],
                'survey_responses_unit_timeline_index'
            );

            $table->foreign(
                ['unit_id', 'invitation_id'],
                'survey_responses_invitation_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('patient_survey_invitations')
                ->cascadeOnDelete();

            $table->foreign(
                ['unit_id', 'patient_id'],
                'survey_responses_patient_unit_fk'
            )->references(['unit_id', 'patient_id'])
                ->on('unit_patient')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_survey_responses');
    }
};
