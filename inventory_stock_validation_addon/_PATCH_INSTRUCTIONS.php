<?php
/**
 * ==========================================================================
 * MANUAL PATCH FILE — TIDAK DIPAKAI LANGSUNG
 * ==========================================================================
 * 
 * File ini berisi referensi kode yang HARUS DI-INJECT ke dalam:
 *  - app/Http/Controllers/SelfOrderController.php (atau controller checkout customer)
 *  - app/Http/Controllers/Admin/PosController.php (kalau ada untuk kasir manual order)
 * 
 * Lokasi inject: di method checkout/store/processOrder, sebelum Order::create()
 * 
 * ==========================================================================
 */

// ============================================================
// CONTOH 1: Validasi stok di SelfOrderController::checkout
// ============================================================

use App\Services\StockValidator;
use App\Exceptions\InsufficientStockException;

// Di method checkout(), sebelum buat Order::create(), tambahkan:

/**
 * Validate stok dari cart sebelum proses order.
 * Block kalau strict_stock_mode ON & stok tidak cukup.
 */
public function checkout(Request $request, $qr_token)
{
    $cart = OnlineCart::where('qr_token', $qr_token)
        ->where('status', 'active')
        ->with('items.product')
        ->firstOrFail();

    if ($cart->items->isEmpty()) {
        return back()->withErrors(['cart' => 'Cart kosong.']);
    }

    // ====== TAMBAHKAN BLOK INI ======
    $validator = app(\App\Services\StockValidator::class);
    
    $cartItems = $cart->items->map(fn($item) => [
        'product_id' => $item->product_id,
        'quantity'   => $item->quantity,
    ])->toArray();

    try {
        $validator->enforceCart($cartItems);
    } catch (\App\Exceptions\InsufficientStockException $e) {
        return back()->withErrors([
            'stock' => $e->getDetailedMessage(),
        ])->withInput();
    }
    // ====== END BLOK ======

    // ... lanjut ke logic existing untuk Order::create
}


// ============================================================
// CONTOH 2: Display stock indicator di menu customer
// ============================================================

// Di SelfOrderController::menu (yang return view menu produk):

public function menu($qr_token)
{
    $table = Table::where('qr_token', $qr_token)->firstOrFail();
    
    $products = Product::with(['category', 'recipeItems.supplierItem'])
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    // ====== TAMBAHKAN BLOK INI ======
    $validator = app(\App\Services\StockValidator::class);
    $showStockStatus = \App\Models\AppSetting::get('show_stock_status_on_menu', true);
    
    if ($showStockStatus) {
        $products->each(function ($product) use ($validator) {
            $product->stock_status = $this->getStockStatus($product, $validator);
        });
    }
    // ====== END BLOK ======

    return view('self-order.menu', compact('table', 'products', 'showStockStatus'));
}

private function getStockStatus($product, $validator)
{
    if ($product->recipeItems->isEmpty()) {
        return ['level' => 'untracked', 'label' => '', 'max' => null];
    }
    
    $max = $validator->getMaxAvailableQty($product);
    
    if ($max === null) return ['level' => 'untracked', 'label' => '', 'max' => null];
    if ($max <= 0)     return ['level' => 'out',       'label' => '❌ Stok Habis',    'max' => 0];
    if ($max <= 5)     return ['level' => 'low',       'label' => '⚠️ Hampir Habis', 'max' => $max];
    return ['level' => 'available', 'label' => '', 'max' => $max];
}


// ============================================================
// CONTOH 3: Display di menu blade view
// ============================================================
?>

{{-- Di view self-order/menu.blade.php, di kartu produk --}}
@if($showStockStatus && isset($product->stock_status))
    @php $status = $product->stock_status; @endphp
    
    @if($status['level'] === 'out')
        <span class="badge badge-danger">{{ $status['label'] }}</span>
        <button class="btn btn-secondary btn-block" disabled>Tidak Tersedia</button>
    @elseif($status['level'] === 'low')
        <span class="badge badge-warning">{{ $status['label'] }} (sisa {{ $status['max'] }})</span>
        <button class="btn btn-success" onclick="addToCart({{ $product->id }})">Tambah</button>
    @else
        <button class="btn btn-success" onclick="addToCart({{ $product->id }})">Tambah</button>
    @endif
@endif


<?php
// ============================================================
// CONTOH 4: Validasi di add-to-cart (opsional)
// ============================================================

// Di method addToCart, cek dulu apakah produk available:
public function addToCart(Request $request, $qr_token)
{
    $product = Product::with('recipeItems.supplierItem')->findOrFail($request->product_id);
    
    // ====== TAMBAHKAN BLOK INI ======
    $strictMode = \App\Models\AppSetting::get('strict_stock_mode', true);
    if ($strictMode && $product->recipeItems->isNotEmpty()) {
        $validator = app(\App\Services\StockValidator::class);
        $cart = OnlineCart::where('qr_token', $qr_token)->where('status', 'active')->first();
        
        // Hitung total qty kalau item ini di-add ke cart
        $existingQty = $cart?->items()->where('product_id', $product->id)->value('quantity') ?? 0;
        $newQty = $existingQty + (int) $request->quantity;
        
        $check = $validator->validateCart([[
            'product_id' => $product->id,
            'quantity'   => $newQty,
        ]]);
        
        if (!$check['ok']) {
            return back()->withErrors([
                'stock' => "Stok tidak cukup. Maksimal pesan: " . 
                    $validator->getMaxAvailableQty($product) . " buah.",
            ]);
        }
    }
    // ====== END BLOK ======
    
    // ... lanjut existing logic
}
