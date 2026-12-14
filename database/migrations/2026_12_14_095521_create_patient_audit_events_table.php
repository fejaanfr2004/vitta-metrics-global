<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_audit_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('action', 20);
            $table->json('changed_fields');
            $table->timestamp('occurred_at');

            $table->timestamps();

            $table->index(
                ['unit_id', 'patient_id', 'occurred_at'],
                'patient_audit_unit_patient_occurred_index'
            );

            $table->index(
                ['unit_id', 'occurred_at'],
                'patient_audit_unit_occurred_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_audit_events');
    }
};
