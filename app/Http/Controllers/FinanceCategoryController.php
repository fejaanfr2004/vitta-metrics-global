<?php

namespace App\Http\Controllers;

use App\Models\FinancialCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FinanceCategoryController extends Controller
{
    private function allowedClassifications(string $entryType): array
    {
        return match ($entryType) {
            'income' => [
                'revenue',
                'other_income',
            ],
            'expense' => [
                'discount',
                'variable_cost',
                'operating_expense',
                'administrative_expense',
                'commercial_expense',
                'depreciation_amortization',
                'financial_expense',
                'tax',
            ],
            default => [],
        };
    }

    private function activeUnit(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit, 404, 'Active clinic not found.');

        return $unit;
    }

    private function authorizeCategoryManagement(Request $request): void
    {
        abort_unless($request->user()->can('finance.manage_categories'), 403);
    }

    public function index(Request $request)
    {
        $unit = $this->activeUnit($request);

        abort_unless($request->user()->can('finance.view'), 403);

        $categories = FinancialCategory::query()
            ->where('unit_id', $unit->id)
            ->whereNull('parent_id')
            ->with([
                'children' => fn ($query) => $query
                    ->orderBy('name')
                    ->withCount('entries'),
            ])
            ->withCount('entries')
            ->orderBy('entry_type')
            ->orderBy('name')
            ->get();

        return inertia('Clinic/Finance/Categories', [
            'unit' => $unit->only(['id', 'name']),
            'categories' => $categories,
            'canManageCategories' => $request->user()->can('finance.manage_categories'),
        ]);
    }

    public function store(Request $request, int $unit)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizeCategoryManagement($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
            ],
            'entry_type' => [
                'required',
                Rule::in(['income', 'expense']),
            ],
            'dre_classification' => [
                'nullable',
                'string',
                Rule::in($this->allowedClassifications($request->input('entry_type', ''))),
            ],
            'dfc_classification' => [
                'nullable',
                'string',
                Rule::in(['operating', 'investing', 'financing']),
            ],
            'description' => [
                'nullable',
                'string',
                'max:500',
            ],
            'parent_id' => [
                'nullable',
                'integer',
            ],
        ]);

        $this->validateParent(
            $activeUnit->id,
            $validated['parent_id'] ?? null,
            $validated['entry_type']
        );

        $duplicate = FinancialCategory::query()
            ->where('unit_id', $activeUnit->id)
            ->where('entry_type', $validated['entry_type'])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($validated['name']))])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => 'A category with this name and type already exists in this clinic.',
            ]);
        }

        FinancialCategory::create([
            'unit_id' => $activeUnit->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => trim($validated['name']),
            'entry_type' => $validated['entry_type'],
            'dre_classification' => $validated['dre_classification'] ?? null,
            'dfc_classification' => $validated['dfc_classification'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Financial category created successfully.');
    }

    public function update(Request $request, int $unit, int $category)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizeCategoryManagement($request);

        $financialCategory = FinancialCategory::query()
            ->where('unit_id', $activeUnit->id)
            ->whereKey($category)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
            ],
            'entry_type' => [
                'required',
                Rule::in(['income', 'expense']),
            ],
            'dre_classification' => [
                'nullable',
                'string',
                Rule::in($this->allowedClassifications($request->input('entry_type', ''))),
            ],
            'dfc_classification' => [
                'nullable',
                'string',
                Rule::in(['operating', 'investing', 'financing']),
            ],
            'description' => [
                'nullable',
                'string',
                'max:500',
            ],
            'parent_id' => [
                'nullable',
                'integer',
            ],
        ]);

        $this->validateParent(
            $activeUnit->id,
            $validated['parent_id'] ?? null,
            $validated['entry_type'],
            $financialCategory->id
        );

        if (
            $financialCategory->entry_type !== $validated['entry_type'] &&
            ($financialCategory->children()->exists() || $financialCategory->entries()->exists())
        ) {
            throw ValidationException::withMessages([
                'entry_type' => 'The category type cannot change while it has subcategories or financial entries.',
            ]);
        }

        $duplicate = FinancialCategory::query()
            ->where('unit_id', $activeUnit->id)
            ->where('entry_type', $validated['entry_type'])
            ->whereKeyNot($financialCategory->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($validated['name']))])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => 'A category with this name and type already exists in this clinic.',
            ]);
        }

        if ($financialCategory->children()->exists() && ! empty($validated['parent_id'])) {
            throw ValidationException::withMessages([
                'parent_id' => 'A parent category cannot itself be a subcategory.',
            ]);
        }

        $financialCategory->update([
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => trim($validated['name']),
            'entry_type' => $validated['entry_type'],
            'dre_classification' => $validated['dre_classification'] ?? null,
            'dfc_classification' => $validated['dfc_classification'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Financial category updated successfully.');
    }

    public function updateStatus(Request $request, int $unit, int $category)
    {
        $activeUnit = $this->activeUnit($request);
        $this->authorizeCategoryManagement($request);

        DB::transaction(function () use ($activeUnit, $category) {
            $financialCategory = FinancialCategory::query()
                ->where('unit_id', $activeUnit->id)
                ->whereKey($category)
                ->lockForUpdate()
                ->firstOrFail();

            if ($financialCategory->is_active) {
                $hasActiveChildren = $financialCategory->children()
                    ->where('is_active', true)
                    ->exists();

                if ($hasActiveChildren) {
                    throw ValidationException::withMessages([
                        'category' => 'Deactivate or move the active subcategories before deactivating this parent category.',
                    ]);
                }
            }

            $financialCategory->update([
                'is_active' => ! $financialCategory->is_active,
            ]);
        });

        return back()->with('success', 'Financial category status updated.');
    }

    private function validateParent(
        int $unitId,
        ?int $parentId,
        string $entryType,
        ?int $currentCategoryId = null
    ): void {
        if ($parentId === null) {
            return;
        }

        $parent = FinancialCategory::query()
            ->where('unit_id', $unitId)
            ->whereKey($parentId)
            ->first();

        if (! $parent) {
            throw ValidationException::withMessages([
                'parent_id' => 'The selected parent category does not belong to this clinic.',
            ]);
        }

        if ($currentCategoryId !== null && $parent->id === $currentCategoryId) {
            throw ValidationException::withMessages([
                'parent_id' => 'A category cannot be its own parent.',
            ]);
        }

        if ($parent->entry_type !== $entryType) {
            throw ValidationException::withMessages([
                'parent_id' => 'A subcategory must have the same type as its parent.',
            ]);
        }

        if ($parent->parent_id !== null) {
            throw ValidationException::withMessages([
                'parent_id' => 'Subcategories cannot have another subcategory as their parent.',
            ]);
        }

        if (! $parent->is_active) {
            throw ValidationException::withMessages([
                'parent_id' => 'An inactive category cannot be selected as a parent.',
            ]);
        }
    }
}
