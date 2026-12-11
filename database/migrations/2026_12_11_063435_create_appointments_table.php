<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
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

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            // All appointment timestamps are stored in UTC.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->string('status', 20)->default('scheduled');
            $table->string('appointment_type', 100)->nullable();

            // These fields contain potentially sensitive health information.
            $table->text('reason')->nullable();
            $table->longText('notes')->nullable();

            $table->timestamps();

            $table->index(['unit_id', 'starts_at']);
            $table->index(['doctor_id', 'starts_at']);
            $table->index(['patient_id', 'starts_at']);
            $table->index(['unit_id', 'status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
