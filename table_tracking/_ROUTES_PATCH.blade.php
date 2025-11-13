{{--
================================================================================
  ROUTES PATCH — Tracking Per Meja
================================================================================
  TAMBAHKAN ke routes/web.php DI DALAM group self_order yang sudah ada.

  Cari group:
      Route::prefix('order/{qr_token}')->name('self_order.')->group(...)

  Tambahkan 2 route ini di dalamnya.
================================================================================
--}}

// Tambahkan ke group self_order:

Route::get('/tracking', [\App\Http\Controllers\SelfOrder\SelfOrderController::class, 'trackTable'])
    ->name('tracking');

Route::get('/tracking/data', [\App\Http\Controllers\SelfOrder\SelfOrderController::class, 'trackTableData'])
    ->name('tracking.data');
