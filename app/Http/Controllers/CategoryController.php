<?php

namespace App\Http\Controllers;

use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        return view('categories.index', [
            'categories' => Category::withCount('transactions')->orderBy('name')->get()->groupBy('type'),
            'icons' => StoreCategoryRequest::ICONS,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Category::create(['icon' => $request->validated('icon') ?? 'label'] + $request->validated());

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(StoreCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        // Transaksi lama tetap ada; kategorinya menjadi kosong (nullOnDelete).
        $category->delete();

        return back()->with('success', 'Kategori dihapus. Transaksi terkait menjadi tanpa kategori.');
    }
}
