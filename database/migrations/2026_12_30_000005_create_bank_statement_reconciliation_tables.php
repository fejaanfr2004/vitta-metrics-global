<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_payments', function (Blueprint $table) {
            $table->unique(
                ['unit_id', 'id'],
                'financial_payments_unit_id_unique'
            );
        });

        Schema::table('bank_statement_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('matched_payment_id')->nullable();
            $table->unsignedBigInteger('matched_by')->nullable();
            $table->timestamp('matched_at')->nullable();

            $table->unique(
                ['unit_id', 'id'],
                'bank_statement_transactions_unit_id_unique'
            );

            $table->index(
                ['unit_id', 'matched_payment_id'],
                'bank_statement_transactions_payment_index'
            );

            $table->foreign(
                ['unit_id', 'matched_payment_id'],
                'bank_statement_transactions_payment_fk'
            )->references(['unit_id', 'id'])
                ->on('financial_payments')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'matched_by'],
                'bank_statement_transactions_matcher_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });

        Schema::create('bank_statement_reconciliation_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('bank_statement_transaction_id');
            $table->unsignedBigInteger('financial_payment_id')->nullable();
            $table->unsignedBigInteger('recorded_by');
            $table->string('action', 20);
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(
                ['unit_id', 'bank_statement_transaction_id', 'occurred_at'],
                'bank_statement_reconciliation_events_history_index'
            );

            $table->foreign(
                ['unit_id', 'bank_statement_transaction_id'],
                'bank_statement_reconciliation_events_transaction_fk'
            )->references(['unit_id', 'id'])
                ->on('bank_statement_transactions')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'financial_payment_id'],
                'bank_statement_reconciliation_events_payment_fk'
            )->references(['unit_id', 'id'])
                ->on('financial_payments')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'recorded_by'],
                'bank_statement_reconciliation_events_user_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statement_reconciliation_events');

        Schema::table('bank_statement_transactions', function (Blueprint $table) {
            $table->dropForeign('bank_statement_transactions_payment_fk');
            $table->dropForeign('bank_statement_transactions_matcher_fk');
            $table->dropIndex('bank_statement_transactions_payment_index');
            $table->dropUnique('bank_statement_transactions_unit_id_unique');

            $table->dropColumn([
                'matched_payment_id',
                'matched_by',
                'matched_at',
            ]);
        });

        Schema::table('financial_payments', function (Blueprint $table) {
            $table->dropUnique('financial_payments_unit_id_unique');
        });
    }
};
