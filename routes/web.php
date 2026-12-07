<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\LaundryOrderController;
use App\Http\Controllers\DeliveryController;
use App\Models\LaundryOrder;
use App\Services\DashboardSummaryService;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/create-order', [LaundryOrderController::class, 'create'])->name('orders.create');
    Route::get('/customers/lookup', [LaundryOrderController::class, 'lookupCustomer'])->name('customers.lookup');
    Route::post('/orders', [LaundryOrderController::class, 'store'])->name('orders.store');
    Route::get('/orders-list', [LaundryOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}/edit', [LaundryOrderController::class, 'edit'])->name('orders.edit');
    Route::patch('/orders/{order}', [LaundryOrderController::class, 'updatePage'])->name('orders.update');
    Route::delete('/orders/{order}', [LaundryOrderController::class, 'destroy'])->name('orders.destroy');
    Route::get('/deliveries', [DeliveryController::class, 'indexPage'])->name('deliveries.index');
    Route::patch('/deliveries/{delivery}', [DeliveryController::class, 'updatePage'])->name('deliveries.update');

    Route::get('dashboard', function (DashboardSummaryService $summaryService) {
        return Inertia::render('dashboard', [
            'summary' => $summaryService->get(),
            'orders' => LaundryOrder::query()
                ->with('customer')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    })->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';