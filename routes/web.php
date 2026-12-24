<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Buyer;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\Seller;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::resource('listings', ListingController::class)->only(['index', 'show']);

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('buyer')->name('buyer.')->middleware('role:buyer')->group(function () {
        Route::get('/dashboard', Buyer\DashboardController::class)->name('dashboard');
    });

    Route::prefix('seller')->name('seller.')->middleware('role:seller')->group(function () {
        Route::get('/dashboard', Seller\DashboardController::class)->name('dashboard');
        Route::resource('listings', Seller\ListingController::class)->except('show');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');
    });
});
