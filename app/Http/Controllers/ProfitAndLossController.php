<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ProfitAndLossController extends Controller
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
        $now = CarbonImmutable::now($timezone);

        $from = $validated['from']
            ?? $now->startOfMonth()->toDateString();

        $to = $validated['to'] ?? $now->toDateString();

        $query = DB::table('financial_entries')
            ->join('financial_categories as categories', function ($join) {
                $join->on('categories.id', '=', 'financial_entries.category_id')
                    ->on('categories.unit_id', '=', 'financial_entries.unit_id');
            })
            ->leftJoin('financial_categories as parents', function ($join) {
                $join->on('parents.id', '=', 'categories.parent_id')
                    ->on('parents.unit_id', '=', 'categories.unit_id');
            })
            ->where('financial_entries.unit_id', $activeUnit->id)
            ->where('financial_entries.status', 'posted')
            ->whereBetween('financial_entries.entry_date', [$from, $to]);

        if (! empty($validated['currency'])) {
            $query->where(
                'financial_entries.currency',
                strtoupper($validated['currency'])
            );
        }

        $entries = $query
            ->select([
                'financial_entries.id',
                'financial_entries.description',
                'financial_entries.entry_type',
                'financial_entries.amount',
                'financial_entries.currency',
                'financial_entries.entry_date',
                'categories.name as category_name',
                'categories.dre_classification as own_classification',
                'parents.dre_classification as parent_classification',
            ])
            ->selectRaw('
                COALESCE(
                    categories.dre_classification,
                    parents.dre_classification
                ) AS effective_classification
            ')
            ->orderBy('financial_entries.entry_date')
            ->orderBy('financial_entries.id')
            ->get();

        $currenciesQuery = DB::table('financial_entries')
            ->where('unit_id', $activeUnit->id)
            ->where('status', 'posted');

        if (! empty($validated['currency'])) {
            $currenciesQuery->where(
                'currency',
                strtoupper($validated['currency'])
            );
        }

        $currencies = $currenciesQuery
            ->distinct()
            ->orderBy('currency')
            ->pluck('currency')
            ->values();

        $groups = [];

        foreach ($entries as $entry) {
            $currency = $entry->currency;
            $classification = $entry->effective_classification ?: 'unclassified';
            $amountCents = $this->toCents($entry->amount);

            if (! isset($groups[$currency])) {
                $groups[$currency] = [
                    'currency' => $currency,
                    'totals' => [],
                    'unclassified_income_cents' => 0,
                    'unclassified_expense_cents' => 0,
                    'breakdown' => [],
                ];
            }

            $groups[$currency]['totals'][$classification] =
                ($groups[$currency]['totals'][$classification] ?? 0)
                + $amountCents;

            if ($classification === 'unclassified') {
                $key = $entry->entry_type === 'income'
                    ? 'unclassified_income_cents'
                    : 'unclassified_expense_cents';

                $groups[$currency][$key] += $amountCents;
            }

            $groups[$currency]['breakdown'][] = [
                'entry_id' => $entry->id,
                'date' => \Illuminate\Support\Carbon::parse($entry->entry_date)->toDateString(),
                'description' => $entry->description,
                'category' => $entry->category_name,
                'entry_type' => $entry->entry_type,
                'classification' => $classification,
                'amount' => $entry->amount,
            ];
        }

        $currencyReports = collect($groups)
            ->sortKeys()
            ->map(function (array $group) {
                $totals = $group['totals'];

                $amount = fn (string $key): int => $totals[$key] ?? 0;

                $grossRevenue = $amount('revenue');
                $discounts = $amount('discount');
                $netRevenue = $grossRevenue - $discounts;

                $variableCosts = $amount('variable_cost');
                $contributionMargin = $netRevenue - $variableCosts;

                $operatingExpenses =
                    $amount('operating_expense')
                    + $amount('administrative_expense')
                    + $amount('commercial_expense');

                $depreciation = $amount('depreciation_amortization');

                $operatingProfit =
                    $contributionMargin
                    - $operatingExpenses
                    - $depreciation;

                $ebitda = $operatingProfit + $depreciation;

                $netProfit =
                    $operatingProfit
                    + $amount('other_income')
                    - $amount('financial_expense')
                    - $amount('tax');

                $money = fn (int $cents): string => $this->fromCents($cents);

                return [
                    'currency' => $group['currency'],
                    'lines' => [
                        ['key' => 'gross_revenue', 'label' => 'Gross revenue', 'amount' => $money($grossRevenue)],
                        ['key' => 'discounts', 'label' => 'Discounts', 'amount' => $money($discounts)],
                        ['key' => 'net_revenue', 'label' => 'Net revenue', 'amount' => $money($netRevenue)],
                        ['key' => 'variable_costs', 'label' => 'Variable costs', 'amount' => $money($variableCosts)],
                        ['key' => 'contribution_margin', 'label' => 'Contribution margin', 'amount' => $money($contributionMargin)],
                        ['key' => 'operating_expenses', 'label' => 'Operating, administrative and commercial expenses', 'amount' => $money($operatingExpenses)],
                        ['key' => 'depreciation_amortization', 'label' => 'Depreciation and amortization', 'amount' => $money($depreciation)],
                        ['key' => 'operating_profit', 'label' => 'Operating profit', 'amount' => $money($operatingProfit)],
                        ['key' => 'ebitda', 'label' => 'EBITDA', 'amount' => $money($ebitda)],
                        ['key' => 'other_income', 'label' => 'Other income', 'amount' => $money($amount('other_income'))],
                        ['key' => 'financial_expenses', 'label' => 'Financial expenses', 'amount' => $money($amount('financial_expense'))],
                        ['key' => 'taxes', 'label' => 'Taxes', 'amount' => $money($amount('tax'))],
                        ['key' => 'net_profit', 'label' => 'Net profit', 'amount' => $money($netProfit)],
                    ],
                    'unclassified' => [
                        'income' => $money($group['unclassified_income_cents']),
                        'expenses' => $money($group['unclassified_expense_cents']),
                    ],
                    'has_unclassified' =>
                        $group['unclassified_income_cents'] > 0
                        || $group['unclassified_expense_cents'] > 0,
                    'breakdown' => $group['breakdown'],
                ];
            })
            ->values();

        return Inertia::render('Clinic/Finance/ProfitAndLoss', [
            'unit' => $activeUnit->only(['id', 'name']),
            'filters' => [
                'from' => $from,
                'to' => $to,
                'currency' => $validated['currency'] ?? '',
            ],
            'currencies' => $currencies,
            'reports' => $currencyReports,
        ]);
    }

    private function toCents(string|int|float $amount): int
    {
        $value = (string) $amount;
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '-');

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');

        $cents = ((int) $whole * 100)
            + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $negative ? -$cents : $cents;
    }

    private function fromCents(int $cents): string
    {
        $negative = $cents < 0;
        $absolute = abs($cents);
        $whole = intdiv($absolute, 100);
        $fraction = str_pad(
            (string) ($absolute % 100),
            2,
            '0',
            STR_PAD_LEFT
        );

        return ($negative ? '-' : '') . $whole . '.' . $fraction;
    }
}
