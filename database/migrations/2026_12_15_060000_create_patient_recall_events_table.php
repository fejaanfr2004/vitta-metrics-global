<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_recall_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->cascadeOnDelete();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('contact_method', 20);
            $table->string('outcome', 30);

            // Outreach notes are encrypted by the model.
            $table->text('notes')->nullable();

            $table->dateTime('contacted_at');
            $table->dateTime('follow_up_at')->nullable();

            $table->timestamps();

            $table->index(['unit_id', 'patient_id', 'contacted_at']);

            // An outreach event must belong to an existing clinic membership.
            $table->foreign(
                ['unit_id', 'patient_id'],
                'patient_recall_events_membership_fk'
            )->references(['unit_id', 'patient_id'])
                ->on('unit_patient')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_recall_events');
    }
};
