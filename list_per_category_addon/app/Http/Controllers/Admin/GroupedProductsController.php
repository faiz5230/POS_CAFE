<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;

class GroupedProductsController extends Controller
{
    /**
     * FITUR A — Halaman overview semua produk dikelompokkan per kategori.
     * URL: /admin/products/grouped
     */
    public function index()
    {
        // Ambil kategori + produk, urut berdasarkan sort_order
        $categories = Category::ordered()
            ->with(['products' => fn ($q) => $q->orderBy('name')])
            ->get();

        // Produk tanpa kategori
        $uncategorized = Product::whereNull('category_id')->orderBy('name')->get();

        // Global summary
        $summary = [
            'total_products'    => Product::count(),
            'total_active'      => Product::where('status', true)->count(),
            'total_stock'       => Product::sum('quantity'),
            'total_stock_value' => Product::sum(\DB::raw('price * quantity')),
            'low_stock_count'   => Product::where('quantity', '<=', 5)->count(),
            'uncategorized'     => $uncategorized->count(),
        ];

        return view('admin.products.grouped', compact(
            'categories', 'uncategorized', 'summary'
        ));
    }
}
