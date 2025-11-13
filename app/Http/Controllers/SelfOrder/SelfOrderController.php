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
use App\Services\StockValidator;
use App\Exceptions\InsufficientStockException;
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

        // Ambil kategori aktif beserta produknya
        // PATCHED: jangan filter Product.quantity > 0 untuk produk yang punya recipe
        // (karena stok-nya dihitung dari supplier_items, bukan Product.quantity)
        $categories = Category::active()->ordered()
            ->with(['products' => function ($q) {
                $q->where('status', true)->orderBy('name')
                  ->with('recipeItems'); // eager load recipe untuk stock check
            }])
            ->get()
            ->map(function ($cat) {
                // Filter produk: tampilkan kalau status aktif DAN
                //   - Punya recipe (stok dicek via recipe), ATAU
                //   - Tidak punya recipe DAN quantity > 0
                $cat->products = $cat->products->filter(function ($p) {
                    if ($p->recipeItems->isNotEmpty()) return true;  // recipe-tracked
                    return $p->quantity > 0;                          // legacy quantity
                })->values();
                return $cat;
            })
            ->filter(fn($cat) => $cat->products->count() > 0)
            ->values();

        $uncategorized = Product::where('status', true)
            ->whereNull('category_id')
            ->orderBy('name')
            ->with('recipeItems')
            ->get()
            ->filter(function ($p) {
                if ($p->recipeItems->isNotEmpty()) return true;
                return $p->quantity > 0;
            })
            ->values();

        // PATCHED: Tambah info stok per produk (untuk indicator di UI)
        $validator = app(StockValidator::class);
        $showStockStatus = \App\Models\AppSetting::get('show_stock_status_on_menu', true);

        $stockStatusMap = [];
        if ($showStockStatus) {
            $allProducts = $categories->flatMap->products->merge($uncategorized);
            foreach ($allProducts as $p) {
                $stockStatusMap[$p->id] = $this->buildStockStatus($p, $validator);
            }
        }

        $setting = Setting::first();
        $cartCount = OnlineCart::where('table_id', $table->id)
            ->where('session_id', Session::get($sessionKey))
            ->sum('quantity');

        return view('self_order.menu', compact(
            'table', 'categories', 'uncategorized', 'setting', 'cartCount',
            'stockStatusMap', 'showStockStatus'
        ));
    }

    /**
     * PATCHED: Helper untuk build stock status per produk.
     * Routing: kalau ada recipe → cek via SupplierItem; kalau tidak → cek Product.quantity.
     */
    private function buildStockStatus($product, StockValidator $validator): array
    {
        // Produk dengan recipe → pakai inventory bahan
        if ($product->recipeItems->isNotEmpty()) {
            $max = $validator->getMaxAvailableQty($product);
            if ($max === null)  return ['level' => 'untracked', 'label' => '', 'max' => null];
            if ($max <= 0)      return ['level' => 'out',       'label' => '❌ Stok Habis',    'max' => 0];
            if ($max <= 5)      return ['level' => 'low',       'label' => '⚠️ Hampir Habis', 'max' => $max];
            return ['level' => 'available', 'label' => '', 'max' => $max];
        }

        // Produk tanpa recipe → pakai Product.quantity legacy
        $qty = (int) $product->quantity;
        if ($qty <= 0)  return ['level' => 'out', 'label' => '❌ Stok Habis',    'max' => 0];
        if ($qty <= 5)  return ['level' => 'low', 'label' => '⚠️ Hampir Habis', 'max' => $qty];
        return ['level' => 'available', 'label' => '', 'max' => $qty];
    }

    public function productDetail(string $qr_token, int $product_id)
    {
        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $product = Product::where('status', true)->with(['category', 'recipeItems'])->findOrFail($product_id);

        // PATCHED: tambah stock status untuk product detail
        $validator = app(StockValidator::class);
        $stockStatus = $this->buildStockStatus($product, $validator);

        return view('self_order.product_detail', compact('table', 'product', 'stockStatus'));
    }

    public function addToCart(Request $request, string $qr_token)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1|max:99',
            'notes'      => 'nullable|string|max:500',
        ]);

        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $product = Product::with('recipeItems')->findOrFail($request->product_id);

        // PATCHED: Validasi sesuai routing
        $sessionKey = "table_session_{$table->id}";
        $sessionId = Session::get($sessionKey);
        if (!$sessionId) {
            $sessionId = 'T' . $table->id . '-' . now()->timestamp;
            Session::put($sessionKey, $sessionId);
        }

        // Hitung qty kalau item ini di-add ke cart
        $existing = OnlineCart::where('session_id', $sessionId)
            ->where('table_id', $table->id)
            ->where('product_id', $product->id)
            ->where('notes', $request->notes)
            ->first();
        $existingQty = $existing?->quantity ?? 0;
        $totalQty = $existingQty + (int) $request->quantity;

        // Routing validasi
        if ($product->recipeItems->isNotEmpty()) {
            // Validasi via recipe — cek total cart untuk produk ini
            $strictMode = \App\Models\AppSetting::get('strict_stock_mode', true);

            if ($strictMode) {
                $validator = app(StockValidator::class);

                // Kumpulkan SEMUA cart items aktif + simulasi qty baru
                $allCart = OnlineCart::where('session_id', $sessionId)
                    ->where('table_id', $table->id)
                    ->get()
                    ->groupBy('product_id')
                    ->map(fn($g, $pid) => [
                        'product_id' => $pid,
                        'quantity'   => $g->sum('quantity'),
                    ])
                    ->values()
                    ->toArray();

                // Update qty produk yang baru di-add
                $found = false;
                foreach ($allCart as &$ci) {
                    if ($ci['product_id'] == $product->id) {
                        $ci['quantity'] = $totalQty;
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $allCart[] = ['product_id' => $product->id, 'quantity' => $totalQty];
                }

                $check = $validator->validateCart($allCart);
                if (!$check['ok']) {
                    $maxAvailable = $validator->getMaxAvailableQty($product);
                    return back()->withErrors([
                        'quantity' => $maxAvailable !== null
                            ? "Stok bahan tidak cukup. Maksimal pesan: {$maxAvailable} buah."
                            : "Stok bahan tidak cukup."
                    ])->withInput();
                }
            }
        } else {
            // Legacy: validasi via Product.quantity
            if ($product->quantity < $totalQty) {
                return back()->withErrors([
                    'quantity' => "Stok tidak cukup. Tersisa: {$product->quantity}"
                ])->withInput();
            }
        }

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

        $items = OnlineCart::with(['product.recipeItems.supplierItem'])
            ->where('session_id', $sessionId)
            ->where('table_id', $table->id)
            ->get();

        $subtotal = $items->sum('subtotal');
        $setting = Setting::first();
        $taxRate = $setting->tax_rate ?? 0;
        $tax = $subtotal * ($taxRate / 100);
        $total = $subtotal + $tax;

        // PATCHED: Pre-validate stok di cart page (info early)
        $stockWarnings = [];
        if ($items->isNotEmpty()) {
            $validator = app(StockValidator::class);
            $cartItems = $items->map(fn($i) => [
                'product_id' => $i->product_id,
                'quantity'   => $i->quantity,
            ])->toArray();
            $check = $validator->validateCart($cartItems);
            if (!$check['ok']) {
                $stockWarnings = $check['shortages'];
            }

            // Cek juga produk legacy (tanpa recipe) — Product.quantity
            foreach ($items as $item) {
                $product = $item->product;
                if ($product && $product->recipeItems->isEmpty()) {
                    if ($product->quantity < $item->quantity) {
                        $stockWarnings[] = [
                            'item_name' => $product->name,
                            'needed'    => $item->quantity,
                            'available' => $product->quantity,
                            'unit'      => 'pcs',
                        ];
                    }
                }
            }
        }

        return view('self_order.cart', compact(
            'table', 'items', 'subtotal', 'tax', 'total', 'setting', 'taxRate',
            'stockWarnings'
        ));
    }

    public function updateCartItem(Request $request, string $qr_token, int $cart_id)
    {
        $request->validate(['quantity' => 'required|integer|min:1|max:99']);

        $table = Table::where('qr_token', $qr_token)->active()->firstOrFail();
        $item = OnlineCart::where('id', $cart_id)
            ->where('table_id', $table->id)
            ->with('product.recipeItems')
            ->firstOrFail();

        // PATCHED: Validasi update qty
        $product = $item->product;
        if ($product->recipeItems->isNotEmpty()) {
            $strictMode = \App\Models\AppSetting::get('strict_stock_mode', true);
            if ($strictMode) {
                $validator = app(StockValidator::class);
                $sessionId = Session::get("table_session_{$table->id}");

                // Simulasi semua cart dengan qty baru
                $allCart = OnlineCart::where('session_id', $sessionId)
                    ->where('table_id', $table->id)
                    ->get()
                    ->groupBy('product_id')
                    ->map(function ($g, $pid) use ($cart_id, $request, $item) {
                        // Untuk produk yang sedang di-update, ganti qty-nya
                        if ($pid == $item->product_id) {
                            $otherQty = $g->where('id', '!=', $cart_id)->sum('quantity');
                            return ['product_id' => $pid, 'quantity' => $otherQty + (int) $request->quantity];
                        }
                        return ['product_id' => $pid, 'quantity' => $g->sum('quantity')];
                    })
                    ->values()
                    ->toArray();

                $check = $validator->validateCart($allCart);
                if (!$check['ok']) {
                    $max = $validator->getMaxAvailableQty($product);
                    return back()->withErrors([
                        'quantity' => "Stok tidak cukup. Maksimal: " . ($max ?? '?')
                    ]);
                }
            }
        } else {
            // Legacy
            if ($product->quantity < $request->quantity) {
                return back()->withErrors([
                    'quantity' => "Stok tidak cukup. Tersisa: {$product->quantity}"
                ]);
            }
        }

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

        $items = OnlineCart::with('product.recipeItems')
            ->where('session_id', $sessionId)
            ->where('table_id', $table->id)
            ->get();

        if ($items->isEmpty()) {
            return redirect()->route('self_order.menu', $qr_token)
                ->withErrors(['cart' => 'Keranjang kosong.']);
        }

        // ============================================================
        // PATCHED: VALIDASI STOK FINAL SEBELUM SUBMIT
        // ============================================================
        $validator = app(StockValidator::class);

        // 1. Validasi recipe-based via StockValidator (untuk produk dengan recipe)
        $cartForValidator = $items->map(fn($i) => [
            'product_id' => $i->product_id,
            'quantity'   => $i->quantity,
        ])->toArray();

        try {
            $validator->enforceCart($cartForValidator);
        } catch (InsufficientStockException $e) {
            return redirect()->route('self_order.cart', $qr_token)
                ->withErrors(['stock' => $e->getDetailedMessage()]);
        }

        // 2. Validasi legacy Product.quantity untuk produk tanpa recipe
        $strictMode = \App\Models\AppSetting::get('strict_stock_mode', true);
        if ($strictMode) {
            foreach ($items as $cartItem) {
                $product = $cartItem->product;
                if ($product && $product->recipeItems->isEmpty()) {
                    if ($product->quantity < $cartItem->quantity) {
                        return redirect()->route('self_order.cart', $qr_token)
                            ->withErrors([
                                'stock' => "Stok {$product->name} tidak cukup. Tersisa: {$product->quantity}"
                            ]);
                    }
                }
            }
        }

        $setting = Setting::first();
        $taxRate = $setting->tax_rate ?? 0;
        $order = null;

        try {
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
                    // OrderItem create akan trigger OrderItemObserver yang auto-deduct
                    // stok bahan via supplier_items (untuk produk dengan recipe).
                    OrderItem::create([
                        'order_id'   => $order->id,
                        'product_id' => $cartItem->product_id,
                        'price'      => $cartItem->price_snapshot,
                        'quantity'   => $cartItem->quantity,
                        'notes'      => $cartItem->notes,
                    ]);

                    // Legacy: untuk produk tanpa recipe, decrement Product.quantity
                    $product = $cartItem->product;
                    if ($product && $product->recipeItems->isEmpty()) {
                        $product->decrement('quantity', $cartItem->quantity);
                    }
                    // Note: produk dengan recipe TIDAK di-decrement quantity-nya,
                    // karena stok dihitung dari supplier_items.
                }

                OnlineCart::where('session_id', $sessionId)
                    ->where('table_id', $table->id)
                    ->delete();
            });
        } catch (InsufficientStockException $e) {
            // Safety net: kalau observer throw saat OrderItem::create
            return redirect()->route('self_order.cart', $qr_token)
                ->withErrors(['stock' => $e->getDetailedMessage()]);
        }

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

    /**
     * Halaman tracking PER MEJA — tampilkan semua pesanan aktif di meja ini.
     */
    public function trackTable($qr_token)
    {
        $table = \App\Models\Table::where('qr_token', $qr_token)
            ->where('is_active', true)
            ->firstOrFail();

        $safetyThreshold = now()->subMinutes(30);

        $orders = \App\Models\Order::with(['items.product.category'])
            ->where('table_id', $table->id)
            ->where('order_type', 'self_order')
            ->whereNull('paid_at')
            ->whereDate('created_at', today())
            ->orderBy('created_at', 'desc')
            ->get();

        $activeOrders = $orders->filter(function ($order) use ($safetyThreshold) {
            $items = $order->items->reject(fn($i) => $i->kitchen_status === 'cancelled');
            if ($items->isEmpty()) return false;

            $allServed = $items->every(fn($i) => $i->kitchen_status === 'served');
            if ($allServed) {
                $lastServedAt = $items->max('served_at');
                if ($lastServedAt && \Carbon\Carbon::parse($lastServedAt)->lt($safetyThreshold)) {
                    return false;
                }
            }
            return true;
        });

        return view('self_order.track-table', compact('table', 'qr_token', 'activeOrders'));
    }

    /**
     * JSON data untuk auto-refresh tracking page.
     */
    public function trackTableData($qr_token)
    {
        $table = \App\Models\Table::where('qr_token', $qr_token)->firstOrFail();

        $orders = \App\Models\Order::with(['items.product.category'])
            ->where('table_id', $table->id)
            ->where('order_type', 'self_order')
            ->whereNull('paid_at')
            ->whereDate('created_at', today())
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'count'      => $orders->count(),
            'updated_at' => now()->format('H:i:s'),
        ]);
    }
}
