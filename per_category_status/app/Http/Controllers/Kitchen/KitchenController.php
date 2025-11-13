<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Kitchen Display dengan filter per kategori dan operasi PER ITEM.
 *
 * Setiap dapur:
 *  - Hanya melihat ORDER ITEMS yang category-nya cocok dengan role mereka
 *  - Tombol Mulai/Siap/Diantar mengubah status PER ITEM (bukan per order)
 *  - Order utuh tetap visible di customer tracking — dengan breakdown per kategori
 */
class KitchenController extends Controller
{
    public function index()
    {
        $categoryIds = $this->allowedCategoryIds();

        $baseQuery = OrderItem::query()
            ->with(['order.table', 'product.category'])
            ->whereHas('order', fn($q) => $q
                ->whereNotNull('table_id')
                ->where('order_type', 'self_order')
            );

        // Filter: hanya item yang kategorinya termasuk yang di-handle role
        if ($categoryIds !== null) {
            $baseQuery->whereHas('product', function ($q) use ($categoryIds) {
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

        $handledCategories = null;
        $user = auth()->user();
        if ($categoryIds !== null && $user && $user->role) {
            $handledCategories = $user->role->categories()->pluck('name')->implode(', ');
        }

        return view('admin.kitchen.index', compact(
            'pending', 'preparing', 'ready', 'handledCategories'
        ));
    }

    public function liveData()
    {
        $categoryIds = $this->allowedCategoryIds();

        $baseQuery = OrderItem::query()
            ->whereHas('order', fn($q) => $q
                ->whereNotNull('table_id')
                ->where('order_type', 'self_order')
            );

        if ($categoryIds !== null) {
            $baseQuery->whereHas('product', function ($q) use ($categoryIds) {
                $q->whereIn('category_id', $categoryIds);
            });
        }

        return response()->json([
            'pending'   => (clone $baseQuery)->where('kitchen_status', 'pending')->count(),
            'preparing' => (clone $baseQuery)->where('kitchen_status', 'preparing')->count(),
            'ready'     => (clone $baseQuery)->where('kitchen_status', 'ready')->count(),
        ]);
    }

    /**
     * Mulai masak ITEM tertentu.
     */
    public function startItem(OrderItem $item)
    {
        $this->authorizeItem($item);
        $item->update([
            'kitchen_status'     => 'preparing',
            'kitchen_started_at' => now(),
        ]);
        $this->syncOrderStatus($item->order);
        return back()->with('success', "{$item->product->name} mulai dimasak.");
    }

    /**
     * Tandai item siap diantar.
     */
    public function readyItem(OrderItem $item)
    {
        $this->authorizeItem($item);
        $item->update([
            'kitchen_status'   => 'ready',
            'kitchen_ready_at' => now(),
        ]);
        $this->syncOrderStatus($item->order);
        return back()->with('success', "{$item->product->name} siap diantar.");
    }

    /**
     * Tandai item sudah diantar ke meja.
     */
    public function servedItem(OrderItem $item)
    {
        $this->authorizeItem($item);
        $item->update([
            'kitchen_status' => 'served',
            'served_at'      => now(),
        ]);
        $this->syncOrderStatus($item->order);
        return back()->with('success', "{$item->product->name} sudah diantar.");
    }

    /**
     * Cancel item (return stok).
     */
    public function cancelItem(OrderItem $item)
    {
        $this->authorizeItem($item);
        DB::transaction(function () use ($item) {
            $item->product?->increment('quantity', $item->quantity);
            $item->update(['kitchen_status' => 'cancelled']);
            $this->syncOrderStatus($item->order);
        });
        return back()->with('success', "{$item->product->name} dibatalkan, stok dikembalikan.");
    }

    /**
     * Sync status order utuh berdasarkan agregat status semua items.
     *
     * Logic:
     *  - Semua item served → order = served
     *  - Semua item ready/served → order = ready
     *  - Ada minimal 1 item preparing → order = preparing
     *  - Default → pending
     */
    private function syncOrderStatus(Order $order): void
    {
        $order->loadMissing('items');
        $items = $order->items->reject(fn($i) => $i->kitchen_status === 'cancelled');

        if ($items->isEmpty()) {
            return;
        }

        $statuses = $items->pluck('kitchen_status')->unique();

        $newStatus = 'pending';
        if ($statuses->every(fn($s) => $s === 'served')) {
            $newStatus = 'served';
        } elseif ($statuses->every(fn($s) => in_array($s, ['ready', 'served']))) {
            $newStatus = 'ready';
        } elseif ($statuses->contains('preparing') || $statuses->contains('ready')) {
            $newStatus = 'preparing';
        }

        $update = ['kitchen_status' => $newStatus];

        // Set timestamp order utuh kalau belum ada
        if ($newStatus === 'preparing' && !$order->kitchen_started_at) {
            $update['kitchen_started_at'] = now();
        }
        if ($newStatus === 'ready' && !$order->kitchen_ready_at) {
            $update['kitchen_ready_at'] = now();
        }
        if ($newStatus === 'served' && !$order->served_at) {
            $update['served_at'] = now();
        }

        $order->update($update);
    }

    /**
     * Cek user boleh proses item ini (kategori cocok dengan role-nya).
     */
    private function authorizeItem(OrderItem $item): void
    {
        $user = auth()->user();
        if ($user->isAdmin()) return;

        $allowedIds = $user->handledCategoryIds()->toArray();
        $itemCatId = $item->product->category_id ?? null;

        if (!$itemCatId || !in_array($itemCatId, $allowedIds)) {
            abort(403, 'Item ini bukan dari kategori yang Anda tangani.');
        }
    }

    private function allowedCategoryIds(): ?array
    {
        $user = auth()->user();
        if (!$user || $user->isAdmin()) return null;

        $ids = $user->handledCategoryIds();
        if ($ids->isEmpty()) {
            abort(403, 'Role Anda tidak memiliki akses ke kategori manapun.');
        }
        return $ids->toArray();
    }
}
