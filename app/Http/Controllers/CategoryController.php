<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        $categories = $this->currentUser($request)
            ->categories()
            ->withCount('transactions')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('categories.index', [
            'incomeCategories' => $categories->where('type', 'income')->values(),
            'expenseCategories' => $categories->where('type', 'expense')->values(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Category::class);

        $defaultType = in_array($request->query('type'), ['income', 'expense'], true)
            ? (string) $request->query('type')
            : 'expense';

        return view('categories.create', [
            'category' => new Category([
                'type' => $defaultType,
            ]),
            'selectedType' => old('type', $defaultType),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $this->currentUser($request)->categories()->create([
            'name' => $request->validated('name'),
            'type' => $request->validated('type'),
            'is_active' => true,
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        $category->loadCount('transactions');

        return view('categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update([
            'name' => $request->validated('name'),
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function toggle(Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $isActive = ! $category->is_active;

        $category->update([
            'is_active' => $isActive,
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', $isActive
                ? 'Kategori berhasil diaktifkan kembali.'
                : 'Kategori berhasil dinonaktifkan.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->transactions()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh transaksi. Nonaktifkan kategori jika tidak ingin menggunakannya lagi.');
        }

        if ($category->budgets()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', __('budgets.category_in_use'));
        }

        try {
            $category->delete();
        } catch (QueryException) {
            return redirect()
                ->route('categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh transaksi. Nonaktifkan kategori jika tidak ingin menggunakannya lagi.');
        }

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    private function currentUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
