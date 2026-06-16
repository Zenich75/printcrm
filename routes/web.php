<?php

use App\Http\Controllers\Admin\CustomServicesController;
use App\Http\Controllers\Admin\FormatsController;
use App\Http\Controllers\Admin\PapersController;
use App\Http\Controllers\Admin\ProductsController;
use App\Http\Controllers\Admin\TemplateServicesController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\DesignFilesController;
use App\Http\Controllers\PaymentsController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\SendPreparationController;
use App\Http\Controllers\Orders\CustomItemsController;
use App\Http\Controllers\Orders\OrderItemsController;
use App\Http\Controllers\Orders\OrdersController;
use App\Http\Controllers\Orders\OrderStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->role === 'designer'
            ? redirect()->route('orders.my')
            : redirect()->route('orders.index');
    }
    return redirect()->route('login');
})->name('home');

Route::middleware('auth')->group(function () {
    // Accessible even when must_change_password is true
    Route::get('password/change', fn () => view('livewire.auth.change-password'))
        ->name('password.change');

    // All other auth routes require completed password setup
    Route::middleware('password.change')->group(function () {
        Route::view('dashboard', 'dashboard')->name('dashboard');

        // Designer-only: own assigned orders list
        Route::middleware('role:designer')->group(function () {
            Route::get('my-orders', fn () => view('livewire.orders.order-list', ['scope' => 'assigned']))
                ->name('orders.my');
        });

        // Orders routes (accessible to admin, manager, designer)
        Route::middleware('role:admin,manager,designer')->group(function () {
            Route::resource('orders', OrdersController::class);
            Route::patch('orders/{order}/status', [OrderStatusController::class, 'update'])
                ->name('orders.status.update');

            // Order items (admin/manager only for mutations, designer reads via order)
            Route::middleware('role:admin,manager')->group(function () {
                Route::post('orders/{order}/items', [OrderItemsController::class, 'store'])
                    ->name('orders.items.store');
                Route::put('orders/{order}/items/{item}', [OrderItemsController::class, 'update'])
                    ->name('orders.items.update');
                Route::delete('orders/{order}/items/{item}', [OrderItemsController::class, 'destroy'])
                    ->name('orders.items.destroy');
                Route::post('orders/{order}/items/reorder', [OrderItemsController::class, 'reorder'])
                    ->name('orders.items.reorder');

                // Custom items
                Route::post('orders/{order}/custom-items', [CustomItemsController::class, 'store'])
                    ->name('orders.custom-items.store');
                Route::put('orders/{order}/custom-items/{item}', [CustomItemsController::class, 'update'])
                    ->name('orders.custom-items.update');
                Route::post('orders/{order}/custom-items/{item}/services', [CustomItemsController::class, 'addService'])
                    ->name('orders.custom-items.services.store');
                Route::delete('orders/{order}/custom-items/{item}/services/{service}', [CustomItemsController::class, 'removeService'])
                    ->name('orders.custom-items.services.destroy');
            });
        });

        // Design files (all authenticated roles)
        Route::post('design-files', [DesignFilesController::class, 'store'])->name('design-files.store');
        Route::get('design-files/{file}', [DesignFilesController::class, 'download'])->name('design-files.download');
        Route::delete('design-files/{file}', [DesignFilesController::class, 'destroy'])->name('design-files.destroy');

        // Clients (admin/manager)
        Route::middleware('role:admin,manager')->group(function () {
            Route::get('clients', fn () => view('clients.index'))->name('clients.index');
            Route::post('clients', [ClientsController::class, 'store'])->name('clients.store');
        });

        // Send preparation (admin + manager)
        Route::middleware('role:admin,manager')->group(function () {
            Route::get('send-preparation', [SendPreparationController::class, 'index'])
                ->name('send-preparation.index');
        });

        // Admin payments routes
        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::post('payments', [PaymentsController::class, 'store'])->name('payments.store');
            Route::post('payments/match', [PaymentsController::class, 'match'])->name('payments.match');
            Route::delete('payments/{payment}', [PaymentsController::class, 'destroy'])->name('payments.destroy');
            Route::get('payments/unmatched', [PaymentsController::class, 'unmatchedTransactions'])->name('payments.unmatched');
        });

        // Admin catalog routes
        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index');
            Route::get('payroll/export', [PayrollController::class, 'export'])->name('payroll.export');

            Route::resource('users', UsersController::class)->only(['index', 'store', 'update', 'destroy']);

            Route::resource('products', ProductsController::class)->only(['index', 'store', 'update']);
            Route::post('products/{product}/archive', [ProductsController::class, 'archive'])->name('products.archive');
            Route::post('products/{product}/restore', [ProductsController::class, 'restore'])->name('products.restore');

            Route::resource('papers', PapersController::class)->only(['index', 'store', 'update']);
            Route::post('papers/{paper}/archive', [PapersController::class, 'archive'])->name('papers.archive');
            Route::post('papers/{paper}/restore', [PapersController::class, 'restore'])->name('papers.restore');

            Route::resource('formats', FormatsController::class)->only(['index', 'store', 'update']);
            Route::post('formats/{format}/archive', [FormatsController::class, 'archive'])->name('formats.archive');
            Route::post('formats/{format}/restore', [FormatsController::class, 'restore'])->name('formats.restore');

            Route::resource('template-services', TemplateServicesController::class)->only(['index', 'store', 'update']);
            Route::post('template-services/{templateService}/archive', [TemplateServicesController::class, 'archive'])->name('template-services.archive');
            Route::post('template-services/{templateService}/restore', [TemplateServicesController::class, 'restore'])->name('template-services.restore');

            Route::resource('custom-services', CustomServicesController::class)->only(['index', 'store', 'update']);
            Route::post('custom-services/{customService}/archive', [CustomServicesController::class, 'archive'])->name('custom-services.archive');
            Route::post('custom-services/{customService}/restore', [CustomServicesController::class, 'restore'])->name('custom-services.restore');
            Route::post('custom-services/{customService}/prices', [CustomServicesController::class, 'storePrice'])->name('custom-services.prices.store');
            Route::delete('custom-services/{customService}/prices/{price}', [CustomServicesController::class, 'destroyPrice'])->name('custom-services.prices.destroy');
        });
    });
});

require __DIR__.'/settings.php';

// Override settings profile.edit with our custom profile page
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::get('profile', fn () => view('livewire.profile.edit-profile'))->name('profile.edit');
});
