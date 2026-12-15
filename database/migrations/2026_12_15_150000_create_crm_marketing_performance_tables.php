<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_leads', function (Blueprint $table) {
            $table->unsignedBigInteger('crm_campaign_id')->nullable()->after('unit_id');
            $table->index(['unit_id', 'crm_campaign_id'], 'crm_leads_campaign_index');

            $table->foreign(['unit_id', 'crm_campaign_id'], 'crm_leads_campaign_unit_fk')
                ->references(['unit_id', 'id'])
                ->on('crm_campaigns')
                ->restrictOnDelete();
        });

        Schema::create('crm_marketing_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->unsignedBigInteger('crm_campaign_id')->nullable();
            $table->string('source', 100)->nullable();
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->date('spent_on');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'spent_on']);
            $table->index(['unit_id', 'source', 'currency']);

            $table->foreign(['unit_id', 'crm_campaign_id'], 'crm_marketing_expenses_campaign_fk')
                ->references(['unit_id', 'id'])->on('crm_campaigns')->restrictOnDelete();

            $table->foreign(['unit_id', 'recorded_by'], 'crm_marketing_expenses_recorder_fk')
                ->references(['unit_id', 'user_id'])->on('unit_user')->restrictOnDelete();
        });

        Schema::create('crm_marketing_revenues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->unsignedBigInteger('crm_campaign_id');
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->date('received_on');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'received_on']);

            $table->foreign(['unit_id', 'crm_campaign_id'], 'crm_marketing_revenues_campaign_fk')
                ->references(['unit_id', 'id'])->on('crm_campaigns')->restrictOnDelete();

            $table->foreign(['unit_id', 'recorded_by'], 'crm_marketing_revenues_recorder_fk')
                ->references(['unit_id', 'user_id'])->on('unit_user')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_marketing_revenues');
        Schema::dropIfExists('crm_marketing_expenses');

        Schema::table('crm_leads', function (Blueprint $table) {
            $table->dropForeign('crm_leads_campaign_unit_fk');
            $table->dropIndex('crm_leads_campaign_index');
            $table->dropColumn('crm_campaign_id');
        });
    }
};
