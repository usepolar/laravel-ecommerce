<?php

use Illuminate\Support\Facades\Route;
use Polar\Ecommerce\Http\Controllers\ShipOrderController;

Route::prefix(config('ecommerce.orders.path'))
    ->middleware(config('ecommerce.orders.middleware'))
    ->name('ecommerce.orders.')
    ->group(function () {
        Route::livewire('/', 'ecommerce.orders.index')->name('index');
        Route::livewire('{order}', 'ecommerce.orders.show')->name('show');
    });

// From the email of a new order. The signature first, so that without it
// nobody finds out which orders exist.
Route::prefix(config('ecommerce.orders.path'))
    ->middleware(['signed', 'web'])
    ->name('ecommerce.orders.')
    ->group(function () {
        Route::get('{order}/ship', [ShipOrderController::class, 'show'])->name('ship');
        Route::post('{order}/ship', [ShipOrderController::class, 'ship']);
    });
