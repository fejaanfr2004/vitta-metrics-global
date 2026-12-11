<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('doctor_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('record_date');

            $table->longText('diagnosis');
            $table->longText('symptoms')->nullable();
            $table->longText('clinical_notes')->nullable();
            $table->longText('treatment_plan')->nullable();

            $table->date('follow_up_date')->nullable();

            $table->timestamps();

            $table->index(['unit_id', 'patient_id', 'record_date']);
            $table->index(['doctor_id', 'record_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
