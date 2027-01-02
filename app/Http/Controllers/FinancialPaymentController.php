<?php

namespace App\Http\Controllers;

use App\Models\FinancialEntry;
use App\Models\FinancialPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class FinancialPaymentController extends Controller
{
    private function activeUnit(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit, 404, 'Active clinic not found.');

        return $unit;
    }

    public function show(Request $request, int $unit, int $entry)
    {
        $activeUnit = $this->activeUnit($request);

        abort_unless((int) $activeUnit->id === $unit, 404);

        abort_unless($request->user()->can('finance.view'), 403);

        $financialEntry = FinancialEntry::query()
            ->where('unit_id', $activeUnit->id)
            ->with([
                'category:id,name,entry_type',
                'creator:id,name',
                'payments' => fn ($query) => $query
                    ->with('recorder:id,name')
                    ->withCount('statementTransactions')
                    ->orderByDesc('paid_on')
                    ->orderByDesc('id'),
            ])
            ->findOrFail($entry);

        $paidCents = $financialEntry->payments->sum(
            fn ($payment) => $this->toCents((string) $payment->amount)
        );

        $amountCents = $this->toCents((string) $financialEntry->amount);
        $outstandingCents = max(0, $amountCents - $paidCents);

        return Inertia::render('Clinic/Finance/Entries/Show', [
            'unit' => $activeUnit->only(['id', 'name']),
            'today' => now($activeUnit->timezone ?: config('app.timezone'))->toDateString(),
            'entry' => [
                'id' => $financialEntry->id,
                'description' => $financialEntry->description,
                'counterparty' => $financialEntry->counterparty,
                'reference' => $financialEntry->reference,
                'entry_type' => $financialEntry->entry_type,
                'category' => $financialEntry->category?->name,
                'amount' => $financialEntry->amount,
                'currency' => $financialEntry->currency,
                'entry_date' => $financialEntry->entry_date?->toDateString(),
                'due_date' => $financialEntry->due_date?->toDateString(),
                'creator' => $financialEntry->creator?->name,
                'total_paid' => number_format($paidCents / 100, 2, '.', ''),
                'outstanding' => number_format($outstandingCents / 100, 2, '.', ''),
                'payment_status' => $outstandingCents <= 0
                    ? 'paid'
                    : ($paidCents > 0 ? 'partially_paid' : 'unpaid'),
            ],
            'payments' => $financialEntry->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'paid_on' => $payment->paid_on?->toDateString(),
                'payment_method' => $payment->payment_method,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'recorder' => $payment->recorder?->name,
                'is_reconciled' => $payment->statement_transactions_count > 0,
            ])->values(),
            'canRecordPayments' => $request->user()->can('finance.record_payments')
                && $outstandingCents > 0,
            'canEditPayments' => $request->user()->can('finance.record_payments'),
        ]);
    }

    private function toCents(string $amount): int
    {
        $amount = trim($amount);

        if (! preg_match('/^(\\d+)(?:\\.(\\d{1,2}))?$/', $amount, $matches)) {
            throw new \InvalidArgumentException('Invalid decimal amount.');
        }

        $whole = (int) $matches[1];
        $fraction = (int) str_pad($matches[2] ?? '', 2, '0');

        return ($whole * 100) + $fraction;
    }

    public function store(Request $request, int $unit, int $entry)
    {
        $activeUnit = $this->activeUnit($request);

        abort_unless((int) $activeUnit->id === $unit, 404);

        abort_unless($request->user()->can('finance.record_payments'), 403);

        $validated = $request->validate([
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
            'paid_on' => [
                'required',
                'date',
            ],
            'payment_method' => [
                'nullable',
                Rule::in([
                    'cash',
                    'card',
                    'bank_transfer',
                    'cheque',
                    'other',
                ]),
            ],
            'reference' => [
                'nullable',
                'string',
                'max:100',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        DB::transaction(function () use (
            $validated,
            $activeUnit,
            $request,
            $entry
        ) {
            $financialEntry = FinancialEntry::query()
                ->where('unit_id', $activeUnit->id)
                ->whereKey($entry)
                ->lockForUpdate()
                ->firstOrFail();

            $totalPaidCents = $this->toCents(
                (string) $financialEntry->payments()->sum('amount')
            );

            $outstandingCents = $this->toCents(
                (string) $financialEntry->amount
            ) - $totalPaidCents;

            $paymentAmountCents = $this->toCents(
                (string) $validated['amount']
            );

            if ($outstandingCents <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'This transaction has already been fully paid.',
                ]);
            }

            if ($paymentAmountCents > $outstandingCents) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment cannot exceed the outstanding balance of '
                        . number_format($outstandingCents / 100, 2, '.', '')
                        . ' ' . $financialEntry->currency . '.',
                ]);
            }

            $payment = $financialEntry->payments()->create([
                'unit_id' => $activeUnit->id,
                'recorded_by' => $request->user()->id,
                'amount' => $validated['amount'],
                'paid_on' => $validated['paid_on'],
                'payment_method' => $validated['payment_method'] ?? null,
                'reference' => isset($validated['reference'])
                    ? trim($validated['reference'])
                    : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $financialEntry->auditEvents()->create([
                'unit_id' => $activeUnit->id,
                'recorded_by' => $request->user()->id,
                'action' => 'payment_recorded',
                'changed_fields' => [
                    'payment_id' => $payment->id,
                    'amount' => $payment->amount,
                    'paid_on' => $payment->paid_on->toDateString(),
                    'payment_method' => $payment->payment_method,
                ],
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('clinic.finance.entries.show', [
                'unit' => $activeUnit->id,
                'entry' => $entry,
            ])
            ->with('success', 'Payment recorded successfully.');
    }


    public function update(Request $request, int $unit, int $entry, int $payment)
    {
        $activeUnit = $this->activeUnit($request);

        abort_unless((int) $activeUnit->id === $unit, 404);
        abort_unless($request->user()->can('finance.record_payments'), 403);

        $validated = $request->validate([
            'paid_on' => ['required', 'date'],
            'payment_method' => [
                'nullable',
                Rule::in(['cash', 'card', 'bank_transfer', 'cheque', 'other']),
            ],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use (
            $validated,
            $activeUnit,
            $request,
            $entry,
            $payment
        ) {
            $financialEntry = FinancialEntry::query()
                ->where('unit_id', $activeUnit->id)
                ->whereKey($entry)
                ->lockForUpdate()
                ->firstOrFail();

            $financialPayment = FinancialPayment::query()
                ->where('unit_id', $activeUnit->id)
                ->where('financial_entry_id', $financialEntry->id)
                ->whereKey($payment)
                ->lockForUpdate()
                ->firstOrFail();

            if ($financialPayment->statementTransactions()->exists()) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment is linked to a bank statement and cannot be edited until it is unmatched.',
                ]);
            }

            $financialPayment->fill([
                'paid_on' => $validated['paid_on'],
                'payment_method' => $validated['payment_method'] ?? null,
                'reference' => isset($validated['reference'])
                    ? trim($validated['reference'])
                    : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $changedFields = array_keys($financialPayment->getDirty());

            if (empty($changedFields)) {
                return;
            }

            $financialPayment->save();

            $financialEntry->auditEvents()->create([
                'unit_id' => $activeUnit->id,
                'recorded_by' => $request->user()->id,
                'action' => 'payment_updated',
                'changed_fields' => [
                    'payment_id' => $financialPayment->id,
                    'fields' => $changedFields,
                ],
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('clinic.finance.entries.show', [
                'unit' => $activeUnit->id,
                'entry' => $entry,
            ])
            ->with('success', 'Payment details updated successfully.');
    }

}
