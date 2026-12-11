<?php

use App\Http\Controllers\Admin\AddOnController;
use App\Http\Controllers\Admin\MenuItemController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/menu/live', [MenuController::class, 'live'])->middleware('throttle:120,1')->name('menu.live');
Route::get('/menu/qr', [MenuController::class, 'qr'])->name('menu.qr');
Route::get('/menu/qr.svg', [MenuController::class, 'svg'])->name('menu.qr.svg');
Route::get('/menu/items/{menuItem}', [MenuController::class, 'show'])->name('menu.item');
Route::get('/track/{token}', [OrderController::class, 'track'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:120,1')->name('orders.track');
Route::get('/track/{token}/live', [OrderController::class, 'live'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:120,1')->name('orders.live');

Route::middleware(['auth', 'auth.session', 'verified'])->group(function () {
    Route::post('/orders/quote', [OrderController::class, 'quote'])->middleware('throttle:60,1')->name('orders.quote');
    Route::middleware('role:customer')->group(function () {
        Route::get('/my/orders', [OrderController::class, 'mine'])->name('orders.mine');
        Route::get('/preorders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/preorders', [OrderController::class, 'store'])->middleware('throttle:20,1')->name('orders.store');
        Route::get('/my/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/my/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    });
    Route::middleware('role:staff,admin')->prefix('counter')->name('counter.')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:30,1')->name('orders.store');
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
        Route::post('/orders/{order}/payment', [OrderController::class, 'payment'])->name('orders.payment');
        Route::get('/availability', [MenuItemController::class, 'index'])->name('availability');
        Route::patch('/availability/{menuItem}', [MenuItemController::class, 'availability'])->name('availability.update');
    });
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/menu/settings', [MenuItemController::class, 'settings'])->name('menu.settings');
        Route::patch('/menu/settings', [MenuItemController::class, 'saveSettings'])->name('menu.settings.update');
        Route::get('/menu', [MenuItemController::class, 'index'])->name('menu.index');
        Route::get('/menu/create', [MenuItemController::class, 'create'])->name('menu.create');
        Route::post('/menu', [MenuItemController::class, 'store'])->name('menu.store');
        Route::get('/menu/{menuItem}/edit', [MenuItemController::class, 'edit'])->name('menu.edit');
        Route::patch('/menu/{menuItem}', [MenuItemController::class, 'update'])->name('menu.update');
        Route::get('/addons', [AddOnController::class, 'index'])->name('addons.index');
        Route::post('/addons', [AddOnController::class, 'store'])->name('addons.store');
        Route::patch('/addons/{addOn}', [AddOnController::class, 'update'])->name('addons.update');
        Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
        Route::get('/promotions/create', [PromotionController::class, 'create'])->name('promotions.create');
        Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
        Route::get('/promotions/{promotion}/edit', [PromotionController::class, 'edit'])->name('promotions.edit');
        Route::patch('/promotions/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
    });
});
