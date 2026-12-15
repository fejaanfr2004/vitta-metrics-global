<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_categories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->unsignedBigInteger('parent_id')->nullable();

            $table->string('name', 120);
            $table->string('entry_type', 20);
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['unit_id', 'id'],
                'financial_categories_unit_id_unique'
            );

            $table->unique(
                ['unit_id', 'name', 'entry_type'],
                'financial_categories_unit_name_type_unique'
            );

            $table->index(
                ['unit_id', 'entry_type', 'is_active'],
                'financial_categories_unit_type_active_index'
            );

            $table->foreign(
                ['unit_id', 'parent_id'],
                'financial_categories_parent_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('financial_categories')
                ->restrictOnDelete();
        });

        Schema::create('financial_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->unsignedBigInteger('category_id');

            $table->unsignedBigInteger('created_by');

            $table->string('entry_type', 20);
            $table->string('description', 500);
            $table->string('counterparty', 180)->nullable();
            $table->string('reference', 100)->nullable();

            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);

            $table->date('entry_date');
            $table->date('due_date')->nullable();

            $table->string('status', 20)->default('posted');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['unit_id', 'id'],
                'financial_entries_unit_id_unique'
            );

            $table->index(
                ['unit_id', 'entry_date'],
                'financial_entries_unit_entry_date_index'
            );

            $table->index(
                ['unit_id', 'entry_type', 'status'],
                'financial_entries_unit_type_status_index'
            );

            $table->index(
                ['unit_id', 'due_date', 'status'],
                'financial_entries_unit_due_status_index'
            );

            $table->index(
                ['unit_id', 'currency', 'entry_date'],
                'financial_entries_unit_currency_date_index'
            );

            $table->foreign(
                ['unit_id', 'category_id'],
                'financial_entries_category_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('financial_categories')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'created_by'],
                'financial_entries_creator_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });

        Schema::create('financial_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->unsignedBigInteger('financial_entry_id');
            $table->unsignedBigInteger('recorded_by');

            $table->decimal('amount', 14, 2);
            $table->date('paid_on');

            $table->string('payment_method', 30)->nullable();
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['unit_id', 'paid_on'],
                'financial_payments_unit_paid_on_index'
            );

            $table->index(
                ['unit_id', 'financial_entry_id'],
                'financial_payments_unit_entry_index'
            );

            $table->foreign(
                ['unit_id', 'financial_entry_id'],
                'financial_payments_entry_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('financial_entries')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'recorded_by'],
                'financial_payments_recorder_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });

        Schema::create('financial_audit_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->unsignedBigInteger('financial_entry_id');
            $table->unsignedBigInteger('recorded_by');

            $table->string('action', 30);
            $table->json('changed_fields')->nullable();
            $table->timestamp('occurred_at');

            $table->timestamps();

            $table->index(
                ['unit_id', 'financial_entry_id', 'occurred_at'],
                'financial_audit_unit_entry_occurred_index'
            );

            $table->index(
                ['unit_id', 'occurred_at'],
                'financial_audit_unit_occurred_index'
            );

            $table->foreign(
                ['unit_id', 'financial_entry_id'],
                'financial_audit_entry_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('financial_entries')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'recorded_by'],
                'financial_audit_recorder_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_audit_events');
        Schema::dropIfExists('financial_payments');
        Schema::dropIfExists('financial_entries');
        Schema::dropIfExists('financial_categories');
    }
};
