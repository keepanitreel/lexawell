<?php

use App\Http\Controllers\DataSourceController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    Route::resource('data-sources', DataSourceController::class)
        ->only(['index', 'show', 'create', 'store', 'destroy']);
    Route::post('data-sources/{data_source}/reindex', [DataSourceController::class, 'reindex'])
        ->name('data-sources.reindex');
});

require __DIR__.'/settings.php';
