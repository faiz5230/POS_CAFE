<?php
/*
================================================================================
  SELF ORDER CONTROLLER PATCH — TAMBAH METHOD trackTable
================================================================================
  TAMBAHKAN method ini ke app/Http/Controllers/SelfOrder/SelfOrderController.php

  Method ini menampilkan SEMUA pesanan aktif di meja, dengan status per kategori.
================================================================================
*/

/**
 * Halaman tracking PER MEJA — tampilkan semua pesanan aktif (belum diantar).
 *
 * URL: /order/{qr_token}/tracking
 */
public function trackTable($qr_token)
{
    $table = \App\Models\Table::where('qr_token', $qr_token)
        ->where('is_active', true)
        ->firstOrFail();

    // Ambil SEMUA pesanan di meja ini yang belum complete
    // (status: pending, preparing, ready — yang served tetap tampil tapi diberi tanda)
    $orders = \App\Models\Order::with(['items.product.category'])
        ->where('table_id', $table->id)
        ->where('order_type', 'self_order')
        ->whereDate('created_at', today()) // hanya hari ini
        ->orderBy('created_at', 'desc')
        ->get();

    // Filter: tampilkan order yang belum 'served' SEMUA item-nya
    // ATAU yang baru diantar dalam 30 menit terakhir (supaya customer tahu sudah selesai)
    $activeOrders = $orders->filter(function ($order) {
        $items = $order->items->reject(fn($i) => $i->kitchen_status === 'cancelled');
        if ($items->isEmpty()) return false;

        $allServed = $items->every(fn($i) => $i->kitchen_status === 'served');
        if (!$allServed) return true;

        // Kalau semua served, tampilkan kalau served < 30 menit lalu
        $lastServed = $items->max('served_at');
        return $lastServed && \Carbon\Carbon::parse($lastServed)->gt(now()->subMinutes(30));
    });

    return view('self_order.track-table', compact('table', 'qr_token', 'activeOrders'));
}

/**
 * JSON endpoint untuk auto-refresh status semua orders di meja.
 * URL: /order/{qr_token}/tracking/data
 */
public function trackTableData($qr_token)
{
    $table = \App\Models\Table::where('qr_token', $qr_token)
        ->firstOrFail();

    $orders = \App\Models\Order::with(['items.product.category'])
        ->where('table_id', $table->id)
        ->where('order_type', 'self_order')
        ->whereDate('created_at', today())
        ->orderBy('created_at', 'desc')
        ->get();

    $data = $orders->map(function ($order) {
        $items = $order->items->reject(fn($i) => $i->kitchen_status === 'cancelled');
        $grouped = $items->groupBy(fn($i) => $i->product->category_id ?? 0);

        $categories = $grouped->map(function ($items, $catId) {
            $cat = $items->first()->product->category;
            $statuses = $items->pluck('kitchen_status');

            $aggregateStatus = 'pending';
            if ($statuses->every(fn($s) => $s === 'served')) {
                $aggregateStatus = 'served';
            } elseif ($statuses->every(fn($s) => in_array($s, ['ready', 'served']))) {
                $aggregateStatus = 'ready';
            } elseif ($statuses->contains('preparing') || $statuses->contains('ready')) {
                $aggregateStatus = 'preparing';
            }

            return [
                'name'   => $cat?->name ?? 'Lainnya',
                'icon'   => $cat?->icon ?? '🍽️',
                'color'  => $cat?->color ?? '#999',
                'status' => $aggregateStatus,
                'items'  => $items->map(fn($i) => [
                    'name'     => $i->product->name,
                    'qty'      => $i->quantity,
                    'status'   => $i->kitchen_status,
                ])->values(),
            ];
        })->values();

        return [
            'order_id'    => $order->id,
            'created_at'  => $order->created_at->format('H:i'),
            'total'       => $order->total,
            'categories'  => $categories,
        ];
    });

    return response()->json([
        'orders'     => $data,
        'updated_at' => now()->format('H:i:s'),
    ]);
}
