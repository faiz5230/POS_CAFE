<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Kitchen Display dengan filter kategori berdasarkan role user.
 *
 * PERILAKU:
 *   - Admin: lihat semua order di semua kategori
 *   - Dapur Kopi: hanya lihat order yang ADA item kategori Kopi atau Minuman
 *   - Dapur Makanan: hanya lihat order yang ADA item kategori Makanan
 *   - dst
 */
class KitchenController extends Controller
{
    public function index()
    {
        $categoryIds = $this->allowedCategoryIds();
        $role = auth()->user()->role;

        $baseQuery = Order::with(['table', 'items.product.category'])
            ->whereNotNull('table_id')
            ->where('order_type', 'self_order');

        // Filter: hanya order yang ADA item di kategori yang ditangani
        if ($categoryIds !== null) {
            $baseQuery->whereHas('items.product', function ($q) use ($categoryIds) {
                $q->whereIn('category_id', $categoryIds);
            });
        }

        $pending = (clone $baseQuery)
            ->where('kitchen_status', 'pending')
            ->orderBy('created_at')
            ->get();

        $preparing = (clone $baseQuery)
            ->where('kitchen_status', 'preparing')
            ->orderBy('kitchen_started_at')
            ->get();

        $ready = (clone $baseQuery)
            ->where('kitchen_status', 'ready')
            ->orderBy('kitchen_ready_at', 'desc')
            ->get();

        // Pass category filter ke view supaya bisa tampilkan info "Anda handle kategori: X"
        $handledCategories = null;
        if ($categoryIds !== null && $role) {
            $handledCategories = $role->categories()->pluck('name')->implode(', ');
        }

        return view('admin.kitchen.index', compact(
            'pending', 'preparing', 'ready', 'handledCategories'
        ));
    }

    /**
     * Live data untuk polling (auto-refresh).
     */
    public function liveData()
    {
        $categoryIds = $this->allowedCategoryIds();

        $baseQuery = Order::with(['table', 'items.product.category'])
            ->whereNotNull('table_id')
            ->where('order_type', 'self_order');

        if ($categoryIds !== null) {
            $baseQuery->whereHas('items.product', function ($q) use ($categoryIds) {
                $q->whereIn('category_id', $categoryIds);
            });
        }

        return response()->json([
            'pending'    => (clone $baseQuery)->where('kitchen_status', 'pending')->count(),
            'preparing'  => (clone $baseQuery)->where('kitchen_status', 'preparing')->count(),
            'ready'      => (clone $baseQuery)->where('kitchen_status', 'ready')->count(),
        ]);
    }

    public function start(Order $order)
    {
        $this->authorizeAccess($order);
        $order->update([
            'kitchen_status'     => 'preparing',
            'kitchen_started_at' => now(),
        ]);
        return back()->with('success', 'Order mulai dimasak.');
    }

    public function ready(Order $order)
    {
        $this->authorizeAccess($order);
        $order->update([
            'kitchen_status'   => 'ready',
            'kitchen_ready_at' => now(),
        ]);
        return back()->with('success', 'Order siap diantar.');
    }

    public function served(Order $order)
    {
        $this->authorizeAccess($order);
        $order->update([
            'kitchen_status' => 'served',
            'served_at'      => now(),
        ]);
        return back()->with('success', 'Order sudah diantar.');
    }

    public function cancel(Order $order)
    {
        $this->authorizeAccess($order);

        // Return stok
        \DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $item->product?->increment('quantity', $item->quantity);
            }
            $order->update(['kitchen_status' => 'cancelled']);
        });

        return back()->with('success', 'Order dibatalkan, stok dikembalikan.');
    }

    /**
     * Return array kategori ID yang user ini boleh akses.
     * null = semua kategori (admin).
     */
    private function allowedCategoryIds(): ?array
    {
        $user = auth()->user();

        // Admin bisa semua
        if (!$user || $user->isAdmin()) {
            return null;
        }

        $ids = $user->handledCategoryIds();

        // Kalau user tidak punya kategori yang di-handle, berarti tidak ada akses
        if ($ids->isEmpty()) {
            abort(403, 'Role Anda tidak memiliki akses ke kategori manapun.');
        }

        return $ids->toArray();
    }

    /**
     * Pastikan user bisa proses order ini (order punya item di kategori-nya).
     */
    private function authorizeAccess(Order $order): void
    {
        $user = auth()->user();
        if ($user->isAdmin()) return;

        $allowedIds = $user->handledCategoryIds();
        $orderCategoryIds = $order->items->pluck('product.category_id')->filter()->unique();

        if ($orderCategoryIds->intersect($allowedIds)->isEmpty()) {
            abort(403, 'Order ini tidak termasuk kategori yang Anda tangani.');
        }
    }
}
