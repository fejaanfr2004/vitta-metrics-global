<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\BankAccountAuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BankAccountController extends Controller
{
    private function activeUnit(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit, 404, 'Active clinic not found.');

        return $unit;
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(
            $request->user()->can('finance.manage_bank_accounts'),
            403
        );
    }

    private function recordAudit(
        BankAccount $account,
        int $recordedBy,
        string $action,
        array $changedFields = []
    ): void {
        BankAccountAuditEvent::create([
            'unit_id' => $account->unit_id,
            'bank_account_id' => $account->id,
            'recorded_by' => $recordedBy,
            'action' => $action,
            'changed_fields' => $changedFields,
            'occurred_at' => now(),
        ]);
    }

    private function accountData(BankAccount $account): array
    {
        return [
            'id' => $account->id,
            'account_name' => $account->account_name,
            'bank_name' => $account->bank_name,
            'account_holder_name' => $account->account_holder_name,
            'masked_account_number' => $account->masked_account_number,
            'account_type' => $account->account_type,
            'currency' => $account->currency,
            'opening_balance' => $account->opening_balance,
            'is_active' => $account->is_active,
            'created_at' => $account->created_at?->toDateString(),
        ];
    }

    public function index(Request $request, int $unit)
    {
        $activeUnit = $this->activeUnit($request);

        abort_unless((int) $activeUnit->id === $unit, 404);
        abort_unless($request->user()->can('finance.view'), 403);

        $accounts = BankAccount::query()
            ->where('unit_id', $activeUnit->id)
            ->orderByDesc('is_active')
            ->orderBy('account_name')
            ->get()
            ->map(fn (BankAccount $account) => $this->accountData($account))
            ->values();

        return inertia('Clinic/Finance/BankAccounts', [
            'unit' => $activeUnit->only(['id', 'name']),
            'accounts' => $accounts,
            'canManageBankAccounts' => $request->user()->can(
                'finance.manage_bank_accounts'
            ),
        ]);
    }

    public function store(Request $request, int $unit)
    {
        $activeUnit = $this->activeUnit($request);

        abort_unless((int) $activeUnit->id === $unit, 404);
        $this->authorizeManagement($request);

        $validated = $request->validate([
            'account_name' => ['required', 'string', 'max:120'],
            'bank_name' => ['required', 'string', 'max:120'],
            'account_holder_name' => ['nullable', 'string', 'max:160'],
            'account_number' => [
                'nullable',
                'string',
                'max:40',
                'regex:/^[A-Za-z0-9\s-]+$/',
            ],
            'account_type' => [
                'required',
                Rule::in(['checking', 'savings', 'current', 'other']),
            ],
            'currency' => [
                'required',
                'string',
                'regex:/^[A-Za-z]{3}$/',
            ],
            'opening_balance' => [
                'required',
                'numeric',
                'between:-999999999999.99,999999999999.99',
            ],
        ]);

        $accountNumber = isset($validated['account_number'])
            ? preg_replace('/[\s-]+/', '', $validated['account_number'])
            : null;

        if ($accountNumber !== null && (
            strlen($accountNumber) < 4 || strlen($accountNumber) > 34
        )) {
            return back()->withErrors([
                'account_number' => 'The account number must contain between 4 and 34 characters.',
            ]);
        }

        DB::transaction(function () use (
            $activeUnit,
            $request,
            $validated,
            $accountNumber
        ) {
            $account = BankAccount::create([
                'unit_id' => $activeUnit->id,
                'created_by' => $request->user()->id,
                'account_name' => trim($validated['account_name']),
                'bank_name' => trim($validated['bank_name']),
                'account_holder_name' => isset($validated['account_holder_name'])
                    ? trim($validated['account_holder_name'])
                    : null,
                'account_number_encrypted' => $accountNumber,
                'account_number_last4' => $accountNumber !== null
                    ? substr($accountNumber, -4)
                    : null,
                'account_type' => $validated['account_type'],
                'currency' => strtoupper($validated['currency']),
                'opening_balance' => $validated['opening_balance'],
                'is_active' => true,
            ]);

            $this->recordAudit(
                $account,
                $request->user()->id,
                'created',
                [
                    'account_name',
                    'bank_name',
                    'account_holder_name',
                    'account_number',
                    'account_type',
                    'currency',
                    'opening_balance',
                ]
            );
        });

        return back()->with('success', 'Bank account created successfully.');
    }

    public function update(Request $request, int $unit, int $account)
    {
        $activeUnit = $this->activeUnit($request);

        abort_unless((int) $activeUnit->id === $unit, 404);
        $this->authorizeManagement($request);

        $bankAccount = BankAccount::query()
            ->where('unit_id', $activeUnit->id)
            ->whereKey($account)
            ->firstOrFail();

        $validated = $request->validate([
            'account_name' => ['required', 'string', 'max:120'],
            'bank_name' => ['required', 'string', 'max:120'],
            'account_holder_name' => ['nullable', 'string', 'max:160'],
            'account_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:40',
                'regex:/^[A-Za-z0-9\s-]+$/',
            ],
            'account_type' => [
                'required',
                Rule::in(['checking', 'savings', 'current', 'other']),
            ],
            'currency' => [
                'required',
                'string',
                'regex:/^[A-Za-z]{3}$/',
            ],
            'opening_balance' => [
                'required',
                'numeric',
                'between:-999999999999.99,999999999999.99',
            ],
        ]);

        $accountNumber = null;

        if (array_key_exists('account_number', $validated)) {
            $accountNumber = isset($validated['account_number'])
                ? preg_replace('/[\s-]+/', '', $validated['account_number'])
                : null;

            if ($accountNumber !== null && (
                strlen($accountNumber) < 4 || strlen($accountNumber) > 34
            )) {
                return back()->withErrors([
                    'account_number' => 'The account number must contain between 4 and 34 characters.',
                ]);
            }
        }

        DB::transaction(function () use (
            $bankAccount,
            $request,
            $validated,
            $accountNumber
        ) {
            $bankAccount = BankAccount::query()
                ->where('unit_id', $bankAccount->unit_id)
                ->whereKey($bankAccount->id)
                ->lockForUpdate()
                ->firstOrFail();

            $changedFields = [];

            $values = [
                'account_name' => trim($validated['account_name']),
                'bank_name' => trim($validated['bank_name']),
                'account_holder_name' => isset($validated['account_holder_name'])
                    ? trim($validated['account_holder_name'])
                    : null,
                'account_type' => $validated['account_type'],
                'currency' => strtoupper($validated['currency']),
                'opening_balance' => $validated['opening_balance'],
            ];

            foreach ($values as $field => $value) {
                if ((string) ($bankAccount->{$field} ?? '') !== (string) ($value ?? '')) {
                    $changedFields[] = $field;
                }

                $bankAccount->{$field} = $value;
            }

            if (array_key_exists('account_number', $validated)) {
                if ($accountNumber !== $bankAccount->account_number_encrypted) {
                    $changedFields[] = 'account_number';
                    $bankAccount->account_number_encrypted = $accountNumber;
                    $bankAccount->account_number_last4 = $accountNumber !== null
                        ? substr($accountNumber, -4)
                        : null;
                }
            }

            $bankAccount->save();

            if ($changedFields !== []) {
                $this->recordAudit(
                    $bankAccount,
                    $request->user()->id,
                    'updated',
                    array_values(array_unique($changedFields))
                );
            }
        });

        return back()->with('success', 'Bank account updated successfully.');
    }

    public function updateStatus(Request $request, int $unit, int $account)
    {
        $activeUnit = $this->activeUnit($request);

        abort_unless((int) $activeUnit->id === $unit, 404);
        $this->authorizeManagement($request);

        DB::transaction(function () use ($activeUnit, $account, $request) {
            $bankAccount = BankAccount::query()
                ->where('unit_id', $activeUnit->id)
                ->whereKey($account)
                ->lockForUpdate()
                ->firstOrFail();

            $bankAccount->update([
                'is_active' => ! $bankAccount->is_active,
            ]);

            $this->recordAudit(
                $bankAccount,
                $request->user()->id,
                $bankAccount->is_active ? 'activated' : 'deactivated',
                ['is_active']
            );
        });

        return back()->with('success', 'Bank account status updated.');
    }
}
