<?php

namespace App\Http\Controllers;

use App\Models\FinancialEntry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class FinancialPositionController extends Controller
{
    public function index(Request $request, int $unit)
    {
        $activeUnit = $request->attributes->get('activeUnit');

        abort_unless($activeUnit && (int) $activeUnit->id === $unit, 404);
        abort_unless($request->user()->can('finance.view'), 403);

        $filters = $request->validate([
            'type' => ['nullable', Rule::in(['receivable', 'payable'])],
            'status' => ['nullable', Rule::in(['all', 'unpaid', 'partially_paid', 'overdue'])],
            'currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $type = $filters['type'] ?? 'receivable';
        $status = $filters['status'] ?? 'all';
        $entryType = $type === 'receivable' ? 'income' : 'expense';
        $today = now($activeUnit->timezone ?: config('app.timezone'))->toDateString();

        $outstandingSql = 'financial_entries.amount > COALESCE((
            SELECT SUM(financial_payments.amount)
            FROM financial_payments
            WHERE financial_payments.unit_id = financial_entries.unit_id
              AND financial_payments.financial_entry_id = financial_entries.id
        ), 0)';

        $baseQuery = FinancialEntry::query()
            ->where('financial_entries.unit_id', $activeUnit->id)
            ->where('financial_entries.entry_type', $entryType)
            ->whereRaw($outstandingSql)
            ->with(['category', 'creator'])
            ->withSum('payments as paid_total', 'amount');

        if (! empty($filters['currency'])) {
            $baseQuery->where('financial_entries.currency', $filters['currency']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $baseQuery->where(function ($query) use ($search) {
                $query->where('financial_entries.description', 'like', "%{$search}%")
                    ->orWhere('financial_entries.counterparty', 'like', "%{$search}%")
                    ->orWhere('financial_entries.reference', 'like', "%{$search}%");
            });
        }

        if ($status === 'overdue') {
            $baseQuery->whereNotNull('financial_entries.due_date')
                ->whereDate('financial_entries.due_date', '<', $today);
        } elseif ($status === 'unpaid') {
            $baseQuery->whereRaw('COALESCE((
                SELECT SUM(financial_payments.amount)
                FROM financial_payments
                WHERE financial_payments.unit_id = financial_entries.unit_id
                  AND financial_payments.financial_entry_id = financial_entries.id
            ), 0) = 0');
        } elseif ($status === 'partially_paid') {
            $baseQuery->whereRaw('COALESCE((
                SELECT SUM(financial_payments.amount)
                FROM financial_payments
                WHERE financial_payments.unit_id = financial_entries.unit_id
                  AND financial_payments.financial_entry_id = financial_entries.id
            ), 0) > 0')
                ->whereRaw('financial_entries.amount > (
                    SELECT SUM(financial_payments.amount)
                    FROM financial_payments
                    WHERE financial_payments.unit_id = financial_entries.unit_id
                      AND financial_payments.financial_entry_id = financial_entries.id
                )');
        }

        $entries = (clone $baseQuery)
            ->orderByRaw('financial_entries.due_date IS NULL')
            ->orderBy('financial_entries.due_date')
            ->orderByDesc('financial_entries.entry_date')
            ->paginate(15)
            ->withQueryString();

        $entries->getCollection()->transform(function (FinancialEntry $entry) use ($today) {
            $amountCents = $this->toCents($entry->amount);
            $paidCents = $this->toCents((string) ($entry->paid_total ?? '0.00'));
            $outstandingCents = max(0, $amountCents - $paidCents);
            $dueDate = $entry->due_date?->format('Y-m-d');
            $isOverdue = $outstandingCents > 0 && $dueDate !== null && $dueDate < $today;

            $entry->setAttribute('total_paid', $this->fromCents($paidCents));
            $entry->setAttribute('outstanding', $this->fromCents($outstandingCents));
            $entry->setAttribute('payment_status', $paidCents <= 0 ? 'unpaid' : 'partially_paid');
            $entry->setAttribute('is_overdue', $isOverdue);
            $entry->setAttribute(
                'days_overdue',
                $isOverdue ? Carbon::parse($dueDate)->diffInDays(Carbon::parse($today)) : 0
            );

            return $entry;
        });

        // Summary totals are calculated independently of the table filters.
        // Each currency remains separate; INR and USD are never added together.
        $summaryEntries = FinancialEntry::query()
            ->where('unit_id', $activeUnit->id)
            ->where('entry_type', $entryType)
            ->whereRaw($outstandingSql)
            ->withSum('payments as paid_total', 'amount')
            ->get(['id', 'amount', 'currency', 'due_date']);

        $currencySummaries = $summaryEntries
            ->groupBy('currency')
            ->map(function ($currencyEntries, $currency) use ($today) {
                $outstandingCents = 0;
                $overdueCents = 0;
                $overdueCount = 0;

                foreach ($currencyEntries as $entry) {
                    $remaining = max(
                        0,
                        $this->toCents($entry->amount) -
                        $this->toCents((string) ($entry->paid_total ?? '0.00'))
                    );

                    $outstandingCents += $remaining;

                    if ($remaining > 0 && $entry->due_date && $entry->due_date->format('Y-m-d') < $today) {
                        $overdueCents += $remaining;
                        $overdueCount++;
                    }
                }

                return [
                    'currency' => $currency,
                    'outstanding' => $this->fromCents($outstandingCents),
                    'overdue' => $this->fromCents($overdueCents),
                    'open_count' => $currencyEntries->count(),
                    'overdue_count' => $overdueCount,
                ];
            })
            ->sortKeys()
            ->values();

        return Inertia::render('Clinic/Finance/ReceivablesPayables', [
            'unit' => [
                'id' => $activeUnit->id,
                'name' => $activeUnit->name,
                'timezone' => $activeUnit->timezone,
            ],
            'type' => $type,
            'status' => $status,
            'search' => $filters['search'] ?? '',
            'currency' => $filters['currency'] ?? '',
            'today' => $today,
            'entries' => $entries,
            'currencySummaries' => $currencySummaries,
        ]);
    }

    private function toCents(string $amount): int
    {
        $amount = trim($amount);

        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw new \InvalidArgumentException('Invalid decimal amount.');
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
