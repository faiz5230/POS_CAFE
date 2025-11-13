{{--
================================================================================
  ROUTES PATCH — Per-Item Kitchen Routes
================================================================================
  TAMBAHKAN ke routes/web.php di dalam group admin Kitchen (atau buat group baru).

  Cari group yang sudah ada:

      Route::prefix('kitchen')->name('kitchen.')->middleware('permission:kitchen.view')->group(...)

  Tambahkan route per-item DI DALAM group ini.
================================================================================

PHP CODE (untuk paste ke routes/web.php):
--}}

Route::prefix('kitchen')
    ->name('kitchen.')
    ->middleware('permission:kitchen.view')
    ->group(function (): void {

        // Route LIST (sudah ada — biarkan)
        Route::get('/', [\App\Http\Controllers\Kitchen\KitchenController::class, 'index'])
            ->name('index');

        Route::get('/live-data', [\App\Http\Controllers\Kitchen\KitchenController::class, 'liveData'])
            ->name('live');

        // Route per ITEM (BARU — tambahkan)
        Route::prefix('items')->name('items.')->group(function () {
            Route::post('{item}/start',   [\App\Http\Controllers\Kitchen\KitchenController::class, 'startItem'])->name('start');
            Route::post('{item}/ready',   [\App\Http\Controllers\Kitchen\KitchenController::class, 'readyItem'])->name('ready');
            Route::post('{item}/served',  [\App\Http\Controllers\Kitchen\KitchenController::class, 'servedItem'])->name('served');
            Route::post('{item}/cancel',  [\App\Http\Controllers\Kitchen\KitchenController::class, 'cancelItem'])->name('cancel');
        });

        // Route lama per ORDER (boleh dipertahankan untuk backward compat)
        // ATAU dihapus kalau kitchen sekarang full per-item
    });
