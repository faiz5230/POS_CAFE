<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::ordered()->withCount('products')->paginate(30);
        return view('admin.categories.index', compact('categories'));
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

        // Auto-slug kalau kosong
        if (empty($data['slug'])) {
            $data['slug'] = \Illuminate\Support\Str::slug($data['name']);
        }

        return $data;
    }
}
