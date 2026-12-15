<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_campaigns', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('created_by')->nullable();

            $table->string('name', 150);
            $table->string('audience', 40);
            $table->string('channel', 20);
            $table->string('subject', 190)->nullable();

            // Campaign message templates are encrypted by the model.
            $table->longText('message');

            $table->string('status', 20)->default('draft');

            $table->timestamps();

            $table->unique(
                ['unit_id', 'id'],
                'crm_campaigns_unit_id_id_unique'
            );

            $table->index(['unit_id', 'created_at']);

            $table->foreign(
                ['unit_id', 'created_by'],
                'crm_campaigns_creator_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_campaigns');
    }
};
