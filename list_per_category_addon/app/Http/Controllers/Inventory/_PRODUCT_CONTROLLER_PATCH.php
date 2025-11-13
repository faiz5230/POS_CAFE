<?php
/*
================================================================================
  PATCH — FITUR C: Filter Kategori di Halaman Products
================================================================================

  Cara pakai: ini BUKAN file untuk di-copy langsung. Ini referensi cara
  memodifikasi file:
     app/Http/Controllers/Inventory/ProductController.php

  Ikuti 3 langkah di bawah.
================================================================================
*/


/*
================================================================================
  LANGKAH 1 — TAMBAH `use` STATEMENT
================================================================================
  Di bagian atas file ProductController.php, pastikan ada:
*/

use App\Models\Category;


/*
================================================================================
  LANGKAH 2 — UPDATE METHOD `index()`
================================================================================
  Cari method `public function index()`, lalu MODIFIKASI jadi seperti ini:
  (yang penting tambahkan filter category & pass $categories ke view)
*/

public function index(\Illuminate\Http\Request $request)
{
    $query = \App\Models\Product::query()->with('category');

    // Filter kategori
    if ($request->filled('category')) {
        if ($request->input('category') === 'uncategorized') {
            $query->whereNull('category_id');
        } else {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->input('category'));
            });
        }
    }

    // Filter pencarian (nama / barcode)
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

    // Untuk dropdown filter kategori
    $categories = Category::active()->ordered()->get();

    return view('products.index', compact('products', 'categories'));
}


/*
================================================================================
  LANGKAH 3 — UPDATE METHOD `create()` dan `edit()`
================================================================================
  Supaya form tambah/edit produk punya dropdown kategori.
*/

public function create()
{
    $categories = \App\Models\Category::active()->ordered()->get();
    return view('products.create', compact('categories'));
}

public function edit(\App\Models\Product $product)
{
    $categories = \App\Models\Category::active()->ordered()->get();
    return view('products.edit', compact('product', 'categories'));
}


/*
================================================================================
  LANGKAH 4 — UPDATE VALIDATION DI `store()` dan `update()`
================================================================================
  Pastikan 'category_id' ada di validation & fillable.
*/

// Di method store():
$validated = $request->validate([
    'name'           => 'required|string|max:255',
    'category_id'    => 'nullable|exists:categories,id', // ← TAMBAH INI
    'barcode'        => 'required|string|unique:products,barcode',
    'price'          => 'required|numeric|min:0',
    // ... aturan lain tetap
]);


/*
================================================================================
  TAMBAHAN — UPDATE VIEW products/index.blade.php
================================================================================
  Tambahkan filter bar + kolom Kategori di tabel.
  Lihat file resources/views/products/_index_patch.blade.php untuk snippet-nya.
================================================================================
*/
