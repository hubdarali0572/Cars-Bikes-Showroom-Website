<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ExpenseCategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:'.Permissions::VIEW_EXPENSE_CATEGORY),
            new Middleware('permission:'.Permissions::CREATE_EXPENSE_CATEGORY, only: ['create', 'store']),
            new Middleware('permission:'.Permissions::EDIT_EXPENSE_CATEGORY, only: ['edit', 'update']),
            new Middleware('permission:'.Permissions::DELETE_EXPENSE_CATEGORY, only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $this->authorize(Permissions::VIEW_EXPENSE_CATEGORY);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(ExpenseCategory::TYPES)],
        ]);

        $categories = ExpenseCategory::query()
            ->withCount('expenses')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ExpenseCategory $category) => $this->formatCategory($category));

        return Inertia::render('ExpenseCategories/Index', [
            'categories' => $categories,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'type' => $filters['type'] ?? '',
            ],
        ]);
    }

    public function create()
    {
        $this->authorize(Permissions::CREATE_EXPENSE_CATEGORY);

        return Inertia::render('ExpenseCategories/Form', [
            'category' => null,
            'types' => ExpenseCategory::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize(Permissions::CREATE_EXPENSE_CATEGORY);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_categories', 'name')->where('type', $request->input('type')),
            ],
            'type' => ['required', Rule::in(ExpenseCategory::TYPES)],
        ]);

        $data['created_by'] = $request->user()->id;
        ExpenseCategory::create($data);

        return redirect()->route('expense-categories.index')->with('success', __('ui.flash.expense_category_created'));
    }

    public function edit(ExpenseCategory $expenseCategory)
    {
        $this->authorize(Permissions::EDIT_EXPENSE_CATEGORY);

        return Inertia::render('ExpenseCategories/Form', [
            'category' => $this->formatCategory($expenseCategory),
            'types' => ExpenseCategory::TYPES,
        ]);
    }

    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        $this->authorize(Permissions::EDIT_EXPENSE_CATEGORY);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_categories', 'name')
                    ->where('type', $request->input('type'))
                    ->ignore($expenseCategory->id),
            ],
            'type' => ['required', Rule::in(ExpenseCategory::TYPES)],
        ]);

        DB::transaction(function () use ($expenseCategory, $data) {
            $category = ExpenseCategory::query()->whereKey($expenseCategory->id)->lockForUpdate()->firstOrFail();
            if ($category->expenses()->exists() && $category->type !== $data['type']) {
                throw ValidationException::withMessages([
                    'type' => __('ui.expenses.category_type_locked'),
                ]);
            }

            $category->update($data);
        });

        return redirect()->route('expense-categories.index')->with('success', __('ui.flash.expense_category_updated'));
    }

    public function destroy(ExpenseCategory $expenseCategory)
    {
        $this->authorize(Permissions::DELETE_EXPENSE_CATEGORY);

        DB::transaction(function () use ($expenseCategory) {
            $category = ExpenseCategory::query()->whereKey($expenseCategory->id)->lockForUpdate()->firstOrFail();
            if ($category->expenses()->exists()) {
                throw ValidationException::withMessages([
                    'category' => __('ui.expenses.category_in_use'),
                ]);
            }

            $category->delete();
        });

        return redirect()->route('expense-categories.index')->with('success', __('ui.flash.expense_category_deleted'));
    }

    private function formatCategory(ExpenseCategory $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'type' => $category->type,
            'expenses_count' => $category->expenses_count ?? $category->expenses()->count(),
        ];
    }
}
