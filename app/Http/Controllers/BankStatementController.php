<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\BankStatementImport;
use App\Models\BankStatementReconciliationEvent;
use App\Models\FinancialPayment;
use App\Models\BankStatementTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BankStatementController extends Controller
{
    private function activeUnit(Request $request, int $unit)
    {
        $activeUnit = $request->attributes->get('activeUnit');

        abort_unless($activeUnit && (int) $activeUnit->id === $unit, 404);
        abort_unless($request->user()->can('finance.view'), 403);

        return $activeUnit;
    }

    private function accountForUnit(int $unit, int $account): BankAccount
    {
        return BankAccount::query()
            ->where('unit_id', $unit)
            ->whereKey($account)
            ->firstOrFail();
    }

    public function index(Request $request, int $unit, int $account)
    {
        $activeUnit = $this->activeUnit($request, $unit);
        $bankAccount = $this->accountForUnit($activeUnit->id, $account);

        $imports = BankStatementImport::query()
            ->where('unit_id', $activeUnit->id)
            ->where('bank_account_id', $bankAccount->id)
            ->with('importer:id,name')
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (BankStatementImport $import) => [
                'id' => $import->id,
                'filename' => $import->original_filename,
                'total_rows' => $import->total_rows,
                'imported_rows' => $import->imported_rows,
                'duplicate_rows' => $import->duplicate_rows,
                'failed_rows' => $import->failed_rows,
                'status' => $import->status,
                'imported_by' => $import->importer?->name,
                'created_at' => $import->created_at?->format('Y-m-d H:i'),
            ]);

        $transactions = BankStatementTransaction::query()
            ->where('unit_id', $activeUnit->id)
            ->where('bank_account_id', $bankAccount->id)
            ->with(['matchedPayment.financialEntry', 'matcher:id,name'])
            ->latest('transaction_date')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(function (BankStatementTransaction $transaction) use ($activeUnit, $bankAccount) {
                $candidates = collect();

                if ($transaction->match_status === 'unmatched') {
                    $entryType = $transaction->transaction_type === 'credit'
                        ? 'income'
                        : 'expense';

                    $query = FinancialPayment::query()
                        ->where('unit_id', $activeUnit->id)
                        ->where('payment_method', 'bank_transfer')
                        ->whereDate('paid_on', $transaction->transaction_date->toDateString())
                        ->where('amount', $transaction->amount)
                        ->whereDoesntHave('statementTransactions')
                        ->whereHas('financialEntry', function ($entryQuery) use ($entryType, $bankAccount) {
                            $entryQuery->where('entry_type', $entryType)
                                ->where('currency', $bankAccount->currency);
                        });

                    if ($transaction->reference !== null && trim($transaction->reference) !== '') {
                        $reference = mb_strtolower(trim($transaction->reference));
                        $query->whereRaw('LOWER(TRIM(reference)) = ?', [$reference]);
                    }

                    $candidates = $query->with('financialEntry:id,description,counterparty,reference,entry_type,currency')
                        ->orderBy('id')
                        ->limit(10)
                        ->get()
                        ->map(fn (FinancialPayment $payment) => [
                            'id' => $payment->id,
                            'amount' => $payment->amount,
                            'paid_on' => $payment->paid_on->toDateString(),
                            'reference' => $payment->reference,
                            'entry_description' => $payment->financialEntry?->description,
                            'counterparty' => $payment->financialEntry?->counterparty,
                            'entry_type' => $payment->financialEntry?->entry_type,
                            'currency' => $payment->financialEntry?->currency,
                        ]);
                }

                return [
                    'id' => $transaction->id,
                    'transaction_date' => $transaction->transaction_date->toDateString(),
                    'description' => $transaction->description,
                    'reference' => $transaction->reference,
                    'amount' => $transaction->amount,
                    'transaction_type' => $transaction->transaction_type,
                    'match_status' => $transaction->match_status,
                    'matched_payment' => $transaction->matchedPayment ? [
                        'id' => $transaction->matchedPayment->id,
                        'amount' => $transaction->matchedPayment->amount,
                        'paid_on' => $transaction->matchedPayment->paid_on->toDateString(),
                        'reference' => $transaction->matchedPayment->reference,
                        'entry_description' => $transaction->matchedPayment->financialEntry?->description,
                    ] : null,
                    'matched_by' => $transaction->matcher?->name,
                    'matched_at' => $transaction->matched_at?->format('Y-m-d H:i'),
                    'candidates' => $candidates,
                ];
            });

        return inertia('Clinic/Finance/BankStatements', [
            'unit' => $activeUnit->only(['id', 'name']),
            'account' => [
                'id' => $bankAccount->id,
                'account_name' => $bankAccount->account_name,
                'bank_name' => $bankAccount->bank_name,
                'currency' => $bankAccount->currency,
                'masked_account_number' => $bankAccount->masked_account_number,
                'is_active' => $bankAccount->is_active,
            ],
            'imports' => $imports,
            'transactions' => $transactions,
            'canImportStatements' => $request->user()->can(
                'finance.import_bank_statements'
            ),
            'canReconcileStatements' => $request->user()->can(
                'finance.reconcile_bank_statements'
            ),
        ]);
    }

    public function store(Request $request, int $unit, int $account)
    {
        $activeUnit = $this->activeUnit($request, $unit);

        abort_unless(
            $request->user()->can('finance.import_bank_statements'),
            403
        );

        $bankAccount = $this->accountForUnit($activeUnit->id, $account);

        abort_unless($bankAccount->is_active, 403, 'This bank account is inactive.');

        $validated = $request->validate([
            'statement' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = $validated['statement'];
        $fileHash = hash_file('sha256', $file->getRealPath());

        $alreadyImported = BankStatementImport::query()
            ->where('unit_id', $activeUnit->id)
            ->where('bank_account_id', $bankAccount->id)
            ->where('file_hash', $fileHash)
            ->exists();

        if ($alreadyImported) {
            return back()->withErrors([
                'statement' => 'This exact statement file has already been imported for this bank account.',
            ]);
        }

        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return back()->withErrors([
                'statement' => 'The uploaded CSV file could not be read.',
            ]);
        }

        $headers = fgetcsv($handle);

        if (! is_array($headers)) {
            fclose($handle);

            return back()->withErrors([
                'statement' => 'The CSV file is empty.',
            ]);
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(
            fn ($header) => strtolower(trim((string) $header)),
            $headers
        );

        $requiredHeaders = ['date', 'description', 'reference', 'debit', 'credit'];

        if ($headers !== $requiredHeaders) {
            fclose($handle);

            return back()->withErrors([
                'statement' => 'CSV headers must be exactly: date,description,reference,debit,credit',
            ]);
        }

        $rows = [];
        $failedRows = 0;
        $totalRows = 0;
        $lineNumber = 1;

        while (($record = fgetcsv($handle)) !== false) {
            $lineNumber++;

            if ($record === [null] || $record === []) {
                continue;
            }

            $totalRows++;

            if ($totalRows > 5000) {
                $failedRows++;
                continue;
            }

            if (count($record) !== count($requiredHeaders)) {
                $failedRows++;
                continue;
            }

            $row = array_combine($requiredHeaders, array_map(
                fn ($value) => trim((string) $value),
                $record
            ));

            $date = $row['date'];
            $description = $row['description'];
            $reference = $row['reference'];
            $debit = $row['debit'];
            $credit = $row['credit'];

            try {
                $parsedDate = Carbon::createFromFormat('!Y-m-d', $date);
                $validDate = $parsedDate && $parsedDate->format('Y-m-d') === $date;
            } catch (\Throwable) {
                $validDate = false;
                $parsedDate = null;
            }

            $validDebit = $debit === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $debit);
            $validCredit = $credit === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $credit);
            $debitValue = $debit === '' ? 0 : (float) $debit;
            $creditValue = $credit === '' ? 0 : (float) $credit;

            if (
                ! $validDate
                || ! $validDebit
                || ! $validCredit
                || $description === ''
                || strlen($description) > 500
                || strlen($reference) > 120
                || ($debitValue <= 0 && $creditValue <= 0)
                || ($debitValue > 0 && $creditValue > 0)
            ) {
                $failedRows++;
                continue;
            }

            $type = $debitValue > 0 ? 'debit' : 'credit';
            $amount = $type === 'debit' ? $debit : $credit;
            $canonicalAmount = number_format((float) $amount, 2, '.', '');

            $fingerprint = hash('sha256', implode('|', [
                $parsedDate->toDateString(),
                mb_strtolower($description),
                mb_strtolower($reference),
                $type,
                $canonicalAmount,
            ]));

            $rows[] = [
                'transaction_date' => $parsedDate->toDateString(),
                'description' => $description,
                'reference' => $reference !== '' ? $reference : null,
                'amount' => $canonicalAmount,
                'transaction_type' => $type,
                'fingerprint' => $fingerprint,
            ];
        }

        fclose($handle);


        if ($totalRows === 0) {
            return back()->withErrors([
                'statement' => 'The CSV file contains no transaction rows.',
            ]);
        }

        $importedRows = 0;
        $duplicateRows = 0;

        DB::transaction(function () use (
            $activeUnit,
            $bankAccount,
            $request,
            $file,
            $fileHash,
            $rows,
            $totalRows,
            $failedRows,
            &$importedRows,
            &$duplicateRows
        ) {
            $import = BankStatementImport::create([
                'unit_id' => $activeUnit->id,
                'bank_account_id' => $bankAccount->id,
                'imported_by' => $request->user()->id,
                'original_filename' => basename($file->getClientOriginalName()),
                'file_hash' => $fileHash,
                'total_rows' => $totalRows,
                'imported_rows' => 0,
                'duplicate_rows' => 0,
                'failed_rows' => $failedRows,
                'status' => 'processing',
            ]);

            foreach ($rows as $row) {
                $exists = BankStatementTransaction::query()
                    ->where('unit_id', $activeUnit->id)
                    ->where('bank_account_id', $bankAccount->id)
                    ->where('fingerprint', $row['fingerprint'])
                    ->exists();

                if ($exists) {
                    $duplicateRows++;
                    continue;
                }

                BankStatementTransaction::create([
                    'unit_id' => $activeUnit->id,
                    'bank_account_id' => $bankAccount->id,
                    'bank_statement_import_id' => $import->id,
                    ...$row,
                    'match_status' => 'unmatched',
                ]);

                $importedRows++;
            }

            $import->update([
                'imported_rows' => $importedRows,
                'duplicate_rows' => $duplicateRows,
                'status' => $failedRows > 0 ? 'completed_with_errors' : 'completed',
            ]);
        });

        return back()->with(
            'success',
            "Statement imported: {$importedRows} new, {$duplicateRows} duplicate, {$failedRows} invalid rows. Currency: {$bankAccount->currency}."
        );
    }


    public function confirmMatch(Request $request, int $unit, int $account, int $transaction)
    {
        $activeUnit = $this->activeUnit($request, $unit);

        abort_unless(
            $request->user()->can('finance.reconcile_bank_statements'),
            403
        );

        $bankAccount = $this->accountForUnit($activeUnit->id, $account);

        $validated = $request->validate([
            'payment_id' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use (
            $activeUnit,
            $bankAccount,
            $request,
            $transaction,
            $validated
        ) {
            $statementTransaction = BankStatementTransaction::query()
                ->where('unit_id', $activeUnit->id)
                ->where('bank_account_id', $bankAccount->id)
                ->whereKey($transaction)
                ->lockForUpdate()
                ->firstOrFail();

            if ($statementTransaction->match_status === 'matched') {
                throw ValidationException::withMessages([
                    'payment_id' => 'This statement transaction is already matched.',
                ]);
            }

            $payment = FinancialPayment::query()
                ->where('unit_id', $activeUnit->id)
                ->whereKey($validated['payment_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $entry = $payment->financialEntry()->firstOrFail();

            $expectedEntryType = $statementTransaction->transaction_type === 'credit'
                ? 'income'
                : 'expense';

            $validReference = $statementTransaction->reference === null
                || trim($statementTransaction->reference) === ''
                || mb_strtolower(trim($statementTransaction->reference))
                    === mb_strtolower(trim((string) $payment->reference));

            $validCandidate = $payment->payment_method === 'bank_transfer'
                && $payment->paid_on->toDateString() === $statementTransaction->transaction_date->toDateString()
                && number_format((float) $payment->amount, 2, '.', '')
                    === number_format((float) $statementTransaction->amount, 2, '.', '')
                && $entry->entry_type === $expectedEntryType
                && $entry->currency === $bankAccount->currency
                && $validReference;

            if (! $validCandidate) {
                throw ValidationException::withMessages([
                    'payment_id' => 'The selected payment does not meet the reconciliation rules.',
                ]);
            }

            $alreadyLinked = BankStatementTransaction::query()
                ->where('unit_id', $activeUnit->id)
                ->where('matched_payment_id', $payment->id)
                ->lockForUpdate()
                ->exists();

            if ($alreadyLinked) {
                throw ValidationException::withMessages([
                    'payment_id' => 'This payment has already been reconciled to another statement row.',
                ]);
            }

            $statementTransaction->update([
                'matched_payment_id' => $payment->id,
                'matched_by' => $request->user()->id,
                'matched_at' => now(),
                'match_status' => 'matched',
            ]);

            BankStatementReconciliationEvent::create([
                'unit_id' => $activeUnit->id,
                'bank_statement_transaction_id' => $statementTransaction->id,
                'financial_payment_id' => $payment->id,
                'recorded_by' => $request->user()->id,
                'action' => 'matched',
                'occurred_at' => now(),
            ]);
        });

        return back()->with('success', 'Statement transaction matched successfully.');
    }

    public function undoMatch(Request $request, int $unit, int $account, int $transaction)
    {
        $activeUnit = $this->activeUnit($request, $unit);

        abort_unless(
            $request->user()->can('finance.reconcile_bank_statements'),
            403
        );

        $bankAccount = $this->accountForUnit($activeUnit->id, $account);

        DB::transaction(function () use (
            $activeUnit,
            $bankAccount,
            $request,
            $transaction
        ) {
            $statementTransaction = BankStatementTransaction::query()
                ->where('unit_id', $activeUnit->id)
                ->where('bank_account_id', $bankAccount->id)
                ->whereKey($transaction)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $statementTransaction->match_status !== 'matched'
                || ! $statementTransaction->matched_payment_id
            ) {
                throw ValidationException::withMessages([
                    'transaction' => 'This statement transaction is not currently matched.',
                ]);
            }

            $paymentId = $statementTransaction->matched_payment_id;

            $statementTransaction->update([
                'matched_payment_id' => null,
                'matched_by' => null,
                'matched_at' => null,
                'match_status' => 'unmatched',
            ]);

            BankStatementReconciliationEvent::create([
                'unit_id' => $activeUnit->id,
                'bank_statement_transaction_id' => $statementTransaction->id,
                'financial_payment_id' => $paymentId,
                'recorded_by' => $request->user()->id,
                'action' => 'unmatched',
                'occurred_at' => now(),
            ]);
        });

        return back()->with('success', 'Reconciliation match removed. The payment record was not changed.');
    }

}
