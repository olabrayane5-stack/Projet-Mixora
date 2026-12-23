<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Client\ComingSoonController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\ProductController;
use App\Http\Controllers\Client\ShopController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Site cliente
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/pages/{page}', [PageController::class, 'show'])->name('pages.show');

// Catalogue (J3-J4).
Route::get('/boutique', [ShopController::class, 'index'])->name('shop.index');
Route::get('/rayon/{category}', [ShopController::class, 'category'])->name('shop.category');
Route::get('/produit/{product}', [ProductController::class, 'show'])->name('product.show');

// Panier (session) : ajout dès J4, page complète à J5.
Route::post('/panier/ajouter', [CartController::class, 'store'])->name('cart.add');

// Pages du parcours client à venir (remplacées aux étapes J5 à J12 du plan).
Route::get('/panier', [ComingSoonController::class, 'cart'])->name('cart.index');
Route::get('/compte', [ComingSoonController::class, 'account'])->name('account.index');
Route::get('/suivre-ma-commande', [ComingSoonController::class, 'track'])->name('orders.track');

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::middleware('permission:manage-categories')->group(function () {
            Route::resource('categories', CategoryController::class)->except('show');
        });

        Route::middleware('permission:manage-settings')->group(function () {
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        });
    });
});
