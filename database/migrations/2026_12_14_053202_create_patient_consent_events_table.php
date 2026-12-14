<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_consent_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->string('consent_type', 80);
            $table->string('action', 20);
            $table->string('policy_version', 50);

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('occurred_at');
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['unit_id', 'patient_id', 'consent_type', 'created_at'],
                'patient_consent_patient_timeline_index'
            );

            $table->index(
                ['unit_id', 'created_at'],
                'patient_consent_unit_timeline_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_consent_events');
    }
};
