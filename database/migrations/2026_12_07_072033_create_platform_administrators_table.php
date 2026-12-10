<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_administrators', function (Blueprint $table) {
            $table->id();

            // User receiving platform administrator access.
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // User who granted administrator access.
            // Nullable for the initial system bootstrap.
            $table->foreignId('granted_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // User who revoked administrator access.
            $table->foreignId('revoked_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('status', 20)->default('active');

            $table->timestamp('granted_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();

            $table->text('grant_reason')->nullable();
            $table->text('revocation_reason')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'granted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_administrators');
    }
};
