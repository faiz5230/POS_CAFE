<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierCategory;
use App\Models\SupplierItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $query = Purchase::with(['supplier', 'creator', 'approver']);

        if ($q = $request->input('q')) {
            $query->where(function ($w) use ($q) {
                $w->where('purchase_number', 'like', "%{$q}%")
                  ->orWhere('invoice_number', 'like', "%{$q}%")
                  ->orWhereHas('supplier', fn($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($from = $request->input('from')) {
            $query->whereDate('purchase_date', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->whereDate('purchase_date', '<=', $to);
        }

        $purchases = $query->orderBy('purchase_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);

        $pendingCount = Purchase::where('status', Purchase::STATUS_PENDING)->count();

        return view('admin.purchases.index', compact('purchases', 'pendingCount'));
    }

    public function create(Request $request)
    {
        $mode = $request->input('mode', 'predefined');
        if (!in_array($mode, ['predefined', 'manual', 'invoice_upload'])) {
            $mode = 'predefined';
        }

        return view('admin.purchases.form', [
            'purchase' => new Purchase([
                'purchase_date' => today(),
                'input_mode' => $mode,
                'status' => Purchase::STATUS_DRAFT,
            ]),
            'mode' => $mode,
            'suppliers' => Supplier::orderBy('first_name')->get(),
            'categories' => SupplierCategory::active()->orderBy('sort_order')->get(),
            'items' => SupplierItem::active()->with('subcategory')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_date' => 'required|date',
            'supplier_id' => 'required|exists:suppliers,id',
            'input_mode' => 'required|in:predefined,manual,invoice_upload',
            'invoice_number' => 'nullable|string|max:50',
            'invoice_image' => 'nullable|image|max:5120',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'payment_method' => 'nullable|string|in:cash,transfer,credit_term',
            'due_date' => 'nullable|date',
            'submit_action' => 'required|in:save_draft,submit_approval',

            'items' => 'required|array|min:1',
            'items.*.supplier_item_id' => 'nullable|exists:supplier_items,id',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.unit' => 'required|string|max:20',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $purchase = DB::transaction(function () use ($validated, $request) {
            // Hitung subtotal
            $subtotal = collect($validated['items'])->sum(
                fn($i) => $i['quantity'] * $i['unit_price']
            );

            $discount = $validated['discount'] ?? 0;
            $tax = $validated['tax'] ?? 0;
            $total = $subtotal - $discount + $tax;

            // Upload invoice image kalau ada
            $invoicePath = null;
            if ($request->hasFile('invoice_image')) {
                $invoicePath = $request->file('invoice_image')
                    ->store('purchase_invoices', 'public');
            }

            // Status: kalau submit_approval → pending, kalau save_draft → draft
            $status = $validated['submit_action'] === 'submit_approval'
                ? Purchase::STATUS_PENDING
                : Purchase::STATUS_DRAFT;

            $purchase = Purchase::create([
                'purchase_number'    => Purchase::generatePurchaseNumber(),
                'purchase_date'      => $validated['purchase_date'],
                'supplier_id'        => $validated['supplier_id'],
                'input_mode'         => $validated['input_mode'],
                'invoice_image_path' => $invoicePath,
                'invoice_number'     => $validated['invoice_number'] ?? null,
                'subtotal'           => $subtotal,
                'discount'           => $discount,
                'tax'                => $tax,
                'total'              => $total,
                'status'             => $status,
                'notes'              => $validated['notes'] ?? null,
                'created_by'         => auth()->id(),
                'payment_method'     => $validated['payment_method'] ?? null,
                'due_date'           => $validated['due_date'] ?? null,
            ]);

            foreach ($validated['items'] as $itemData) {
                $purchase->items()->create([
                    'supplier_item_id' => $itemData['supplier_item_id'] ?? null,
                    'item_name' => $itemData['item_name'],
                    'unit' => $itemData['unit'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'subtotal' => $itemData['quantity'] * $itemData['unit_price'],
                ]);
            }

            return $purchase;
        });

        $msg = $purchase->status === Purchase::STATUS_PENDING
            ? "Pembelian {$purchase->purchase_number} disubmit untuk approval."
            : "Pembelian {$purchase->purchase_number} disimpan sebagai draft.";

        return redirect()->route('admin.purchases.show', $purchase)
            ->with('success', $msg);
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'items.supplierItem', 'creator', 'approver']);
        return view('admin.purchases.show', compact('purchase'));
    }

    public function approve(Purchase $purchase)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya admin yang bisa approve.');
        }

        if (!$purchase->isPending()) {
            return back()->withErrors(['purchase' => 'Hanya pembelian status pending yang bisa di-approve.']);
        }

        DB::transaction(function () use ($purchase) {
            $purchase->update([
                'status' => Purchase::STATUS_APPROVED,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            // Update stok untuk setiap item yang predefined
            foreach ($purchase->items as $item) {
                if ($item->supplier_item_id && $item->supplierItem) {
                    $supItem = $item->supplierItem;

                    // Hitung avg_price baru: ((avg_lama * stok_lama) + (harga_baru * qty_baru)) / (stok_lama + qty_baru)
                    $oldStock = $supItem->current_stock;
                    $oldValue = $oldStock * $supItem->avg_price;
                    $newValue = $item->quantity * $item->unit_price;
                    $newStock = $oldStock + $item->quantity;
                    $newAvgPrice = $newStock > 0 ? ($oldValue + $newValue) / $newStock : $item->unit_price;

                    $supItem->update([
                        'last_price' => $item->unit_price,
                        'avg_price'  => $newAvgPrice,
                    ]);

                    $supItem->adjustStock(
                        $item->quantity,
                        StockMovement::TYPE_PURCHASE,
                        'purchase',
                        $purchase->id,
                        $item->unit_price,
                        "Pembelian {$purchase->purchase_number}"
                    );
                }
            }
        });

        return redirect()->route('admin.purchases.show', $purchase)
            ->with('success', "Pembelian {$purchase->purchase_number} disetujui. Stok diperbarui.");
    }

    public function reject(Request $request, Purchase $purchase)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya admin yang bisa reject.');
        }

        if (!$purchase->isPending()) {
            return back()->withErrors(['purchase' => 'Hanya pembelian status pending yang bisa di-reject.']);
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|min:5|max:2000',
        ]);

        $purchase->update([
            'status' => Purchase::STATUS_REJECTED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return redirect()->route('admin.purchases.show', $purchase)
            ->with('success', 'Pembelian ditolak. Pembuat bisa edit dan submit ulang.');
    }

    public function destroy(Purchase $purchase)
    {
        if ($purchase->isApproved()) {
            return back()->withErrors(['purchase' => 'Pembelian yang sudah approved tidak bisa dihapus.']);
        }

        if ($purchase->invoice_image_path) {
            Storage::disk('public')->delete($purchase->invoice_image_path);
        }

        $purchase->delete();
        return redirect()->route('admin.purchases.index')
            ->with('success', 'Pembelian dihapus.');
    }
}
