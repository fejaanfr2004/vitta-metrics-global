<?php

namespace App\Http\Controllers;

use App\Models\DailyCashClosing;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DailyCashClosingController extends Controller
{
    public function index(Request $request, int $unit)
    {
        $activeUnit = $request->attributes->get('activeUnit');

        abort_unless($activeUnit && (int) $activeUnit->id === $unit, 404);
        abort_unless($request->user()->can('finance.view'), 403);

        $timezone = $activeUnit->timezone ?: config('app.timezone');
        $today = CarbonImmutable::now($timezone)->toDateString();

        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
        ]);

        $date = $filters['date'] ?? $today;

        $currencies = DB::table('financial_entries')
            ->where('unit_id', $activeUnit->id)
            ->select('currency')
            ->distinct()
            ->orderBy('currency')
            ->pluck('currency')
            ->merge(
                DB::table('daily_cash_closings')
                    ->where('unit_id', $activeUnit->id)
                    ->distinct()
                    ->pluck('currency')
            )
            ->unique()
            ->sort()
            ->values();

        if ($currencies->isEmpty()) {
            $currencies = collect(['INR']);
        }

        $currency = strtoupper($filters['currency'] ?? $currencies->first());

        $totals = $this->cashTotals($activeUnit->id, $date, $currency);

        $openingCents = 0;
        $cashReceivedCents = $totals['income'];
        $cashPaidOutCents = $totals['expense'];
        $expectedCents = $openingCents + $cashReceivedCents - $cashPaidOutCents;

        $closing = DailyCashClosing::query()
            ->where('unit_id', $activeUnit->id)
            ->whereDate('closing_date', $date)
            ->where('currency', $currency)
            ->with('closer:id,name')
            ->first();

        $history = DailyCashClosing::query()
            ->where('unit_id', $activeUnit->id)
            ->with('closer:id,name')
            ->orderByDesc('closing_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn (DailyCashClosing $item) => [
                'id' => $item->id,
                'closing_date' => $item->closing_date->toDateString(),
                'currency' => $item->currency,
                'opening_cash' => $item->opening_cash,
                'cash_received' => $item->cash_received,
                'cash_paid_out' => $item->cash_paid_out,
                'expected_closing_cash' => $item->expected_closing_cash,
                'counted_closing_cash' => $item->counted_closing_cash,
                'variance' => $item->variance,
                'closed_at' => $item->closed_at?->toIso8601String(),
                'closer' => $item->closer?->name,
            ]);

        return Inertia::render('Clinic/Finance/DailyCashClosing', [
            'unit' => $activeUnit->only(['id', 'name', 'timezone']),
            'today' => $today,
            'date' => $date,
            'currency' => $currency,
            'currencies' => $currencies,
            'cashReceived' => $this->fromCents($cashReceivedCents),
            'cashPaidOut' => $this->fromCents($cashPaidOutCents),
            'expectedClosingCash' => $this->fromCents($expectedCents),
            'existingClosing' => $closing ? [
                'id' => $closing->id,
                'opening_cash' => $closing->opening_cash,
                'cash_received' => $closing->cash_received,
                'cash_paid_out' => $closing->cash_paid_out,
                'expected_closing_cash' => $closing->expected_closing_cash,
                'counted_closing_cash' => $closing->counted_closing_cash,
                'variance' => $closing->variance,
                'notes' => $closing->notes,
                'closed_at' => $closing->closed_at?->toIso8601String(),
                'closer' => $closing->closer?->name,
            ] : null,
            'history' => $history,
            'canCloseCash' => $request->user()->can('finance.close_cash'),
        ]);
    }

    public function store(Request $request, int $unit)
    {
        $activeUnit = $request->attributes->get('activeUnit');

        abort_unless($activeUnit && (int) $activeUnit->id === $unit, 404);
        abort_unless($request->user()->can('finance.close_cash'), 403);

        $validated = $request->validate([
            'closing_date' => ['required', 'date'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'opening_cash' => [
                'required', 'numeric', 'min:0', 'decimal:0,2', 'max:999999999999.99',
            ],
            'counted_closing_cash' => [
                'required', 'numeric', 'min:0', 'decimal:0,2', 'max:999999999999.99',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $timezone = $activeUnit->timezone ?: config('app.timezone');
        $today = CarbonImmutable::now($timezone)->toDateString();

        if ($validated['closing_date'] > $today) {
            throw ValidationException::withMessages([
                'closing_date' => 'A cash closing cannot be recorded for a future date.',
            ]);
        }

        $closing = DB::transaction(function () use ($validated, $activeUnit, $request) {
            $alreadyClosed = DailyCashClosing::query()
                ->where('unit_id', $activeUnit->id)
                ->whereDate('closing_date', $validated['closing_date'])
                ->where('currency', $validated['currency'])
                ->lockForUpdate()
                ->exists();

            if ($alreadyClosed) {
                throw ValidationException::withMessages([
                    'closing_date' => 'A closing already exists for this date and currency.',
                ]);
            }

            $totals = $this->cashTotals(
                $activeUnit->id,
                $validated['closing_date'],
                $validated['currency']
            );

            $openingCents = $this->toCents((string) $validated['opening_cash']);
            $expectedCents = $openingCents + $totals['income'] - $totals['expense'];
            $countedCents = $this->toCents((string) $validated['counted_closing_cash']);
            $varianceCents = $countedCents - $expectedCents;
            $now = now();

            $record = DailyCashClosing::create([
                'unit_id' => $activeUnit->id,
                'closed_by' => $request->user()->id,
                'closing_date' => $validated['closing_date'],
                'currency' => $validated['currency'],
                'opening_cash' => $this->fromCents($openingCents),
                'cash_received' => $this->fromCents($totals['income']),
                'cash_paid_out' => $this->fromCents($totals['expense']),
                'expected_closing_cash' => $this->fromCents($expectedCents),
                'counted_closing_cash' => $this->fromCents($countedCents),
                'variance' => $this->fromCents($varianceCents),
                'notes' => $validated['notes'] ?? null,
                'closed_at' => $now,
            ]);

            $record->auditEvents()->create([
                'unit_id' => $activeUnit->id,
                'recorded_by' => $request->user()->id,
                'action' => 'closed',
                'changed_fields' => [
                    'closing_date' => $validated['closing_date'],
                    'currency' => $validated['currency'],
                    'opening_cash' => $this->fromCents($openingCents),
                    'cash_received' => $this->fromCents($totals['income']),
                    'cash_paid_out' => $this->fromCents($totals['expense']),
                    'expected_closing_cash' => $this->fromCents($expectedCents),
                    'counted_closing_cash' => $this->fromCents($countedCents),
                    'variance' => $this->fromCents($varianceCents),
                ],
                'occurred_at' => $now,
            ]);

            return $record;
        });

        return redirect()
            ->route('clinic.finance.daily-cash-closing.index', [
                'unit' => $activeUnit->id,
                'date' => $closing->closing_date->toDateString(),
                'currency' => $closing->currency,
            ])
            ->with('success', 'Daily cash closing recorded successfully.');
    }

    private function cashTotals(int $unitId, string $date, string $currency): array
    {
        $payments = DB::table('financial_payments')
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
            ->where('financial_payments.unit_id', $unitId)
            ->where('financial_entries.unit_id', $unitId)
            ->whereDate('financial_payments.paid_on', $date)
            ->where('financial_payments.payment_method', 'cash')
            ->where('financial_entries.currency', $currency)
            ->selectRaw('financial_entries.entry_type, SUM(financial_payments.amount) AS total')
            ->groupBy('financial_entries.entry_type')
            ->get();

        $totals = ['income' => 0, 'expense' => 0];

        foreach ($payments as $payment) {
            if (array_key_exists($payment->entry_type, $totals)) {
                $totals[$payment->entry_type] = $this->toCents((string) $payment->total);
            }
        }

        return $totals;
    }

    private function toCents(string $amount): int
    {
        $amount = trim($amount);

        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw new \InvalidArgumentException('Invalid decimal amount.');
        }

        return ((int) $matches[1] * 100)
            + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    private function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign
            . intdiv($absolute, 100)
            . '.'
            . str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
