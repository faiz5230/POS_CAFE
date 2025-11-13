<?php

namespace App\Http\Controllers\SelfOrder;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\OnlineCart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class SelfOrderController extends Controller
{
    /**
     * Landing page customer — menu dengan grouping per kategori.
     */
    public function menu(string $qr_token)
    {
        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();

        if ($table->status === 'available') {
            $table->update(['status' => 'occupied']);
        }

        $sessionKey = "table_session_{$table->id}";
        if (!Session::has($sessionKey)) {
            Session::put($sessionKey, 'T' . $table->id . '-' . now()->timestamp);
        }

        // Ambil kategori aktif beserta produknya (yang aktif + stok > 0)
        $categories = Category::active()->ordered()
            ->with(['products' => function ($q) {
                $q->where('status', true)->where('quantity', '>', 0)->orderBy('name');
            }])
            ->get()
            // Buang kategori yang tidak punya produk tersedia
            ->filter(fn($cat) => $cat->products->count() > 0)
            ->values();

        // Cek kalau ada produk tanpa kategori (uncategorized) — tampilkan di section khusus
        $uncategorized = Product::where('status', true)
            ->where('quantity', '>', 0)
            ->whereNull('category_id')
            ->orderBy('name')
            ->get();

        $setting = Setting::first();
        $cartCount = OnlineCart::where('table_id', $table->id)
            ->where('session_id', Session::get($sessionKey))
            ->sum('quantity');

        return view('self_order.menu', compact(
            'table', 'categories', 'uncategorized', 'setting', 'cartCount'
        ));
    }

    public function productDetail(string $qr_token, int $product_id)
    {
        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $product = Product::where('status', true)->with('category')->findOrFail($product_id);

        return view('self_order.product_detail', compact('table', 'product'));
    }

    public function addToCart(Request $request, string $qr_token)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1|max:99',
            'notes'      => 'nullable|string|max:500',
        ]);

        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $product = Product::findOrFail($request->product_id);

        if ($product->quantity < $request->quantity) {
            return back()->withErrors(['quantity' => 'Stok tidak cukup. Tersisa: ' . $product->quantity]);
        }

        $sessionKey = "table_session_{$table->id}";
        $sessionId = Session::get($sessionKey);
        if (!$sessionId) {
            $sessionId = 'T' . $table->id . '-' . now()->timestamp;
            Session::put($sessionKey, $sessionId);
        }

        $existing = OnlineCart::where('session_id', $sessionId)
            ->where('table_id', $table->id)
            ->where('product_id', $product->id)
            ->where('notes', $request->notes)
            ->first();

        if ($existing) {
            $existing->increment('quantity', $request->quantity);
        } else {
            OnlineCart::create([
                'session_id'     => $sessionId,
                'table_id'       => $table->id,
                'product_id'     => $product->id,
                'quantity'       => $request->quantity,
                'notes'          => $request->notes,
                'price_snapshot' => $product->price,
            ]);
        }

        return redirect()->route('self_order.menu', $qr_token)
            ->with('success', "{$product->name} ditambahkan ke keranjang.");
    }

    public function cart(string $qr_token)
    {
        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $sessionKey = "table_session_{$table->id}";
        $sessionId = Session::get($sessionKey);

        $items = OnlineCart::with('product')
            ->where('session_id', $sessionId)
            ->where('table_id', $table->id)
            ->get();

        $subtotal = $items->sum('subtotal');
        $setting = Setting::first();
        $taxRate = $setting->tax_rate ?? 0;
        $tax = $subtotal * ($taxRate / 100);
        $total = $subtotal + $tax;

        return view('self_order.cart', compact('table', 'items', 'subtotal', 'tax', 'total', 'setting', 'taxRate'));
    }

    public function updateCartItem(Request $request, string $qr_token, int $cart_id)
    {
        $request->validate(['quantity' => 'required|integer|min:1|max:99']);

        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $item = OnlineCart::where('id', $cart_id)
            ->where('table_id', $table->id)
            ->firstOrFail();

        $item->update(['quantity' => $request->quantity]);
        return redirect()->route('self_order.cart', $qr_token);
    }

    public function removeCartItem(string $qr_token, int $cart_id)
    {
        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        OnlineCart::where('id', $cart_id)->where('table_id', $table->id)->delete();

        return redirect()->route('self_order.cart', $qr_token)
            ->with('success', 'Item dihapus dari keranjang.');
    }

    public function submitOrder(Request $request, string $qr_token)
    {
        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $sessionKey = "table_session_{$table->id}";
        $sessionId = Session::get($sessionKey);

        $items = OnlineCart::with('product')
            ->where('session_id', $sessionId)
            ->where('table_id', $table->id)
            ->get();

        if ($items->isEmpty()) {
            return redirect()->route('self_order.menu', $qr_token)
                ->withErrors(['cart' => 'Keranjang kosong.']);
        }

        $setting = Setting::first();
        $taxRate = $setting->tax_rate ?? 0;
        $order = null;

        DB::transaction(function () use ($items, $table, $taxRate, &$order, $sessionId) {
            $subtotal = $items->sum('subtotal');
            $tax = $subtotal * ($taxRate / 100);

            $order = Order::create([
                'customer_id'    => null,
                'user_id'        => null,
                'table_id'       => $table->id,
                'order_type'     => 'self_order',
                'kitchen_status' => 'pending',
                'tax'            => $tax,
                'discount'       => 0,
                'total'          => $subtotal + $tax,
            ]);

            foreach ($items as $cartItem) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $cartItem->product_id,
                    'price'      => $cartItem->price_snapshot,
                    'quantity'   => $cartItem->quantity,
                    'notes'      => $cartItem->notes,
                ]);

                $cartItem->product->decrement('quantity', $cartItem->quantity);
            }

            OnlineCart::where('session_id', $sessionId)
                ->where('table_id', $table->id)
                ->delete();
        });

        return redirect()->route('self_order.track', ['qr_token' => $qr_token, 'order_id' => $order->id])
            ->with('success', 'Pesanan berhasil dikirim ke dapur!');
    }

    public function track(string $qr_token, int $order_id)
    {
        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $order = Order::with('items.product')
            ->where('id', $order_id)
            ->where('table_id', $table->id)
            ->firstOrFail();

        return view('self_order.track', compact('table', 'order'));
    }

    public function trackStatus(string $qr_token, int $order_id)
    {
        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $order = Order::where('id', $order_id)
            ->where('table_id', $table->id)
            ->firstOrFail();

        return response()->json([
            'kitchen_status'     => $order->kitchen_status,
            'kitchen_started_at' => $order->kitchen_started_at?->diffForHumans(),
            'kitchen_ready_at'   => $order->kitchen_ready_at?->diffForHumans(),
            'served_at'          => $order->served_at?->diffForHumans(),
        ]);
    }
}
