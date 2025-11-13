<?php
/*
================================================================================
  SNIPPET ROUTES — SELF-ORDER QR
================================================================================
  File ini BUKAN untuk di-include. Ini hanya referensi kode yang
  harus Anda PASTE ke dalam file: routes/web.php

  Ikuti instruksi di INSTALL.md langkah 4.
================================================================================
*/

// ========== TAMBAHKAN use statements ini di ATAS web.php ==========

use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Kitchen\KitchenController;
use App\Http\Controllers\SelfOrder\SelfOrderController;


// ========== TAMBAHKAN ROUTE INI DI LUAR GROUP 'admin' ==========
// (Route public — customer tidak perlu login)

Route::prefix('order/{qr_token}')->name('self_order.')->group(function (): void {
    Route::get('/',                        [SelfOrderController::class, 'menu'])->name('menu');
    Route::get('/product/{product_id}',    [SelfOrderController::class, 'productDetail'])->name('product');
    Route::post('/add',                    [SelfOrderController::class, 'addToCart'])->name('add');
    Route::get('/cart',                    [SelfOrderController::class, 'cart'])->name('cart');
    Route::patch('/cart/{cart_id}',        [SelfOrderController::class, 'updateCartItem'])->name('cart.update');
    Route::delete('/cart/{cart_id}',       [SelfOrderController::class, 'removeCartItem'])->name('cart.remove');
    Route::post('/submit',                 [SelfOrderController::class, 'submitOrder'])->name('submit');
    Route::get('/track/{order_id}',        [SelfOrderController::class, 'track'])->name('track');
    Route::get('/track/{order_id}/status', [SelfOrderController::class, 'trackStatus'])->name('track.status');
});


// ========== TAMBAHKAN ROUTE INI DI DALAM GROUP 'admin' ==========
// Cari blok: Route::prefix('admin')->middleware(['auth', 'locale'])->group(function (): void {
// Lalu tambahkan di dalam group tersebut:

/*

    // ----- Manajemen Meja -----
    Route::get('/tables/{table}/qr',              [TableController::class, 'qr'])->name('tables.qr');
    Route::post('/tables/{table}/regenerate-qr',  [TableController::class, 'regenerateQr'])->name('tables.regenerate-qr');
    Route::resource('tables', TableController::class);

    // ----- Kitchen Display System -----
    Route::prefix('kitchen')->name('kitchen.')->group(function (): void {
        Route::get('/',                [KitchenController::class, 'index'])->name('index');
        Route::get('/live',            [KitchenController::class, 'liveData'])->name('live');
        Route::post('/{order}/start',  [KitchenController::class, 'start'])->name('start');
        Route::post('/{order}/ready',  [KitchenController::class, 'ready'])->name('ready');
        Route::post('/{order}/served', [KitchenController::class, 'served'])->name('served');
        Route::post('/{order}/cancel', [KitchenController::class, 'cancel'])->name('cancel');
    });

*/
