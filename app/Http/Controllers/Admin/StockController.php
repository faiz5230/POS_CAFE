<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Models\SupplierCategory;
use App\Models\SupplierItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    /**
     * Halaman utama stok: list semua items dengan stok saat ini.
     */
    public function index(Request $request)
    {
        $query = SupplierItem::with(['category', 'subcategory'])
            ->where('is_active', true);

        if ($q = $request->input('q')) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('code', 'like', "%{$q}%");
            });
        }

        if ($cat = $request->input('category_id')) {
            $query->where('supplier_category_id', $cat);
        }

        if ($request->boolean('low_only')) {
            $query->lowStock();
        }

        $items = $query->orderBy('name')->paginate(30);
        $categories = SupplierCategory::active()->get();
        $lowStockCount = SupplierItem::active()->lowStock()->count();

        return view('admin.stock.index', compact('items', 'categories', 'lowStockCount'));
    }

    /**
     * Halaman riwayat pergerakan stok untuk satu item.
     */
    public function history(SupplierItem $item, Request $request)
    {
        $query = $item->stockMovements()->with('user');

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        $movements = $query->orderBy('created_at', 'desc')->paginate(50);

        return view('admin.stock.history', compact('item', 'movements'));
    }

    /**
     * Form adjustment manual (tambah/kurang/koreksi stok).
     */
    public function adjustForm(SupplierItem $item)
    {
        return view('admin.stock.adjust', compact('item'));
    }

    /**
     * Submit adjustment.
     */
    public function adjustSave(Request $request, SupplierItem $item)
    {
        $validated = $request->validate([
            'type' => 'required|in:usage,adjustment,waste',
            'quantity' => 'required|numeric',
            'notes' => 'nullable|string|max:500',
        ]);

        $qty = (float) $validated['quantity'];

        // Untuk usage & waste, otomatis quantity jadi negatif
        if (in_array($validated['type'], ['usage', 'waste']) && $qty > 0) {
            $qty = -$qty;
        }

        DB::transaction(function () use ($item, $qty, $validated) {
            $item->adjustStock(
                $qty,
                $validated['type'],
                'manual',
                null,
                null,
                $validated['notes'] ?? null
            );
        });

        return redirect()->route('admin.stock.history', $item)
            ->with('success', "Stok {$item->name} diperbarui.");
    }

    /**
     * Dashboard summary stok.
     */
    public function dashboard()
    {
        $totalItems = SupplierItem::active()->count();
        $totalValue = SupplierItem::active()
            ->get()
            ->sum(fn($i) => $i->current_stock * $i->avg_price);

        $lowStock = SupplierItem::active()->lowStock()->with(['category', 'subcategory'])->get();

        $recentMovements = StockMovement::with(['supplierItem', 'user'])
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        // Grafik 7 hari terakhir
        $movements7Days = StockMovement::selectRaw('DATE(created_at) as date, type, SUM(ABS(quantity * COALESCE(unit_price, 0))) as value')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date', 'type')
            ->get();

        $lowStockItems = $lowStock;
        $lowStockCount = $lowStock->count();
        $outOfStockCount = SupplierItem::active()->where('current_stock', '<=', 0)->count();

        return view('admin.stock.dashboard', compact(
            'totalItems', 'totalValue', 'lowStock', 'lowStockItems', 'lowStockCount', 'outOfStockCount', 'recentMovements', 'movements7Days'
        ));
    }
}
