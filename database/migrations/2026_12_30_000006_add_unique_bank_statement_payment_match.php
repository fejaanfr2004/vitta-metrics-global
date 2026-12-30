<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_statement_transactions', function (Blueprint $table) {
            $table->unique(
                ['unit_id', 'matched_payment_id'],
                'bank_statement_transactions_payment_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('bank_statement_transactions', function (Blueprint $table) {
            $table->dropUnique('bank_statement_transactions_payment_unique');
        });
    }
};
