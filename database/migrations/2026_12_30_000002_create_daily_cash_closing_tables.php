<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_cash_closings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->unsignedBigInteger('closed_by');

            $table->date('closing_date');
            $table->char('currency', 3);

            $table->decimal('opening_cash', 14, 2);
            $table->decimal('cash_received', 14, 2)->default(0);
            $table->decimal('cash_paid_out', 14, 2)->default(0);
            $table->decimal('expected_closing_cash', 14, 2);
            $table->decimal('counted_closing_cash', 14, 2);
            $table->decimal('variance', 14, 2);

            $table->text('notes')->nullable();

            $table->timestamp('closed_at');

            $table->timestamps();

            $table->unique(
                ['unit_id', 'closing_date', 'currency'],
                'daily_cash_closings_unit_date_currency_unique'
            );

            $table->index(
                ['unit_id', 'closing_date'],
                'daily_cash_closings_unit_date_index'
            );

            $table->foreign(
                ['unit_id', 'closed_by'],
                'daily_cash_closings_closer_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();

            $table->unique(
                ['unit_id', 'id'],
                'daily_cash_closings_unit_id_unique'
            );
        });

        Schema::create('daily_cash_closing_audit_events', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('daily_cash_closing_id');
            $table->unsignedBigInteger('recorded_by');

            $table->string('action', 30);
            $table->json('changed_fields')->nullable();
            $table->timestamp('occurred_at');

            $table->timestamps();

            $table->index(
                ['unit_id', 'daily_cash_closing_id', 'occurred_at'],
                'daily_cash_closing_audit_closing_occurred_index'
            );

            $table->foreign(
                ['unit_id', 'daily_cash_closing_id'],
                'daily_cash_closing_audit_closing_unit_fk'
            )->references(['unit_id', 'id'])
                ->on('daily_cash_closings')
                ->restrictOnDelete();

            $table->foreign(
                ['unit_id', 'recorded_by'],
                'daily_cash_closing_audit_recorder_unit_fk'
            )->references(['unit_id', 'user_id'])
                ->on('unit_user')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_cash_closing_audit_events');
        Schema::dropIfExists('daily_cash_closings');
    }
};
