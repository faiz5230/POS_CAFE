<?php

use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Inventory\ProductController;
use App\Http\Controllers\Inventory\PurchaseCartController;
use App\Http\Controllers\Inventory\PurchaseController;
use App\Http\Controllers\Kitchen\KitchenController;
use App\Http\Controllers\Management\CustomerController;
use App\Http\Controllers\Management\SupplierController;
use App\Http\Controllers\Pos\CartController;
use App\Http\Controllers\Pos\OrderController;
use App\Http\Controllers\SelfOrder\SelfOrderController;
use App\Http\Controllers\Settings\SettingController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn(): Redirector|RedirectResponse => redirect('/admin'));

Auth::routes();

/*
|--------------------------------------------------------------------------
| Customer Self-Order Routes (PUBLIC — tidak perlu login)
|--------------------------------------------------------------------------
| Customer scan QR di meja akan membuka URL /order/{qr_token}.
*/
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

    Route::get('/tracking', [SelfOrderController::class, 'trackTable'])->name('tracking');
    Route::get('/tracking/data', [SelfOrderController::class, 'trackTableData'])->name('tracking.data');
});

/*
|--------------------------------------------------------------------------
| Admin Routes (wajib login)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth', 'locale'])->group(function (): void {

    // Settings — Stock Validation Addon
    Route::get('/settings',   [\App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('admin.settings.index');
    Route::patch('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('admin.settings.update');
        // === INVENTORY ADDON ===
        // Supplier Categories (admin only)
        Route::prefix('supplier-categories')->name('admin.supplier-categories.')
            ->middleware('role:admin')->group(function () {
                Route::get('/',                     [\App\Http\Controllers\Admin\SupplierCategoryController::class, 'index'])->name('index');
                Route::post('/',                    [\App\Http\Controllers\Admin\SupplierCategoryController::class, 'storeCategory'])->name('store-cat');
                Route::put('/{category}',           [\App\Http\Controllers\Admin\SupplierCategoryController::class, 'updateCategory'])->name('update-cat');
                Route::delete('/{category}',        [\App\Http\Controllers\Admin\SupplierCategoryController::class, 'deleteCategory'])->name('destroy-cat');
                Route::post('/{category}/sub',      [\App\Http\Controllers\Admin\SupplierCategoryController::class, 'storeSubcategory'])->name('store-sub');
                Route::delete('/sub/{subcategory}', [\App\Http\Controllers\Admin\SupplierCategoryController::class, 'deleteSubcategory'])->name('destroy-sub');
            });

        // Supplier Items
        Route::resource('supplier-items', \App\Http\Controllers\Admin\SupplierItemController::class)
            ->names('admin.supplier-items')
            ->middleware('permission:inventory.manage');
        Route::get('supplier-items-subcategories', [\App\Http\Controllers\Admin\SupplierItemController::class, 'getSubcategories'])
            ->name('admin.supplier-items.subcategories');

        // Purchases (rewrite)
        Route::prefix('purchases')->name('admin.purchases.')
            ->middleware('permission:purchases.manage')->group(function () {
                Route::get('/',           [\App\Http\Controllers\Admin\PurchaseController::class, 'index'])->name('index');
                Route::get('/create',     [\App\Http\Controllers\Admin\PurchaseController::class, 'create'])->name('create');
                Route::post('/',          [\App\Http\Controllers\Admin\PurchaseController::class, 'store'])->name('store');
                Route::get('/{purchase}', [\App\Http\Controllers\Admin\PurchaseController::class, 'show'])->name('show');
                Route::post('/{purchase}/approve', [\App\Http\Controllers\Admin\PurchaseController::class, 'approve'])->name('approve');
                Route::post('/{purchase}/reject',  [\App\Http\Controllers\Admin\PurchaseController::class, 'reject'])->name('reject');
                Route::delete('/{purchase}',       [\App\Http\Controllers\Admin\PurchaseController::class, 'destroy'])->name('destroy');
            });

        // Stock Management
        Route::prefix('stock')->name('admin.stock.')
            ->middleware('permission:inventory.view')->group(function () {
                Route::get('/',                  [\App\Http\Controllers\Admin\StockController::class, 'index'])->name('index');
                Route::get('/dashboard',         [\App\Http\Controllers\Admin\StockController::class, 'dashboard'])->name('dashboard');
                Route::get('/{item}/history',    [\App\Http\Controllers\Admin\StockController::class, 'history'])->name('history');
                Route::get('/{item}/adjust',     [\App\Http\Controllers\Admin\StockController::class, 'adjustForm'])->name('adjust-form');
                Route::post('/{item}/adjust',    [\App\Http\Controllers\Admin\StockController::class, 'adjustSave'])->name('adjust-save');
            });

        // Recipes
        Route::prefix('recipes')->name('admin.recipes.')
            ->middleware('permission:recipes.manage')->group(function () {
                Route::get('/',               [\App\Http\Controllers\Admin\RecipeController::class, 'index'])->name('index');
                Route::get('/{product}/edit', [\App\Http\Controllers\Admin\RecipeController::class, 'edit'])->name('edit');
                Route::put('/{product}',      [\App\Http\Controllers\Admin\RecipeController::class, 'update'])->name('update');
            });

        // Daily Closing Routes
        Route::prefix('closing')->name('admin.closing.')
            ->middleware('permission:closing.create')
            ->group(function () {
                Route::get('/',                [\App\Http\Controllers\Admin\ClosingController::class, 'index'])->name('index');
                Route::get('/create',          [\App\Http\Controllers\Admin\ClosingController::class, 'create'])->name('create');
                Route::post('/',               [\App\Http\Controllers\Admin\ClosingController::class, 'store'])->name('store');
                Route::get('/{closing}',       [\App\Http\Controllers\Admin\ClosingController::class, 'show'])->name('show');
                Route::post('/{closing}/approve', [\App\Http\Controllers\Admin\ClosingController::class, 'approve'])->name('approve');
                Route::post('/{closing}/reject',  [\App\Http\Controllers\Admin\ClosingController::class, 'reject'])->name('reject');
            });

        // Active Tables — kasir untuk handle pembayaran
        Route::prefix('tables/active')->name('admin.tables.active.')
            ->middleware('permission:orders.process_payment')
            ->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\ActiveTableController::class, 'index'])->name('index');
                Route::get('/{table}', [\App\Http\Controllers\Admin\ActiveTableController::class, 'show'])->name('show');
                Route::post('/{table}/pay', [\App\Http\Controllers\Admin\ActiveTableController::class, 'processPayment'])->name('pay');
            });

    Route::get('/', HomeController::class)->middleware(['redirect.role','permission:dashboard.view'])->name('home');
    // DISABLED — diganti oleh admin.settings.index dari Stock Validation Addon
    // Route::get('/settings', [SettingController::class, 'index'])->name('settings.index')->middleware('permission:settings.manage');
    // DISABLED — diganti oleh admin.settings.update
    // Route::post('/settings', [SettingController::class, 'store'])->name('settings.store')->middleware('permission:settings.manage');
    // === Addon: List per Category ===
    Route::get('/products/grouped', [
        \App\Http\Controllers\Admin\GroupedProductsController::class, 'index'
    ])->name('products.grouped');

    Route::get('/categories/{category}/products', [
        \App\Http\Controllers\Admin\CategoryController::class, 'products'
    ])->name('categories.products');

    Route::post('/categories/{category}/move-products', [
        \App\Http\Controllers\Admin\CategoryController::class, 'moveProducts'
    ])->name('categories.move-products');
    // === End Addon ===
    // User Management — admin only
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
        Route::post('users/{user}/toggle-active', [
            \App\Http\Controllers\Admin\UserController::class, 'toggleActive'
        ])->name('users.toggle-active');
    });
    Route::resource('products', ProductController::class)->middleware('permission:products.view');
    // Grouped products view
    Route::get('/products/grouped', [
        \App\Http\Controllers\Admin\GroupedProductsController::class, 'index'
    ])->name('products.grouped');

    // Category detail — list produk per kategori
    Route::get('/categories/{category}/products', [
        \App\Http\Controllers\Admin\CategoryController::class, 'products'
    ])->name('categories.products');


    // Products — butuh permission products.view
    Route::resource('products', ProductController::class)
    ->middleware('permission:products.view');

    // Categories — admin only
    Route::resource('categories', \App\Http\Controllers\Admin\CategoryController::class)
    ->middleware('role:admin');

    // Kitchen — butuh kitchen.view
    Route::prefix('kitchen')->middleware('permission:kitchen.view')->name('kitchen.')->group(function () {

        // Per-Item Kitchen Routes
        Route::prefix('items')->name('items.')->group(function () {
            Route::post('{item}/start',  [\App\Http\Controllers\Kitchen\KitchenController::class, 'startItem'])->name('start');
            Route::post('{item}/ready',  [\App\Http\Controllers\Kitchen\KitchenController::class, 'readyItem'])->name('ready');
            Route::post('{item}/served', [\App\Http\Controllers\Kitchen\KitchenController::class, 'servedItem'])->name('served');
            Route::post('{item}/cancel', [\App\Http\Controllers\Kitchen\KitchenController::class, 'cancelItem'])->name('cancel');
        });
    // ... route kitchen yang sudah ada
    });
    // Bulk move products antar kategori
    Route::post('/categories/{category}/move-products', [
        \App\Http\Controllers\Admin\CategoryController::class, 'moveProducts'
    ])->name('categories.move-products');
    Route::resource('categories', \App\Http\Controllers\Admin\CategoryController::class);
    Route::resource('customers', CustomerController::class)->middleware('permission:customers.view');
    Route::resource('orders', OrderController::class)->middleware('permission:orders.view');
    Route::resource('suppliers', SupplierController::class)->middleware('permission:suppliers.manage');

    // POS Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store')->middleware('permission:pos.access');
    Route::post('/cart/change-qty', [CartController::class, 'changeQty'])->middleware('permission:pos.access');
    Route::delete('/cart/delete', [CartController::class, 'delete']);
    Route::delete('/cart/empty', [CartController::class, 'empty']);

    // Purchases
    Route::get('/purchases/data', [PurchaseController::class, 'data'])->name('purchases.data')->middleware('permission:purchases.manage');
    Route::get('/purchases/{purchase}/receipt', [PurchaseController::class, 'receipt'])->name('purchases.receipt')->middleware('permission:purchases.manage');
    Route::resource('purchases', PurchaseController::class)->middleware('permission:purchases.manage');

    // Purchase Cart API
    Route::prefix('purchase-cart')->name('purchase-cart.')->group(function (): void {
        Route::get('/',            [PurchaseCartController::class, 'index'])->name('index');
        Route::post('/',           [PurchaseCartController::class, 'store'])->name('store');
        Route::post('/change-qty', [PurchaseCartController::class, 'changeQty'])->name('change-qty');
        Route::post('/change-price', [PurchaseCartController::class, 'changePrice'])->name('change-price');
        Route::delete('/delete',   [PurchaseCartController::class, 'delete'])->name('delete');
        Route::delete('/empty',    [PurchaseCartController::class, 'empty'])->name('empty');
    });

    // Orders - Partial Payment
    Route::post('/orders/partial-payment', [OrderController::class, 'partialPayment'])->name('orders.partial-payment')->middleware('permission:orders.process_payment');

    // Translations
    Route::get('/locale/{type}', function ($type) {
        $translations = trans($type);
        return response()->json($translations);
    });

    // Language Switch
    Route::get('/lang-switch/{lang}', function ($lang) {
        $supportedLocales = ['en', 'es'];

        if (in_array($lang, $supportedLocales)) {
            session(['locale' => $lang]);
            app()->setLocale($lang);
        }

        return redirect()->back();
    })->name('lang.switch');

    /*
    |----------------------------------------------------------------------
    | SELF-ORDER ADDON — Admin Routes
    |----------------------------------------------------------------------
    */

    // Manajemen Meja + QR Code
    Route::get('/tables/{table}/qr',             [TableController::class, 'qr'])->name('tables.qr');
    Route::post('/tables/{table}/regenerate-qr', [TableController::class, 'regenerateQr'])->name('tables.regenerate-qr');
    Route::resource('tables', TableController::class)->middleware('permission:tables.view');

    // Kitchen Display System
    Route::prefix('kitchen')->name('kitchen.')->middleware('permission:kitchen.view')->group(function (): void {
        Route::get('/',                [KitchenController::class, 'index'])->name('index');
        Route::get('/live',            [KitchenController::class, 'liveData'])->name('live');
        Route::post('/{order}/start',  [KitchenController::class, 'start'])->name('start');
        Route::post('/{order}/ready',  [KitchenController::class, 'ready'])->name('ready');
        Route::post('/{order}/served', [KitchenController::class, 'served'])->name('served');
        Route::post('/{order}/cancel', [KitchenController::class, 'cancel'])->name('cancel');
    });
   // User Management — admin only
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
        Route::post('users/{user}/toggle-active', [
            \App\Http\Controllers\Admin\UserController::class, 'toggleActive'
        ])->name('users.toggle-active');
    });
});
 
