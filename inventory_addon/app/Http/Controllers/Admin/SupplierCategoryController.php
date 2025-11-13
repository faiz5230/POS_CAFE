<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\StockMovement;
use App\Models\SupplierCategory;
use App\Models\SupplierItem;
use App\Models\SupplierSubcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SupplierCategoryController extends Controller
{
    public function index()
    {
        $categories = SupplierCategory::with('subcategories.kitchenCategory')
            ->orderBy('sort_order')
            ->get();

        return view('admin.supplier-categories.index', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:supplier_categories,name',
            'icon' => 'nullable|string|max:10',
            'color' => 'nullable|string|max:20',
        ]);
        SupplierCategory::create($validated);
        return back()->with('success', 'Kategori dibuat.');
    }

    public function updateCategory(Request $request, SupplierCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:10',
            'color' => 'nullable|string|max:20',
            'is_active' => 'nullable|boolean',
        ]);
        $validated['is_active'] = $request->boolean('is_active');
        $category->update($validated);
        return back()->with('success', 'Kategori diperbarui.');
    }

    public function deleteCategory(SupplierCategory $category)
    {
        if ($category->items()->exists()) {
            return back()->withErrors(['category' => 'Kategori dipakai item, tidak bisa dihapus.']);
        }
        $category->delete();
        return back()->with('success', 'Kategori dihapus.');
    }

    public function storeSubcategory(Request $request, SupplierCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:10',
            'kitchen_category_id' => 'nullable|exists:categories,id',
        ]);
        $validated['supplier_category_id'] = $category->id;
        SupplierSubcategory::create($validated);
        return back()->with('success', 'Sub-kategori dibuat.');
    }

    public function deleteSubcategory(SupplierSubcategory $subcategory)
    {
        if ($subcategory->items()->exists()) {
            return back()->withErrors(['sub' => 'Sub-kategori dipakai item.']);
        }
        $subcategory->delete();
        return back()->with('success', 'Sub-kategori dihapus.');
    }
}
