{{--
================================================================================
  ROUTES PATCH — Active Tables for Cashier
================================================================================
  TAMBAHKAN ke routes/web.php DI DALAM group admin (yang sudah ada).

  Permission: orders.process_payment (kasir & admin)
================================================================================
--}}

// Tambahkan ke group admin:

Route::prefix('tables/active')->name('admin.tables.active.')
    ->middleware('permission:orders.process_payment')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ActiveTableController::class, 'index'])
            ->name('index');
        Route::get('/{table}', [\App\Http\Controllers\Admin\ActiveTableController::class, 'show'])
            ->name('show');
        Route::post('/{table}/pay', [\App\Http\Controllers\Admin\ActiveTableController::class, 'processPayment'])
            ->name('pay');
    });
