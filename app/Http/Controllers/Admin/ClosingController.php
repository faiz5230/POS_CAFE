<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyClosing;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClosingController extends Controller
{
    /**
     * Halaman utama closing.
     * - Kasir: form submit closing baru + history closing-nya
     * - Admin: dashboard semua closing yang perlu di-approve
     */
    public function index()
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            // Admin: tampil semua closings
            $pendingCount = DailyClosing::where('status', DailyClosing::STATUS_PENDING)->count();

            $closings = DailyClosing::with(['cashier', 'reviewer'])
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return view('admin.closing.index-admin', compact('closings', 'pendingCount'));
        }

        // Kasir: tampil history closing-nya + tombol submit baru
        $closings = DailyClosing::with('reviewer')
            ->where('cashier_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        // Cek apakah ada transaksi yang belum di-close hari ini
        $unclosedSummary = $this->getUnclosedSummary($user);

        return view('admin.closing.index-cashier', compact('closings', 'unclosedSummary'));
    }

    /**
     * Form submit closing baru (kasir).
     */
    public function create()
    {
        $user = auth()->user();

        // closing_date_check: cek apakah kasir sudah submit closing hari ini
        $todayClosing = \App\Models\DailyClosing::where('cashier_id', $user->id)
            ->whereDate('closing_date', today())
            ->whereIn('status', ['pending', 'approved', 'approved_with_notes'])
            ->first();

        if ($todayClosing) {
            return redirect()->route('admin.closing.index')
                ->withErrors(['closing' => 'Anda sudah submit closing hari ini. Hanya 1 closing per hari.']);
        }

        $summary = $this->getUnclosedSummary($user);

        if ($summary['total_orders'] === 0) {
            return redirect()->route('admin.closing.index')
                ->withErrors(['closing' => 'Tidak ada transaksi yang perlu di-close.']);
        }

        return view('admin.closing.create', compact('summary'));
    }

    /**
     * Submit closing.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'cash_counted'  => 'required|numeric|min:0',
            'cashier_notes' => 'nullable|string|max:2000',
        ]);

        $user = auth()->user();

        // closing_date_check
        $todayClosing = \App\Models\DailyClosing::where('cashier_id', $user->id)
            ->whereDate('closing_date', today())
            ->whereIn('status', ['pending', 'approved', 'approved_with_notes'])
            ->first();

        if ($todayClosing) {
            return redirect()->route('admin.closing.index')
                ->withErrors(['closing' => 'Anda sudah submit closing hari ini.']);
        }

        $summary = $this->getUnclosedSummary($user);

        if ($summary['total_orders'] === 0) {
            return back()->withErrors(['closing' => 'Tidak ada transaksi yang perlu di-close.']);
        }

        $cashExpected = $summary['payment_breakdown']['cash'] ?? 0;
        $cashCounted = $validated['cash_counted'];
        $cashDifference = $cashCounted - $cashExpected;

        DB::transaction(function () use ($summary, $validated, $cashExpected, $cashCounted, $cashDifference, $user) {
            $closing = DailyClosing::create([
                'closing_date'        => today(),
                'cashier_id'          => $user->id,
                'total_orders_count'  => $summary['total_orders'],
                'total_amount'        => $summary['total_amount'],
                'payment_breakdown'   => $summary['payment_breakdown'],
                'category_breakdown'  => $summary['category_breakdown'],
                'cash_counted'        => $cashCounted,
                'cash_expected'       => $cashExpected,
                'cash_difference'     => $cashDifference,
                'cashier_notes'       => $validated['cashier_notes'],
                'status'              => DailyClosing::STATUS_PENDING,
                'order_ids'           => $summary['order_ids'],
            ]);

            // Mark orders sebagai sudah ter-close
            Order::whereIn('id', $summary['order_ids'])
                ->update(['closing_id' => $closing->id]);
        });

        return redirect()->route('admin.closing.index')
            ->with('success', 'Closing berhasil disubmit. Menunggu approval admin.');
    }

    /**
     * Lihat detail satu closing.
     */
    public function show(DailyClosing $closing)
    {
        // Kasir cuma boleh lihat closing-nya sendiri, kecuali admin
        $user = auth()->user();
        if (!$user->isAdmin() && $closing->cashier_id !== $user->id) {
            abort(403, 'Anda tidak boleh melihat closing user lain.');
        }

        $orders = Order::with(['items.product.category', 'customer'])
            ->whereIn('id', $closing->order_ids ?? [])
            ->orderBy('created_at')
            ->get();

        return view('admin.closing.show', compact('closing', 'orders'));
    }

    /**
     * Admin approve closing.
     */
    public function approve(Request $request, DailyClosing $closing)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya admin yang bisa approve.');
        }

        if (!$closing->isPending()) {
            return back()->withErrors(['closing' => 'Closing ini sudah pernah di-review.']);
        }

        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $closing->update([
            'status'      => DailyClosing::STATUS_APPROVED,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);

        return redirect()->route('admin.closing.index')
            ->with('success', "Closing {$closing->id} disetujui.");
    }

    /**
     * Admin reject closing.
     */
    public function reject(Request $request, DailyClosing $closing)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya admin yang bisa reject.');
        }

        if (!$closing->isPending()) {
            return back()->withErrors(['closing' => 'Closing ini sudah pernah di-review.']);
        }

        $validated = $request->validate([
            'admin_notes' => 'required|string|min:5|max:2000',
        ], [
            'admin_notes.required' => 'Wajib isi alasan reject.',
            'admin_notes.min'      => 'Alasan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($closing, $validated) {
            $closing->update([
                'status'      => DailyClosing::STATUS_REJECTED,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'admin_notes' => $validated['admin_notes'],
            ]);

            // Lepaskan orders supaya bisa di-close ulang
            Order::where('closing_id', $closing->id)
                ->update(['closing_id' => null]);
        });

        return redirect()->route('admin.closing.index')
            ->with('success', "Closing {$closing->id} ditolak. Kasir bisa submit ulang.");
    }

    /**
     * Helper: hitung summary transaksi yang belum di-close.
     */
    private function getUnclosedSummary($user): array
    {
        // Order yang dibayar HARI INI dan belum punya closing_id
        $orders = Order::with(['items.product.category'])
            ->whereDate('paid_at', today())
            ->whereNotNull('paid_at')
            ->whereNull('closing_id')
            ->get();

        $totalAmount = $orders->sum('total');

        // Breakdown per metode bayar
        $paymentBreakdown = $orders->groupBy('payment_method')
            ->map(fn($g) => $g->sum('total'))
            ->toArray();

        // Breakdown per kategori
        $categoryBreakdown = [];
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $cat = $item->product->category;
                if (!$cat) continue;
                $key = $cat->name;
                $itemTotal = $item->price * $item->quantity;
                $categoryBreakdown[$key] = ($categoryBreakdown[$key] ?? 0) + $itemTotal;
            }
        }

        return [
            'total_orders'        => $orders->count(),
            'total_amount'        => $totalAmount,
            'payment_breakdown'   => $paymentBreakdown,
            'category_breakdown'  => $categoryBreakdown,
            'order_ids'           => $orders->pluck('id')->toArray(),
            'orders'              => $orders,
        ];
    }
}
