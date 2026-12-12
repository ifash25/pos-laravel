<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KdsController;
use App\Http\Controllers\OwnerBackofficeController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\QrOrderController;
use App\Http\Controllers\SuperadminController;
use App\Models\SubscriptionPlan;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check() && request('from') !== 'expired') {
        return match (auth()->user()->role) {
            'superadmin' => redirect()->route('superadmin.dashboard'),
            'barista' => redirect()->route('kds.index'),
            default => redirect()->route('pos.index'),
        };
    }

    $plans = SubscriptionPlan::query()
        ->where('is_active', true)
        ->orderBy('price')
        ->get()
        ->keyBy('code');

    return view('landing', compact('plans'));
})->name('landing');

Route::get('/langganan-berakhir', function (TenantContext $tenantContext) {
    $tenant = $tenantContext->tenant();

    return view('subscription.expired', compact('tenant'));
})->name('subscription.expired');

// Panel Superadmin SaaS (Domain Utama tanpa Tenant)
Route::middleware(['auth', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', [SuperadminController::class, 'dashboard'])->name('dashboard');
    Route::post('/tenants', [SuperadminController::class, 'storeTenant'])->name('tenants.store');
    Route::patch('/tenants/{tenant}', [SuperadminController::class, 'updateTenant'])->name('tenants.update');
    Route::delete('/tenants/{tenant}', [SuperadminController::class, 'destroyTenant'])->name('tenants.destroy');
    Route::patch('/tenants/{tenant}/subscription', [SuperadminController::class, 'updateSubscription'])->name('tenants.subscription');
    Route::patch('/plans/{plan}/price', [SuperadminController::class, 'updatePlanPrice'])->name('plans.price');
});

// Autentikasi & Operasional Tenant Kafe
Route::middleware('tenant')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
    Route::post('/auth/switch-pin', [AuthController::class, 'switchByPin'])->middleware('auth')->name('auth.switch-pin');

    // Self-Order QR Meja Pelanggan (Paket ADVANCE)
    Route::middleware(['subscribed', 'feature:qr_order'])->prefix('qr/{token}')->name('qr.')->group(function () {
        Route::get('/', [QrOrderController::class, 'show'])->name('menu');
        Route::post('/orders', [QrOrderController::class, 'store'])->name('orders.store');
    });

    // Area Operasional Terautentikasi & Berlangganan Aktif
    Route::middleware(['auth', 'subscribed'])->group(function () {
        // Modul Kasir POS (Owner & Kasir)
        Route::middleware('role:owner,kasir')->prefix('pos')->name('pos.')->group(function () {
            Route::get('/', [PosController::class, 'index'])->name('index');
            Route::post('/shifts/open', [PosController::class, 'openShift'])->name('shifts.open');
            Route::post('/shifts/{shift}/close', [PosController::class, 'closeShift'])->name('shifts.close');
            Route::post('/orders', [PosController::class, 'storeOrder'])->name('orders.store');
            Route::post('/orders/{order}/void', [PosController::class, 'voidOrder'])->name('orders.void');
        });

        // Modul Kitchen Display System / Barista (Owner & Barista, Paket ADVANCE)
        Route::middleware(['feature:kds', 'role:owner,barista,kasir'])->prefix('kds')->name('kds.')->group(function () {
            Route::get('/', [KdsController::class, 'index'])->name('index');
            Route::patch('/items/{orderItem}/status', [KdsController::class, 'updateItemStatus'])->name('items.status');
        });

        // Modul Backoffice Owner (Produk, Resep HPP, Stok & Meja QR)
        Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
            Route::get('/', [OwnerBackofficeController::class, 'dashboard'])->name('dashboard');
            Route::get('/reports', [OwnerBackofficeController::class, 'reports'])->name('reports');
            Route::post('/orders/{order}/void', [OwnerBackofficeController::class, 'voidOrder'])->name('orders.void');
            Route::post('/products', [OwnerBackofficeController::class, 'storeProduct'])->name('products.store');
            Route::post('/products/{product}', [OwnerBackofficeController::class, 'updateProduct'])->name('products.update');
            Route::put('/products/{product}/recipes', [OwnerBackofficeController::class, 'syncRecipe'])->name('products.recipes');
            Route::post('/hpp/recalculate', [OwnerBackofficeController::class, 'recalculateHpp'])->name('hpp.recalculate');
            Route::post('/staff', [OwnerBackofficeController::class, 'storeStaff'])->name('staff.store');
            Route::delete('/staff/{staff}', [OwnerBackofficeController::class, 'destroyStaff'])->name('staff.destroy');
            Route::post('/ingredients', [OwnerBackofficeController::class, 'storeIngredient'])->name('ingredients.store');
            Route::patch('/ingredients/{ingredient}', [OwnerBackofficeController::class, 'updateIngredient'])->name('ingredients.update');
            Route::post('/ingredients/{ingredient}/stock', [OwnerBackofficeController::class, 'adjustStock'])->name('ingredients.stock');
            Route::post('/tables/{table}/qr-regenerate', [OwnerBackofficeController::class, 'regenerateTableQr'])
                ->middleware('feature:qr_order')
                ->name('tables.qr');
        });
    });
});
