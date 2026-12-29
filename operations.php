<?php

use App\Http\Controllers\CustomerCareController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/track/{token}/receipt', [CustomerCareController::class, 'walkInReceipt'])
    ->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:60,1')->name('receipt.walkin');

Route::middleware(['auth', 'auth.session', 'verified'])->group(function () {
    Route::middleware('role:customer,staff,admin')->group(function () {
        Route::get('/orders/{order}/receipt', [CustomerCareController::class, 'receipt'])->name('receipt');
        Route::post('/orders/{order}/reward', [CustomerCareController::class, 'redeem'])->name('reward');
    });
    Route::middleware('role:customer')->group(function () {
        Route::get('/loyalty', [CustomerCareController::class, 'loyalty'])->name('loyalty');
        Route::post('/my/orders/{order}/feedback', [CustomerCareController::class, 'submit'])->name('feedback.submit');
    });
    Route::middleware('role:staff,admin')->group(function () {
        Route::get('/feedback', [CustomerCareController::class, 'reviews'])->name('feedback.index');
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory');
        Route::get('/inventory/{item}', [InventoryController::class, 'show'])->whereNumber('item')->name('inventory.show');
        Route::post('/inventory/{item}/receive', [InventoryController::class, 'receive'])->name('inventory.receive');
        Route::post('/inventory/{item}/waste', [InventoryController::class, 'waste'])->name('inventory.waste');
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers');
        Route::get('/closings', [ReportController::class, 'closings'])->name('closings');
        Route::post('/closings', [ReportController::class, 'close'])->name('closings.store');
    });
    Route::middleware('role:admin')->group(function () {
        Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::patch('/inventory/{item}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::get('/recipes', [InventoryController::class, 'recipes'])->name('recipes');
        Route::post('/recipes', [InventoryController::class, 'recipe'])->name('recipes.save');
        Route::delete('/recipes/{recipe}', [InventoryController::class, 'remove'])->name('recipes.remove');
        Route::post('/recipes/add-on', [InventoryController::class, 'extra'])->name('recipes.extra');
        Route::post('/suppliers', [SupplierController::class, 'save'])->name('suppliers.store');
        Route::patch('/suppliers/{supplier}', [SupplierController::class, 'save'])->name('suppliers.update');
        Route::get('/reports', [ReportController::class, 'sales'])->name('reports');
    });
});
