<?php

use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminDishController;
use App\Http\Controllers\Admin\AdminInventoryController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminPromoController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InventoryApiController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

// Storefront
Route::get('/', [StorefrontController::class, 'index'])->name('home');
Route::get('/dishes/{dish:slug}', [StorefrontController::class, 'show'])->name('dishes.show');

// Dynamic JSON APIs (Live Menu & Hourly Inventory)
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/inventory', [InventoryApiController::class, 'inventory'])->name('inventory');
    Route::get('/menu', [InventoryApiController::class, 'menu'])->name('menu');
});

// Bag / Cart
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{dish}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/items/{dishId}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{dishId}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/promo', [CartController::class, 'applyPromo'])->name('cart.promo.apply');
Route::delete('/cart/promo', [CartController::class, 'removePromo'])->name('cart.promo.remove');
Route::post('/cart/fulfillment', [CartController::class, 'setFulfillment'])->name('cart.fulfillment');
Route::post('/cart/slot', [CartController::class, 'setSlot'])->name('cart.slot');

// Checkout & Order Tracking
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/track-order', [OrderController::class, 'trackForm'])->name('orders.track');
Route::post('/track-order', [OrderController::class, 'trackLookup'])->name('orders.track.lookup');
Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');
Route::get('/orders/{order:order_number}/status', [OrderController::class, 'statusJson'])->name('orders.status');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/my-orders', [OrderController::class, 'myOrders'])->name('orders.my');
});

// Admin Kitchen & Catalog Management
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');

    // Hourly Inventory Matrix
    Route::get('/inventory', [AdminInventoryController::class, 'index'])->name('inventory.index');
    Route::patch('/inventory/slot', [AdminInventoryController::class, 'updateSlot'])->name('inventory.slot');
    Route::post('/inventory/generate-day', [AdminInventoryController::class, 'generateDay'])->name('inventory.generate');
    Route::post('/inventory/copy-day', [AdminInventoryController::class, 'copyDay'])->name('inventory.copy');

    // Dishes
    Route::get('/dishes', [AdminDishController::class, 'index'])->name('dishes.index');
    Route::get('/dishes/create', [AdminDishController::class, 'create'])->name('dishes.create');
    Route::post('/dishes', [AdminDishController::class, 'store'])->name('dishes.store');
    Route::get('/dishes/{dish}/edit', [AdminDishController::class, 'edit'])->name('dishes.edit');
    Route::put('/dishes/{dish}', [AdminDishController::class, 'update'])->name('dishes.update');
    Route::patch('/dishes/{dish}/toggle', [AdminDishController::class, 'toggleAvailability'])->name('dishes.toggle');
    Route::delete('/dishes/{dish}', [AdminDishController::class, 'destroy'])->name('dishes.destroy');

    // Categories
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::patch('/categories/{category}/toggle', [AdminCategoryController::class, 'toggle'])->name('categories.toggle');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    // Promo Codes
    Route::get('/promos', [AdminPromoController::class, 'index'])->name('promos.index');
    Route::post('/promos', [AdminPromoController::class, 'store'])->name('promos.store');
    Route::patch('/promos/{promo}/toggle', [AdminPromoController::class, 'toggle'])->name('promos.toggle');
    Route::delete('/promos/{promo}', [AdminPromoController::class, 'destroy'])->name('promos.destroy');

    // Store Settings
    Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
});
