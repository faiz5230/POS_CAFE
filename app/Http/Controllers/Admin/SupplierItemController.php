<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\SupplierCategory;
use App\Models\SupplierItem;
use App\Models\SupplierSubcategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierItemController extends Controller
{
    public function index(Request $request)
    {
        $query = SupplierItem::query()
            ->with(['category', 'subcategory', 'supplier']);

        if ($q = $request->input('q')) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('code', 'like', "%{$q}%");
            });
        }

        if ($cat = $request->input('category_id')) {
            $query->where('supplier_category_id', $cat);
        }

        if ($sub = $request->input('subcategory_id')) {
            $query->where('supplier_subcategory_id', $sub);
        }

        if ($request->boolean('low_stock')) {
            $query->lowStock();
        }

        $items = $query->orderBy('name')->paginate(30);

        $categories = SupplierCategory::active()->orderBy('sort_order')->get();
        $subcategories = SupplierSubcategory::active()->get();
        $totalLowStock = SupplierItem::lowStock()->count();

        return view('admin.supplier-items.index', compact(
            'items', 'categories', 'subcategories', 'totalLowStock'
        ));
    }

    public function create()
    {
        return view('admin.supplier-items.form', [
            'item' => new SupplierItem(['is_active' => true]),
            'categories' => SupplierCategory::active()->orderBy('sort_order')->get(),
            'subcategories' => SupplierSubcategory::active()->get(),
            'suppliers' => Supplier::orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);
        SupplierItem::create($validated);
        return redirect()->route('admin.supplier-items.index')
            ->with('success', 'Item supplier berhasil dibuat.');
    }

    public function edit(SupplierItem $item)
    {
        return view('admin.supplier-items.form', [
            'item' => $item,
            'categories' => SupplierCategory::active()->orderBy('sort_order')->get(),
            'subcategories' => SupplierSubcategory::active()->get(),
            'suppliers' => Supplier::orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request, SupplierItem $item)
    {
        $validated = $this->validateRequest($request, $item);
        $item->update($validated);
        return redirect()->route('admin.supplier-items.index')
            ->with('success', "Item {$item->name} diperbarui.");
    }

    public function destroy(SupplierItem $item)
    {
        // Soft-disable kalau ada referensi (purchase items / recipes)
        if ($item->stockMovements()->exists() || $item->recipeItems()->exists()) {
            $item->update(['is_active' => false]);
            return back()->with('success', 'Item dinonaktifkan (ada history transaksi).');
        }

        $item->delete();
        return back()->with('success', 'Item dihapus.');
    }

    /**
     * AJAX: Get subcategories untuk kategori tertentu (untuk cascade dropdown).
     */
    public function getSubcategories(Request $request)
    {
        $catId = $request->input('category_id');
        $subs = SupplierSubcategory::where('supplier_category_id', $catId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'icon']);

        return response()->json($subs);
    }

    private function validateRequest(Request $request, ?SupplierItem $item = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('supplier_items', 'code')->ignore($item?->id)],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'supplier_category_id' => 'required|exists:supplier_categories,id',
            'supplier_subcategory_id' => 'nullable|exists:supplier_subcategories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'unit' => 'required|string|max:20',
            'unit_label' => 'nullable|string|max:30',
            'avg_price' => 'required|numeric|min:0',
            'current_stock' => 'required|numeric|min:0',
            'min_stock' => 'required|numeric|min:0',
            'max_stock' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);
    }
}
