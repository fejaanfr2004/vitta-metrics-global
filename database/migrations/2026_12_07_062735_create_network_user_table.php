<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_user', function (Blueprint $table) {
            $table->id();

            $table->foreignId('network_id')
                ->constrained('networks')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('status', 20)->default('active');
            $table->timestamp('joined_at')->nullable();

            $table->timestamps();

            $table->unique(['network_id', 'user_id']);
            $table->index(['network_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_user');
    }
};
