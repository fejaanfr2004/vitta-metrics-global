<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            $table->foreignId('network_id')
                ->nullable()
                ->constrained('networks')
                ->restrictOnDelete();

            $table->foreignId('owner_unit_id')
                ->nullable()
                ->constrained('units')
                ->restrictOnDelete();

            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('sex', 30)->nullable();

            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();

            $table->string('status', 20)->default('active');

            $table->timestamps();

            $table->index(['network_id', 'status']);
            $table->index(['owner_unit_id', 'status']);
            $table->index('email');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
