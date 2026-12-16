<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CashFlowController extends Controller
{
    public function index(Request $request, int $unit)
    {
        $activeUnit = $request->attributes->get('activeUnit');

        abort_unless($activeUnit && (int) $activeUnit->id === $unit, 404);
        abort_unless($request->user()->can('finance.view'), 403);

        $validated = $request->validate([
            'period' => ['nullable', 'in:daily,weekly,monthly'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
        ]);

        $timezone = $activeUnit->timezone ?: config('app.timezone');

        $today = CarbonImmutable::now($timezone)->toDateString();

        $from = $validated['from']
            ?? CarbonImmutable::now($timezone)->startOfMonth()->toDateString();

        $to = $validated['to'] ?? $today;

        $period = $validated['period'] ?? 'daily';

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
            ->where('financial_payments.unit_id', $activeUnit->id)
            ->where('financial_entries.unit_id', $activeUnit->id)
            ->whereBetween('financial_payments.paid_on', [$from, $to]);

        if (! empty($validated['currency'])) {
            $query->where(
                'financial_entries.currency',
                strtoupper($validated['currency'])
            );
        }

        $payments = $query
            ->selectRaw('
                DATE(financial_payments.paid_on) AS payment_date,
                financial_entries.currency AS currency,
                financial_entries.entry_type AS entry_type,
                SUM(financial_payments.amount) AS total_amount
            ')
            ->groupByRaw('
                DATE(financial_payments.paid_on),
                financial_entries.currency,
                financial_entries.entry_type
            ')
            ->orderBy('payment_date')
            ->get();

        $summaries = [];
        $buckets = [];

        foreach ($payments as $payment) {
            $date = CarbonImmutable::parse($payment->payment_date, $timezone);

            if ($period === 'weekly') {
                $bucketDate = $date->startOfWeek();
                $bucketLabel = $bucketDate->format('d M Y');
                $bucketKey = $bucketDate->toDateString();
            } elseif ($period === 'monthly') {
                $bucketDate = $date->startOfMonth();
                $bucketLabel = $bucketDate->format('M Y');
                $bucketKey = $bucketDate->format('Y-m');
            } else {
                $bucketLabel = $date->format('d M Y');
                $bucketKey = $date->toDateString();
            }

            $currency = $payment->currency;
            $amountCents = (int) round((float) $payment->total_amount * 100);

            if (! isset($summaries[$currency])) {
                $summaries[$currency] = [
                    'currency' => $currency,
                    'income_received_cents' => 0,
                    'expenses_paid_cents' => 0,
                ];
            }

            if (! isset($buckets[$currency][$bucketKey])) {
                $buckets[$currency][$bucketKey] = [
                    'period' => $bucketLabel,
                    'period_key' => $bucketKey,
                    'currency' => $currency,
                    'income_received_cents' => 0,
                    'expenses_paid_cents' => 0,
                ];
            }

            if ($payment->entry_type === 'income') {
                $summaries[$currency]['income_received_cents'] += $amountCents;
                $buckets[$currency][$bucketKey]['income_received_cents'] += $amountCents;
            } else {
                $summaries[$currency]['expenses_paid_cents'] += $amountCents;
                $buckets[$currency][$bucketKey]['expenses_paid_cents'] += $amountCents;
            }
        }

        $currencySummaries = collect($summaries)
            ->sortKeys()
            ->map(fn (array $summary) => [
                'currency' => $summary['currency'],
                'income_received' => number_format(
                    $summary['income_received_cents'] / 100,
                    2,
                    '.',
                    ''
                ),
                'expenses_paid' => number_format(
                    $summary['expenses_paid_cents'] / 100,
                    2,
                    '.',
                    ''
                ),
                'net_cash_flow' => number_format(
                    (
                        $summary['income_received_cents']
                        - $summary['expenses_paid_cents']
                    ) / 100,
                    2,
                    '.',
                    ''
                ),
            ])
            ->values();

        $rows = collect($buckets)
            ->flatMap(fn (array $currencyBuckets) => array_values($currencyBuckets))
            ->sortBy(fn (array $row) => $row['period_key'] . '-' . $row['currency'])
            ->map(fn (array $row) => [
                'period' => $row['period'],
                'period_key' => $row['period_key'],
                'currency' => $row['currency'],
                'income_received' => number_format(
                    $row['income_received_cents'] / 100,
                    2,
                    '.',
                    ''
                ),
                'expenses_paid' => number_format(
                    $row['expenses_paid_cents'] / 100,
                    2,
                    '.',
                    ''
                ),
                'net_cash_flow' => number_format(
                    (
                        $row['income_received_cents']
                        - $row['expenses_paid_cents']
                    ) / 100,
                    2,
                    '.',
                    ''
                ),
            ])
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

        return Inertia::render('Clinic/Finance/CashFlow', [
            'unit' => $activeUnit->only(['id', 'name']),
            'filters' => [
                'period' => $period,
                'from' => $from,
                'to' => $to,
                'currency' => $validated['currency'] ?? '',
            ],
            'currencies' => $currencies,
            'currencySummaries' => $currencySummaries,
            'rows' => $rows,
        ]);
    }
}
