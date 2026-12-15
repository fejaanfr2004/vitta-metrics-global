<?php

namespace App\Http\Controllers;

use App\Models\FinancialCategory;
use App\Models\FinancialEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class FinancialEntryController extends Controller
{
    private function activeUnit(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit, 404, 'Active clinic not found.');

        return $unit;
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

    public function index(Request $request)
    {
        $unit = $this->activeUnit($request);

        abort_unless($request->user()->can('finance.view'), 403);

        $validated = $request->validate([
            'type' => ['nullable', Rule::in(['income', 'expense'])],
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $entries = FinancialEntry::query()
            ->where('unit_id', $unit->id)
            ->with([
                'category:id,name,entry_type',
                'creator:id,name',
            ])
            ->withSum('payments as paid_total', 'amount')
            ->when(
                $validated['type'] ?? null,
                fn ($query, $type) => $query->where('entry_type', $type)
            )
            ->when(
                $validated['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($subquery) use ($search) {
                        $subquery
                            ->where('description', 'like', '%' . $search . '%')
                            ->orWhere('counterparty', 'like', '%' . $search . '%')
                            ->orWhere('reference', 'like', '%' . $search . '%');
                    });
                }
            )
            ->when(
                $validated['from'] ?? null,
                fn ($query, $from) => $query->whereDate('entry_date', '>=', $from)
            )
            ->when(
                $validated['to'] ?? null,
                fn ($query, $to) => $query->whereDate('entry_date', '<=', $to)
            )
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $entries->getCollection()->transform(function ($entry) {
            $amountCents = $this->toCents((string) $entry->amount);
            $paidCents = $this->toCents((string) ($entry->paid_total ?? '0.00'));
            $outstandingCents = max(0, $amountCents - $paidCents);

            $entry->setAttribute(
                'total_paid',
                number_format($paidCents / 100, 2, '.', '')
            );

            $entry->setAttribute(
                'outstanding',
                number_format($outstandingCents / 100, 2, '.', '')
            );

            $entry->setAttribute(
                'payment_status',
                $outstandingCents <= 0
                    ? 'paid'
                    : ($paidCents > 0 ? 'partially_paid' : 'unpaid')
            );

            return $entry;
        });

        return Inertia::render('Clinic/Finance/Entries/Index', [
            'unit' => $unit->only(['id', 'name']),
            'entries' => $entries,
            'filters' => [
                'type' => $validated['type'] ?? '',
                'search' => $validated['search'] ?? '',
                'from' => $validated['from'] ?? '',
                'to' => $validated['to'] ?? '',
            ],
            'canCreateEntry' => $request->user()->can('finance.create'),
        ]);
    }

    public function create(Request $request)
    {
        $unit = $this->activeUnit($request);

        abort_unless($request->user()->can('finance.create'), 403);

        $categories = FinancialCategory::query()
            ->where('unit_id', $unit->id)
            ->where('is_active', true)
            ->with([
                'parent:id,name',
            ])
            ->orderBy('entry_type')
            ->orderBy('name')
            ->get([
                'id',
                'parent_id',
                'name',
                'entry_type',
            ]);

        return Inertia::render('Clinic/Finance/Entries/Create', [
            'unit' => $unit->only(['id', 'name']),
            'categories' => $categories,
            'today' => now($unit->timezone ?: config('app.timezone'))->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $unit = $this->activeUnit($request);

        abort_unless($request->user()->can('finance.create'), 403);

        $validated = $request->validate([
            'entry_type' => [
                'required',
                Rule::in(['income', 'expense']),
            ],
            'category_id' => [
                'required',
                'integer',
            ],
            'description' => [
                'required',
                'string',
                'max:500',
            ],
            'counterparty' => [
                'nullable',
                'string',
                'max:180',
            ],
            'reference' => [
                'nullable',
                'string',
                'max:100',
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
            'currency' => [
                'required',
                'string',
                'size:3',
                'regex:/^[A-Z]{3}$/',
            ],
            'entry_date' => [
                'required',
                'date',
            ],
            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:entry_date',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        $category = FinancialCategory::query()
            ->where('unit_id', $unit->id)
            ->whereKey($validated['category_id'])
            ->where('entry_type', $validated['entry_type'])
            ->where('is_active', true)
            ->first();

        if (! $category) {
            throw ValidationException::withMessages([
                'category_id' => 'Choose an active category of the same type belonging to this clinic.',
            ]);
        }

        DB::transaction(function () use ($validated, $unit, $request) {
            $entry = FinancialEntry::create([
                'unit_id' => $unit->id,
                'category_id' => $validated['category_id'],
                'created_by' => $request->user()->id,
                'entry_type' => $validated['entry_type'],
                'description' => trim($validated['description']),
                'counterparty' => isset($validated['counterparty'])
                    ? trim($validated['counterparty'])
                    : null,
                'reference' => isset($validated['reference'])
                    ? trim($validated['reference'])
                    : null,
                'amount' => $validated['amount'],
                'currency' => $validated['currency'],
                'entry_date' => $validated['entry_date'],
                'due_date' => $validated['due_date'] ?? null,
                'status' => 'posted',
                'notes' => $validated['notes'] ?? null,
            ]);

            $entry->auditEvents()->create([
                'unit_id' => $unit->id,
                'recorded_by' => $request->user()->id,
                'action' => 'created',
                'changed_fields' => [
                    'entry_type',
                    'category_id',
                    'description',
                    'counterparty',
                    'reference',
                    'amount',
                    'currency',
                    'entry_date',
                    'due_date',
                    'status',
                ],
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('clinic.finance.entries.index', ['unit' => $unit->id])
            ->with('success', 'Financial entry recorded successfully.');
    }
}
