<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_campaign_recipients', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->foreignId('crm_campaign_id');
            $table->foreignId('patient_id');

            $table->string('delivery_status', 20)->default('pending');
            $table->timestamp('delivered_at')->nullable();
            $table->string('failure_reason', 500)->nullable();

            $table->timestamps();

            $table->unique(
                ['crm_campaign_id', 'patient_id'],
                'crm_campaign_recipients_campaign_patient_unique'
            );

            $table->index(
                ['unit_id', 'delivery_status'],
                'crm_campaign_recipients_status_index'
            );

            $table->foreign(
                ['unit_id', 'crm_campaign_id'],
                'crm_campaign_recipients_campaign_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('crm_campaigns')
                ->cascadeOnDelete();

            $table->foreign(
                ['unit_id', 'patient_id'],
                'crm_campaign_recipients_patient_unit_fk'
            )->references(['unit_id', 'patient_id'])
                ->on('unit_patient')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_campaign_recipients');
    }
};
