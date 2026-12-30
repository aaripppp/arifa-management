<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Livewire\Advertising\AdvertisingManagement;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use App\Livewire\Sales\SalesManagement;
use App\Livewire\Settings\SettingsManagement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'dashboard' : 'login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::get('/penjualan', SalesManagement::class)->name('sales.index');
    Route::get('/penjualan/{platform}', SalesManagement::class)
        ->where('platform', 'shopee|tiktok')
        ->name('sales.platform');
    Route::get('/iklan', AdvertisingManagement::class)->name('advertisements.index');
    Route::get('/iklan/{platform}', AdvertisingManagement::class)
        ->where('platform', 'shopee|tiktok')
        ->name('advertisements.platform');
    Route::get('/pengaturan', SettingsManagement::class)->name('settings.index');

    Route::post('/logout', LogoutController::class)->name('logout');
});
