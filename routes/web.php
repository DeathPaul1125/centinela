<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LicenseController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::redirect('/', '/dashboard')->name('home');

// Primera puesta en marcha en hostings sin terminal: crea las tablas y lleva al
// registro del administrador. Solo funciona mientras la base de datos esta vacia.
Route::get('instalar', function () {
    abort_if(Schema::hasTable('users'), 404);
    Artisan::call('migrate', ['--force' => true]);

    return redirect('/register');
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('clientes', CustomerController::class)
        ->except('show')
        ->parameters(['clientes' => 'customer'])
        ->names('customers');

    Route::resource('licencias', LicenseController::class)
        ->parameters(['licencias' => 'license'])
        ->names('licenses');
    Route::post('licencias/{license}/estado', [LicenseController::class, 'status'])->name('licenses.status');
    Route::post('licencias/{license}/clave', [LicenseController::class, 'regenerateKey'])->name('licenses.key');
    Route::post('licencias/{license}/token', [LicenseController::class, 'offlineToken'])->name('licenses.token');
    Route::delete('activaciones/{activation}', [LicenseController::class, 'release'])->name('activations.release');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
