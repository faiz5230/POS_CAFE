<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Active Tables Dashboard untuk Kasir.
 *
 * Tampilkan semua meja yang punya pesanan aktif (belum bayar),
 * dengan tombol "Selesaikan & Bayar" untuk clear meja.
 */
class ActiveTableController extends Controller
{
    /**
     * Halaman list meja aktif.
     */
    public function index()
    {
        // Ambil semua meja yang punya order aktif (belum paid_at) hari ini
        $tables = Table::where('is_active', true)
            ->whereHas('orders', function ($q) {
                $q->where('order_type', 'self_order')
                  ->whereNull('paid_at')
                  ->whereDate('created_at', today());
            })
            ->with(['orders' => function ($q) {
                $q->where('order_type', 'self_order')
                  ->whereNull('paid_at')
                  ->whereDate('created_at', today())
                  ->with(['items.product.category'])
                  ->orderBy('created_at', 'desc');
            }])
            ->get();

        // Hitung total per meja
        $tables->each(function ($table) {
            $table->total_amount = $table->orders->sum('total');
            $table->orders_count = $table->orders->count();
            $table->items_count = $table->orders->sum(fn($o) => $o->items->count());

            // Status agregat: kalau semua item served, tagihan siap dibayar
            $allItems = $table->orders->flatMap->items
                ->reject(fn($i) => $i->kitchen_status === 'cancelled');

            $table->ready_to_bill = $allItems->isNotEmpty()
                && $allItems->every(fn($i) => $i->kitchen_status === 'served');
        });

        return view('admin.tables.active', compact('tables'));
    }

    /**
     * Konfirmasi pembayaran — clear meja.
     *
     * Mark semua order di meja ini sebagai paid.
     */
    public function processPayment(Request $request, Table $table)
    {
        $validated = $request->validate([
            'payment_method' => 'required|string|in:cash,qris,debit,credit,transfer',
        ]);

        $orders = Order::where('table_id', $table->id)
            ->where('order_type', 'self_order')
            ->whereNull('paid_at')
            ->get();

        if ($orders->isEmpty()) {
            return back()->withErrors(['table' => 'Tidak ada pesanan aktif di meja ini.']);
        }

        $totalAmount = $orders->sum('total');
        $totalOrders = $orders->count();

        DB::transaction(function () use ($orders, $validated) {
            foreach ($orders as $order) {
                $order->update([
                    'paid_at'        => now(),
                    'paid_by'        => auth()->id(),
                    'payment_method' => $validated['payment_method'],
                ]);
            }
        });

        return back()->with('success',
            "✓ Meja {$table->number} selesai. {$totalOrders} pesanan (Rp " .
            number_format($totalAmount, 0, ',', '.') .
            ") telah dilunasi via {$validated['payment_method']}."
        );
    }

    /**
     * Detail satu meja (untuk modal/halaman detail).
     */
    public function show(Table $table)
    {
        $orders = Order::where('table_id', $table->id)
            ->where('order_type', 'self_order')
            ->whereNull('paid_at')
            ->whereDate('created_at', today())
            ->with(['items.product.category'])
            ->orderBy('created_at', 'desc')
            ->get();

        $totalAmount = $orders->sum('total');

        return view('admin.tables.detail', compact('table', 'orders', 'totalAmount'));
    }
}
