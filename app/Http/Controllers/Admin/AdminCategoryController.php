<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Category::query()->withCount('products')->orderBy('listing_type')->orderBy('name');

        $type = $request->query('listing_type', 'all');
        if (in_array($type, ['physical', 'service'], true)) {
            $query->where('listing_type', $type);
        } else {
            $type = 'all';
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->q);
            $query->where('name', 'like', "%{$search}%");
        }

        $categories = $query->paginate(20)->withQueryString();

        return view('admin.categories.index', compact('categories', 'type'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'listing_type' => ['required', Rule::in(['physical', 'service'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug ?: 'kategori';
        $counter = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        Category::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'listing_type' => $validated['listing_type'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'listing_type' => ['required', Rule::in(['physical', 'service'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validated['listing_type'] !== $category->listing_type && $category->products()->exists()) {
            return redirect()->back()
                ->with('error', 'Jenis kategori tidak dapat diubah karena masih digunakan oleh produk atau jasa.');
        }

        $category->update([
            'name' => trim($validated['name']),
            'listing_type' => $validated['listing_type'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function toggleStatus(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return redirect()->route('admin.categories.index')
            ->with('success', $category->is_active ? 'Kategori diaktifkan.' : 'Kategori dinonaktifkan.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh produk atau jasa.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
