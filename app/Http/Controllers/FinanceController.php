<?php

namespace App\Http\Controllers;

use App\Models\FinancialCategory;
use App\Models\FinancialEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FinanceController extends Controller
{
    private function activeUnit(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit, 404, 'Active clinic not found.');

        return $unit;
    }

    public function index(Request $request)
    {
        $unit = $this->activeUnit($request);

        abort_unless($request->user()->can('finance.view'), 403);

        // Keep each currency separate. Never add INR and USD together.
        $financialSummaries = FinancialEntry::query()
            ->where('financial_entries.unit_id', $unit->id)
            ->select('financial_entries.currency')
            ->selectRaw("
                SUM(
                    CASE WHEN financial_entries.entry_type = 'income'
                    THEN financial_entries.amount ELSE 0 END
                ) AS income_recorded
            ")
            ->selectRaw("
                SUM(
                    CASE WHEN financial_entries.entry_type = 'expense'
                    THEN financial_entries.amount ELSE 0 END
                ) AS expenses_recorded
            ")
            ->selectRaw("
                SUM(
                    CASE WHEN financial_entries.entry_type = 'income'
                    THEN GREATEST(
                        financial_entries.amount - (
                            SELECT COALESCE(SUM(payments.amount), 0)
                            FROM financial_payments AS payments
                            WHERE payments.unit_id = financial_entries.unit_id
                            AND payments.financial_entry_id = financial_entries.id
                        ), 0
                    )
                    ELSE 0 END
                ) AS receivable_outstanding
            ")
            ->selectRaw("
                SUM(
                    CASE WHEN financial_entries.entry_type = 'expense'
                    THEN GREATEST(
                        financial_entries.amount - (
                            SELECT COALESCE(SUM(payments.amount), 0)
                            FROM financial_payments AS payments
                            WHERE payments.unit_id = financial_entries.unit_id
                            AND payments.financial_entry_id = financial_entries.id
                        ), 0
                    )
                    ELSE 0 END
                ) AS payable_outstanding
            ")
            ->selectRaw("
                SUM(
                    CASE WHEN financial_entries.entry_type = 'income'
                    THEN (
                        SELECT COALESCE(SUM(payments.amount), 0)
                        FROM financial_payments AS payments
                        WHERE payments.unit_id = financial_entries.unit_id
                        AND payments.financial_entry_id = financial_entries.id
                    )
                    ELSE 0 END
                ) AS income_received
            ")
            ->selectRaw("
                SUM(
                    CASE WHEN financial_entries.entry_type = 'expense'
                    THEN (
                        SELECT COALESCE(SUM(payments.amount), 0)
                        FROM financial_payments AS payments
                        WHERE payments.unit_id = financial_entries.unit_id
                        AND payments.financial_entry_id = financial_entries.id
                    )
                    ELSE 0 END
                ) AS expenses_paid
            ")
            ->groupBy('financial_entries.currency')
            ->orderBy('financial_entries.currency')
            ->get()
            ->map(fn ($summary) => [
                'currency' => $summary->currency,
                'income_recorded' => (string) $summary->income_recorded,
                'income_received' => (string) $summary->income_received,
                'receivable_outstanding' => (string) $summary->receivable_outstanding,
                'expenses_recorded' => (string) $summary->expenses_recorded,
                'expenses_paid' => (string) $summary->expenses_paid,
                'payable_outstanding' => (string) $summary->payable_outstanding,
            ])
            ->values();

        $recentEntries = FinancialEntry::query()
            ->where('unit_id', $unit->id)
            ->with([
                'category:id,name,entry_type',
                'creator:id,name',
            ])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->limit(12)
            ->get([
                'id',
                'unit_id',
                'category_id',
                'created_by',
                'entry_type',
                'description',
                'counterparty',
                'amount',
                'currency',
                'entry_date',
                'due_date',
                'status',
            ]);

        $categories = FinancialCategory::query()
            ->where('unit_id', $unit->id)
            ->where('is_active', true)
            ->orderBy('entry_type')
            ->orderBy('name')
            ->get(['id', 'name', 'entry_type']);

        return Inertia::render('Clinic/Finance/Index', [
            'unit' => $unit->only(['id', 'name']),
            'financialSummaries' => $financialSummaries,
            'recentEntries' => $recentEntries,
            'categories' => $categories,
            'canCreateEntry' => $request->user()->can('finance.create'),
            'canManageCategories' => $request->user()->can('finance.manage_categories'),
            'canRecordPayments' => $request->user()->can('finance.record_payments'),
            'canViewAudit' => $request->user()->can('finance.view_audit'),
            'canManageBankAccounts' => $request->user()->can('finance.manage_bank_accounts'),
        ]);
    }
}
