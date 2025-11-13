<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class KitchenController extends Controller
{
    /**
     * Halaman utama KDS — tampilkan semua pesanan yang pending/preparing/ready.
     * Halaman ini auto-refresh via JavaScript.
     */
    public function index()
    {
        $pending = Order::with(['items.product', 'table'])
            ->whereIn('kitchen_status', ['pending'])
            ->orderBy('created_at')
            ->get();

        $preparing = Order::with(['items.product', 'table'])
            ->where('kitchen_status', 'preparing')
            ->orderBy('kitchen_started_at')
            ->get();

        $ready = Order::with(['items.product', 'table'])
            ->where('kitchen_status', 'ready')
            ->orderBy('kitchen_ready_at')
            ->get();

        return view('admin.kitchen.index', compact('pending', 'preparing', 'ready'));
    }

    /**
     * API: return JSON order lists (untuk auto-refresh AJAX).
     */
    public function liveData()
    {
        $map = fn($o) => [
            'id' => $o->id,
            'table' => $o->table?->name,
            'order_type' => $o->order_type,
            'items' => $o->items->map(fn($i) => [
                'name' => $i->product->name,
                'qty' => $i->quantity,
                'notes' => $i->notes,
            ]),
            'kitchen_status' => $o->kitchen_status,
            'created_at' => $o->created_at->diffForHumans(),
            'minutes_waiting' => $o->created_at->diffInMinutes(now()),
        ];

        return response()->json([
            'pending' => Order::with(['items.product', 'table'])
                ->where('kitchen_status', 'pending')->orderBy('created_at')->get()->map($map),
            'preparing' => Order::with(['items.product', 'table'])
                ->where('kitchen_status', 'preparing')->orderBy('kitchen_started_at')->get()->map($map),
            'ready' => Order::with(['items.product', 'table'])
                ->where('kitchen_status', 'ready')->orderBy('kitchen_ready_at')->get()->map($map),
        ]);
    }

    /**
     * Koki klik "Mulai Masak" → status jadi preparing.
     */
    public function start(Order $order)
    {
        $order->update([
            'kitchen_status' => 'preparing',
            'kitchen_started_at' => now(),
        ]);
        return back();
    }

    /**
     * Koki klik "Siap" → status jadi ready, kasir/waiter diberitahu.
     */
    public function ready(Order $order)
    {
        $order->update([
            'kitchen_status' => 'ready',
            'kitchen_ready_at' => now(),
        ]);
        return back();
    }

    /**
     * Waiter klik "Sudah Diantar" → status jadi served.
     */
    public function served(Order $order)
    {
        $order->update([
            'kitchen_status' => 'served',
            'served_at' => now(),
        ]);
        return back();
    }

    /**
     * Cancel order dari dapur (misalnya bahan habis).
     */
    public function cancel(Request $request, Order $order)
    {
        $request->validate(['reason' => 'required|string|max:255']);

        $order->update([
            'kitchen_status' => 'cancelled',
        ]);

        // Kembalikan stok produk
        foreach ($order->items as $item) {
            $item->product?->increment('quantity', $item->quantity);
        }

        return back()->with('success', 'Pesanan dibatalkan, stok dikembalikan.');
    }
}
