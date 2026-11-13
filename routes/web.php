<?php

use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

// Hanya role `user` (driver) yang boleh memakai fitur konsumen. Owner dan admin
// di-redirect ke dashboard operator; aksi mutasi tetap ditolak 403 di komponen.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('operator', 'pages::operator.index')->name('operator.index');

    Route::middleware('driver')->group(function () {
        Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
        Route::livewire('stations', 'pages::stations.index')->name('stations.index');
        Route::livewire('charge/{session}', 'pages::charging.show')->name('charging.show');
        Route::livewire('receipt/{session}', 'pages::charging.receipt')->name('charging.receipt');
        Route::livewire('wallet', 'pages::wallet.index')->name('wallet.index');
        Route::livewire('history', 'pages::history.index')->name('history.index');
        Route::livewire('garage', 'pages::garage.index')->name('garage.index');
    });
});

require __DIR__.'/settings.php';
