<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CashFlowStatementController extends Controller
{
    public function index(Request $request, int $unit)
    {
        $activeUnit = $request->attributes->get('activeUnit');

        abort_unless($activeUnit && (int) $activeUnit->id === $unit, 404);
        abort_unless($request->user()->can('finance.view'), 403);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
        ]);

        $timezone = $activeUnit->timezone ?: config('app.timezone');
        $today = CarbonImmutable::now($timezone)->toDateString();

        $from = $validated['from']
            ?? CarbonImmutable::now($timezone)->startOfMonth()->toDateString();

        $to = $validated['to'] ?? $today;

        $classificationExpression = DB::raw(
            'COALESCE(categories.dfc_classification, parent_categories.dfc_classification)'
        );

        $query = DB::table('financial_payments')
            ->join('financial_entries', function ($join) {
                $join->on(
                    'financial_entries.id',
                    '=',
                    'financial_payments.financial_entry_id'
                )->on(
                    'financial_entries.unit_id',
                    '=',
                    'financial_payments.unit_id'
                );
            })
            ->join('financial_categories as categories', function ($join) {
                $join->on(
                    'categories.id',
                    '=',
                    'financial_entries.category_id'
                )->on(
                    'categories.unit_id',
                    '=',
                    'financial_entries.unit_id'
                );
            })
            ->leftJoin('financial_categories as parent_categories', function ($join) {
                $join->on(
                    'parent_categories.id',
                    '=',
                    'categories.parent_id'
                )->on(
                    'parent_categories.unit_id',
                    '=',
                    'categories.unit_id'
                );
            })
            ->where('financial_payments.unit_id', $activeUnit->id)
            ->where('financial_entries.unit_id', $activeUnit->id)
            ->where('categories.unit_id', $activeUnit->id)
            ->whereBetween('financial_payments.paid_on', [$from, $to]);

        if (! empty($validated['currency'])) {
            $query->where(
                'financial_entries.currency',
                strtoupper($validated['currency'])
            );
        }

        $payments = $query
            ->selectRaw('
                financial_entries.currency AS currency,
                financial_entries.entry_type AS entry_type,
                COALESCE(
                    categories.dfc_classification,
                    parent_categories.dfc_classification
                ) AS dfc_classification,
                SUM(financial_payments.amount) AS total_amount
            ')
            ->groupByRaw('
                financial_entries.currency,
                financial_entries.entry_type,
                COALESCE(
                    categories.dfc_classification,
                    parent_categories.dfc_classification
                )
            ')
            ->orderBy('currency')
            ->get();

        $sections = ['operating', 'investing', 'financing'];

        $summaries = [];

        foreach ($payments as $payment) {
            $currency = $payment->currency;
            $classification = $payment->dfc_classification;
            $amountCents = (int) round((float) $payment->total_amount * 100);

            if (! isset($summaries[$currency])) {
                $summaries[$currency] = [
                    'currency' => $currency,
                    'operating_inflows_cents' => 0,
                    'operating_outflows_cents' => 0,
                    'investing_inflows_cents' => 0,
                    'investing_outflows_cents' => 0,
                    'financing_inflows_cents' => 0,
                    'financing_outflows_cents' => 0,
                    'unclassified_inflows_cents' => 0,
                    'unclassified_outflows_cents' => 0,
                    'net_cash_movement_cents' => 0,
                ];
            }

            $direction = $payment->entry_type === 'income'
                ? 'inflows'
                : 'outflows';

            $section = in_array($classification, $sections, true)
                ? $classification
                : 'unclassified';

            $summaries[$currency]["{$section}_{$direction}_cents"] += $amountCents;

            if ($direction === 'inflows') {
                $summaries[$currency]['net_cash_movement_cents'] += $amountCents;
            } else {
                $summaries[$currency]['net_cash_movement_cents'] -= $amountCents;
            }
        }

        $formatAmount = fn (int $cents): string => number_format(
            $cents / 100,
            2,
            '.',
            ''
        );

        $currencySummaries = collect($summaries)
            ->sortKeys()
            ->map(function (array $summary) use ($formatAmount) {
                foreach (['operating', 'investing', 'financing'] as $section) {
                    $inflows = $summary["{$section}_inflows_cents"];
                    $outflows = $summary["{$section}_outflows_cents"];

                    $summary["{$section}_inflows"] = $formatAmount($inflows);
                    $summary["{$section}_outflows"] = $formatAmount($outflows);
                    $summary["{$section}_net"] = $formatAmount($inflows - $outflows);
                }

                $summary['unclassified_inflows'] = $formatAmount(
                    $summary['unclassified_inflows_cents']
                );
                $summary['unclassified_outflows'] = $formatAmount(
                    $summary['unclassified_outflows_cents']
                );
                $summary['net_cash_movement'] = $formatAmount(
                    $summary['net_cash_movement_cents']
                );

                return $summary;
            })
            ->values();

        $currenciesQuery = DB::table('financial_payments')
            ->join('financial_entries', function ($join) {
                $join->on(
                    'financial_entries.id',
                    '=',
                    'financial_payments.financial_entry_id'
                )->on(
                    'financial_entries.unit_id',
                    '=',
                    'financial_payments.unit_id'
                );
            })
            ->where('financial_payments.unit_id', $activeUnit->id)
            ->where('financial_entries.unit_id', $activeUnit->id);

        $currencies = $currenciesQuery
            ->distinct()
            ->orderBy('financial_entries.currency')
            ->pluck('financial_entries.currency')
            ->values();

        return Inertia::render('Clinic/Finance/CashFlowStatement', [
            'unit' => $activeUnit->only(['id', 'name']),
            'filters' => [
                'from' => $from,
                'to' => $to,
                'currency' => $validated['currency'] ?? '',
            ],
            'currencies' => $currencies,
            'currencySummaries' => $currencySummaries,
            'openingBalanceAvailable' => false,
            'closingBalanceAvailable' => false,
        ]);
    }
}
