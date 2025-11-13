<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\SupplierItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'recipeItems.supplierItem']);

        if ($q = $request->input('q')) {
            $query->where('name', 'like', "%{$q}%");
        }

        if ($cat = $request->input('category_id')) {
            $query->where('category_id', $cat);
        }

        if ($request->boolean('no_recipe')) {
            $query->whereDoesntHave('recipeItems');
        }

        $products = $query->orderBy('name')->paginate(30);

        $totalProducts = Product::count();
        $withRecipe = Product::has('recipeItems')->count();
        $withoutRecipe = $totalProducts - $withRecipe;

        return view('admin.recipes.index', compact(
            'products', 'totalProducts', 'withRecipe', 'withoutRecipe'
        ));
    }

    /**
     * Edit recipe untuk satu produk.
     */
    public function edit(Product $product)
    {
        $product->load('recipeItems.supplierItem');
        $supplierItems = SupplierItem::active()
            ->with(['category', 'subcategory'])
            ->orderBy('name')
            ->get();

        return view('admin.recipes.edit', compact('product', 'supplierItems'));
    }

    /**
     * Save recipe untuk satu produk (replace all items).
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'items' => 'nullable|array',
            'items.*.supplier_item_id' => 'required|exists:supplier_items,id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.notes' => 'nullable|string|max:200',
        ]);

        DB::transaction(function () use ($product, $validated) {
            // Hapus recipe lama
            $product->recipeItems()->delete();

            // Tambahkan recipe baru
            foreach ($validated['items'] ?? [] as $item) {
                RecipeItem::create([
                    'product_id'        => $product->id,
                    'supplier_item_id'  => $item['supplier_item_id'],
                    'quantity'          => $item['quantity'],
                    'notes'             => $item['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('admin.recipes.index')
            ->with('success', "Recipe {$product->name} disimpan.");
    }
}
