<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\SupplierItem;
use App\Models\UnitConversion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeController extends Controller
{
    public function index()
    {
        $products = Product::with(['recipeItems', 'category'])
            ->orderBy('name')
            ->paginate(30);

        // Stats untuk dashboard recipe
        $totalProducts = Product::count();
        $withRecipe    = Product::has('recipeItems')->count();
        $withoutRecipe = $totalProducts - $withRecipe;

        return view('admin.recipes.index', compact(
            'products', 'totalProducts', 'withRecipe', 'withoutRecipe'
        ));
    }

    public function edit(Product $product)
    {
        $product->load('recipeItems');
        $supplierItems = SupplierItem::with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $unitConversions = UnitConversion::where('is_active', true)
            ->orderBy('group')
            ->orderBy('factor')
            ->get();

        return view('admin.recipes.edit', compact('product', 'supplierItems', 'unitConversions'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'items'                       => 'array',
            'items.*.supplier_item_id'    => 'required|exists:supplier_items,id',
            'items.*.quantity'            => 'required|numeric|min:0.0001',
            'items.*.unit_input'          => 'required|string|max:20',
            'items.*.notes'               => 'nullable|string|max:255',
        ]);

        $unitMap = UnitConversion::getMap();

        DB::transaction(function () use ($product, $validated, $unitMap) {
            // Delete recipe lama
            $product->recipeItems()->delete();

            // Insert recipe baru dengan validasi unit kompatibel
            foreach ($validated['items'] ?? [] as $item) {
                $supItem = SupplierItem::find($item['supplier_item_id']);
                if (!$supItem) continue;

                $unitInfo = $unitMap[$item['unit_input']] ?? null;
                $masterUnitInfo = $unitMap[$supItem->unit] ?? null;

                if (!$unitInfo || !$masterUnitInfo) {
                    throw new \Exception("Unit tidak dikenal: {$item['unit_input']}");
                }

                // Validasi: unit_input harus group sama dengan master unit
                if ($unitInfo->group !== $masterUnitInfo->group) {
                    throw new \Exception(sprintf(
                        "Unit tidak kompatibel untuk %s. Master unit: %s (%s), unit input: %s (%s).",
                        $supItem->name,
                        $supItem->unit,
                        $masterUnitInfo->group,
                        $item['unit_input'],
                        $unitInfo->group
                    ));
                }

                $quantityBase = $item['quantity'] * (float) $unitInfo->factor;

                RecipeItem::create([
                    'product_id'        => $product->id,
                    'supplier_item_id'  => $supItem->id,
                    'quantity'          => $item['quantity'],
                    'unit_input'        => $item['unit_input'],
                    'quantity_base'     => $quantityBase,
                    'notes'             => $item['notes'] ?? null,
                ]);
            }
        });

        return redirect()->route('admin.recipes.index')
            ->with('success', "Recipe untuk {$product->name} berhasil disimpan.");
    }
}
