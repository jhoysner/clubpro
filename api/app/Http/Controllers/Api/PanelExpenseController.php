<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PanelExpenseController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = ExpenseCategory::query()
            ->withCount('expenses')
            ->orderBy('sort')
            ->orderBy('name')
            ->get();

        return response()->json(['categories' => $categories]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ]);

        $baseSlug = Str::slug($data['name']) ?: 'categoria';
        $slug = $baseSlug;
        $i = 2;
        while (ExpenseCategory::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $category = ExpenseCategory::create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'slug' => $slug,
            'color' => $data['color'] ?? '#0d9488',
            'is_active' => $data['is_active'] ?? true,
            'sort' => $data['sort'] ?? 0,
        ]);

        return response()->json(['category' => $category], 201);
    }

    public function updateCategory(Request $request, ExpenseCategory $expenseCategory): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ]);

        $expenseCategory->update($data);

        return response()->json(['category' => $expenseCategory->fresh()]);
    }

    public function destroyCategory(ExpenseCategory $expenseCategory): JsonResponse
    {
        $expenseCategory->delete();

        return response()->json(['deleted' => true]);
    }

    public function index(Request $request): JsonResponse
    {
        $month = $request->query('month');
        $categoryId = $request->query('category_id');
        $search = trim((string) $request->query('search', ''));

        $query = Expense::query()
            ->with(['category:id,name,color', 'user:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $start = CarbonImmutable::createFromFormat('Y-m', $month)->startOfMonth();
            $query->whereBetween('date', [$start->format('Y-m-d'), $start->endOfMonth()->format('Y-m-d')]);
        }

        if ($categoryId) {
            $query->where('expense_category_id', (int) $categoryId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'ilike', "%{$search}%")
                    ->orWhere('supplier', 'ilike', "%{$search}%")
                    ->orWhere('reference', 'ilike', "%{$search}%");
            });
        }

        $expenses = $query->limit(250)->get();
        $totalUsd = number_format((float) $expenses->sum(fn ($e) => (float) $e->amount_usd), 2, '.', '');

        $categories = ExpenseCategory::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get();

        return response()->json([
            'expenses' => $expenses,
            'categories' => $categories,
            'summary' => [
                'count' => $expenses->count(),
                'total_usd' => $totalUsd,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;

        $data = $request->validate([
            'expense_category_id' => ['nullable', 'integer', Rule::exists('expense_categories', 'id')->where('tenant_id', $tenant->id)],
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:200'],
            'supplier' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['required', Rule::in(['cash_usd', 'cash_bs', 'pago_movil', 'transfer', 'pos', 'zelle', 'other'])],
            'currency' => ['required', Rule::in(['USD', 'VES'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'exchange_rate' => ['nullable', 'numeric', 'min:0.0001'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $rate = isset($data['exchange_rate']) && (float) $data['exchange_rate'] > 0
            ? (float) $data['exchange_rate']
            : max(0.0001, (float) $tenant->exchange_rate);

        $amount = round((float) $data['amount'], 2);
        $amountUsd = $data['currency'] === 'VES'
            ? round($amount / $rate, 2)
            : $amount;

        $expense = Expense::create([
            'tenant_id' => $tenant->id,
            'expense_category_id' => $data['expense_category_id'] ?? null,
            'user_id' => $request->user()?->id,
            'date' => $data['date'],
            'description' => $data['description'],
            'supplier' => $data['supplier'] ?? null,
            'payment_method' => $data['payment_method'],
            'currency' => $data['currency'],
            'amount' => $amount,
            'exchange_rate' => $rate,
            'amount_usd' => $amountUsd,
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json([
            'expense' => $expense->load(['category:id,name,color', 'user:id,name']),
        ], 201);
    }

    public function update(Request $request, Expense $expense): JsonResponse
    {
        $tenant = $request->user()->tenant;

        $data = $request->validate([
            'expense_category_id' => ['nullable', 'integer', Rule::exists('expense_categories', 'id')->where('tenant_id', $tenant->id)],
            'date' => ['sometimes', 'required', 'date'],
            'description' => ['sometimes', 'required', 'string', 'max:200'],
            'supplier' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['sometimes', 'required', Rule::in(['cash_usd', 'cash_bs', 'pago_movil', 'transfer', 'pos', 'zelle', 'other'])],
            'currency' => ['sometimes', 'required', Rule::in(['USD', 'VES'])],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'exchange_rate' => ['nullable', 'numeric', 'min:0.0001'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $currency = $data['currency'] ?? $expense->currency;
        $amount = isset($data['amount']) ? round((float) $data['amount'], 2) : (float) $expense->amount;
        $rate = isset($data['exchange_rate']) && (float) $data['exchange_rate'] > 0
            ? (float) $data['exchange_rate']
            : (float) $expense->exchange_rate;

        $data['amount'] = $amount;
        $data['exchange_rate'] = $rate;
        $data['amount_usd'] = $currency === 'VES'
            ? round($amount / max(0.0001, $rate), 2)
            : $amount;

        $expense->update($data);

        return response()->json([
            'expense' => $expense->fresh(['category:id,name,color', 'user:id,name']),
        ]);
    }

    public function destroy(Expense $expense): JsonResponse
    {
        $expense->delete();

        return response()->json(['deleted' => true]);
    }
}
