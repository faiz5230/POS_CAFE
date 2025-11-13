<?php
/*
================================================================================
  SELF ORDER CONTROLLER PATCH — FILTER UNPAID ONLY
================================================================================
  UPDATE method trackTable() di SelfOrderController.

  Setelah patch ini:
  - Customer cuma lihat order yang BELUM dibayar (paid_at IS NULL)
  - Order yang sudah dibayar TIDAK MUNCUL di tracking
  - Banner "Lihat Status Pesanan" otomatis hilang setelah dibayar
================================================================================
*/

/**
 * UPDATE method trackTable — tambahkan filter whereNull('paid_at')
 */
public function trackTable($qr_token)
{
    $table = \App\Models\Table::where('qr_token', $qr_token)
        ->where('is_active', true)
        ->firstOrFail();

    $orders = \App\Models\Order::with(['items.product.category'])
        ->where('table_id', $table->id)
        ->where('order_type', 'self_order')
        ->whereNull('paid_at')                    // ← TAMBAH INI: hanya yang belum bayar
        ->whereDate('created_at', today())
        ->orderBy('created_at', 'desc')
        ->get();

    $activeOrders = $orders->filter(function ($order) {
        $items = $order->items->reject(fn($i) => $i->kitchen_status === 'cancelled');
        if ($items->isEmpty()) return false;

        // Tampilkan SEMUA pesanan yang belum dibayar (terlepas dari status kitchen)
        return true;
    });

    return view('self_order.track-table', compact('table', 'qr_token', 'activeOrders'));
}


/*
================================================================================
  UPDATE method menu() — filter banner "Lihat Status" hanya yang belum dibayar
================================================================================

Di view menu.blade.php, ganti $hasActiveOrders query jadi seperti ini:
*/

@php
    $hasActiveOrders = \App\Models\Order::where('table_id', $table->id ?? 0)
        ->where('order_type', 'self_order')
        ->whereNull('paid_at')                    // ← TAMBAH INI
        ->whereDate('created_at', today())
        ->exists();
@endphp
