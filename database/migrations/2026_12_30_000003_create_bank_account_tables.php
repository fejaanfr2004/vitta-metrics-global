<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->unsignedBigInteger('created_by');

            $table->string('account_name', 120);
            $table->string('bank_name', 120);
            $table->string('account_holder_name', 160)->nullable();

            // The model encrypts this value before database storage.
            $table->text('account_number_encrypted')->nullable();
            $table->char('account_number_last4', 4)->nullable();

            $table->string('account_type', 20)->default('other');
            $table->char('currency', 3);

            // Signed balance supports accounts with an overdraft balance.
            $table->decimal('opening_balance', 14, 2)->default(0);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['unit_id', 'id'],
                'bank_accounts_unit_id_unique'
            );

            $table->index(
                ['unit_id', 'is_active'],
                'bank_accounts_unit_active_index'
            );

            $table->index(
                ['unit_id', 'currency'],
                'bank_accounts_unit_currency_index'
            );

            $table->foreign(
                ['unit_id', 'created_by'],
                'bank_accounts_creator_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });

        Schema::create('bank_account_audit_events', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('bank_account_id');
            $table->unsignedBigInteger('recorded_by');

            $table->string('action', 30);
            $table->json('changed_fields')->nullable();
            $table->timestamp('occurred_at');

            $table->timestamps();

            $table->index(
                ['unit_id', 'bank_account_id', 'occurred_at'],
                'bank_account_audit_account_occurred_index'
            );

            $table->index(
                ['unit_id', 'occurred_at'],
                'bank_account_audit_unit_occurred_index'
            );

            $table->foreign(
                ['unit_id', 'bank_account_id'],
                'bank_account_audit_account_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('bank_accounts')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'recorded_by'],
                'bank_account_audit_recorder_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_account_audit_events');
        Schema::dropIfExists('bank_accounts');
    }
};
