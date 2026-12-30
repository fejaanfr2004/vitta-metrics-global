<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_statement_imports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('bank_account_id');
            $table->unsignedBigInteger('imported_by');
            $table->string('original_filename', 255);
            $table->char('file_hash', 64);
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('duplicate_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->string('status', 20)->default('completed');
            $table->timestamps();

            $table->unique(['unit_id', 'id'], 'bank_statement_imports_unit_id_unique');
            $table->unique(
                ['unit_id', 'bank_account_id', 'file_hash'],
                'bank_statement_imports_file_unique'
            );
            $table->index(['unit_id', 'bank_account_id', 'created_at']);

            $table->foreign(['unit_id', 'bank_account_id'], 'bank_statement_imports_account_fk')
                ->references(['unit_id', 'id'])
                ->on('bank_accounts')
                ->restrictOnDelete();

            $table->foreign(['unit_id', 'imported_by'], 'bank_statement_imports_user_fk')
                ->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });

        Schema::create('bank_statement_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('bank_account_id');
            $table->unsignedBigInteger('bank_statement_import_id');
            $table->date('transaction_date');
            $table->string('description', 500);
            $table->string('reference', 150)->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('transaction_type', 10);
            $table->char('fingerprint', 64);
            $table->string('match_status', 20)->default('unmatched');
            $table->timestamps();

            $table->unique(
                ['unit_id', 'bank_account_id', 'fingerprint'],
                'bank_statement_transactions_fingerprint_unique'
            );
            $table->index(
                ['unit_id', 'bank_account_id', 'transaction_date'],
                'bank_statement_transactions_date_index'
            );
            $table->index(
                ['unit_id', 'bank_account_id', 'match_status'],
                'bank_statement_transactions_status_index'
            );

            $table->foreign(
                ['unit_id', 'bank_account_id'],
                'bank_statement_transactions_account_fk'
            )->references(['unit_id', 'id'])
                ->on('bank_accounts')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'bank_statement_import_id'],
                'bank_statement_transactions_import_fk'
            )->references(['unit_id', 'id'])
                ->on('bank_statement_imports')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statement_transactions');
        Schema::dropIfExists('bank_statement_imports');
    }
};
