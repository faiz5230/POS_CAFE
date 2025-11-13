<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::ordered()->withCount('products')->paginate(30);

        // Ringkasan untuk header
        $summary = [
            'total_categories' => Category::count(),
            'active_categories' => Category::active()->count(),
            'total_products' => Product::count(),
            'uncategorized_products' => Product::whereNull('category_id')->count(),
        ];

        return view('admin.categories.index', compact('categories', 'summary'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $category = Category::create($data);

        return redirect()->route('categories.index')
            ->with('success', "Kategori {$category->name} berhasil dibuat.");
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validateData($request, $category->id);
        $category->update($data);

        return redirect()->route('categories.index')->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->count() > 0) {
            return back()->withErrors([
                'category' => "Tidak bisa dihapus — masih ada {$category->products()->count()} produk di kategori ini. Pindahkan dulu."
            ]);
        }

        $category->delete();
        return redirect()->route('categories.index')->with('success', 'Kategori dihapus.');
    }

    /**
     * FITUR B — Halaman detail: list produk di kategori tertentu.
     * URL: /admin/categories/{category}/products
     */
    public function products(Category $category, Request $request)
    {
        $query = $category->products();

        // Filter pencarian
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', (bool) $request->input('status'));
        }

        $products = $query->orderBy('name')->paginate(25);

        // Sidebar: kategori lain (untuk quick switch)
        $otherCategories = Category::active()->ordered()
            ->withCount('products')
            ->where('id', '!=', $category->id)
            ->get();

        // Summary kategori ini
        $totalStockValue = $category->products()->sum(\DB::raw('price * quantity'));
        $totalItems = $category->products()->sum('quantity');

        return view('admin.categories.products', compact(
            'category', 'products', 'otherCategories', 'totalStockValue', 'totalItems'
        ));
    }

    /**
     * Bulk action: pindah produk ke kategori lain.
     */
    public function moveProducts(Request $request, Category $category)
    {
        $request->validate([
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'target_category_id' => 'nullable|exists:categories,id',
        ]);

        $count = Product::whereIn('id', $request->product_ids)
            ->where('category_id', $category->id)
            ->update(['category_id' => $request->target_category_id]);

        $target = $request->target_category_id
            ? Category::find($request->target_category_id)->name
            : 'Tanpa Kategori';

        return back()->with('success', "{$count} produk dipindahkan ke: {$target}");
    }

    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        $rules = [
            'name'        => 'required|string|max:100',
            'slug'        => 'nullable|string|max:100|unique:categories,slug' . ($ignoreId ? ",{$ignoreId}" : ''),
            'icon'        => 'nullable|string|max:10',
            'color'       => 'nullable|string|max:20',
            'description' => 'nullable|string|max:500',
            'sort_order'  => 'nullable|integer|min:0|max:999',
            'is_active'   => 'nullable|boolean',
        ];

        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $request->input('sort_order', 0);

        if (empty($data['slug'])) {
            $data['slug'] = \Illuminate\Support\Str::slug($data['name']);
        }

        return $data;
    }
}
