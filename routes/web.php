<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Buyer;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\Seller;
use App\Http\Controllers\StyleguideController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/styleguide', StyleguideController::class)->name('styleguide');
Route::resource('listings', ListingController::class)->only(['index', 'show']);

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1,register')->name('register.store');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('buyer')->name('buyer.')->middleware('role:buyer')->group(function () {
        Route::get('/dashboard', Buyer\DashboardController::class)->name('dashboard');
        Route::get('/favourites', [Buyer\FavouriteController::class, 'index'])->name('favourites.index');
        Route::post('/favourites/{listing}', [Buyer\FavouriteController::class, 'store'])->name('favourites.store');
        Route::delete('/favourites/{listing}', [Buyer\FavouriteController::class, 'destroy'])->name('favourites.destroy');
        Route::get('/enquiries', [Buyer\EnquiryController::class, 'index'])->name('enquiries.index');
        Route::post('/listings/{listing}/enquiries', [Buyer\EnquiryController::class, 'store'])->middleware('throttle:10,1,enquiries')->name('enquiries.store');
        Route::delete('/enquiries/{enquiry}', [Buyer\EnquiryController::class, 'destroy'])->name('enquiries.destroy');
    });

    Route::prefix('seller')->name('seller.')->middleware('role:seller')->group(function () {
        Route::get('/dashboard', Seller\DashboardController::class)->name('dashboard');
        Route::resource('listings', Seller\ListingController::class)
            ->except('show')
            ->middlewareFor(['store', 'update'], 'throttle:20,1,listings');
        Route::post('/address-lookups', Seller\AddressLookupController::class)->middleware('throttle:20,1,address-lookups')->name('address-lookups.store');
        Route::post('/closed-listings/{listing}', [Seller\ClosedListingController::class, 'store'])->name('closed-listings.store');
        Route::resource('enquiries', Seller\EnquiryController::class)->only(['index', 'update']);
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');
        Route::resource('listings', Admin\ListingReviewController::class)
            ->only(['index', 'show', 'update'])
            ->missing(fn () => redirect()->route('admin.listings.index')->with('error', 'The seller deleted that listing.'));
        Route::resource('categories', Admin\CategoryController::class)->except(['create', 'show']);
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('/suspended-users/{user}', [Admin\SuspendedUserController::class, 'store'])->name('suspended-users.store');
        Route::delete('/suspended-users/{user}', [Admin\SuspendedUserController::class, 'destroy'])->name('suspended-users.destroy');
    });
});

// Unknown addresses go through the normal middleware too, so the 404 page
// knows who is logged in and shows the right menu.
Route::fallback(fn () => abort(404));
