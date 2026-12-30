<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CounterSaleController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ZoneController;
use App\Http\Controllers\Client\AccountController;
use App\Http\Controllers\Client\AddressController;
use App\Http\Controllers\Client\AuthController as ClientAuthController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Client\CheckoutController;
use App\Http\Controllers\Client\ContactController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\OrderReceiptController;
use App\Http\Controllers\Client\OrderTrackingController;
use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\PasswordResetController;
use App\Http\Controllers\Client\ProductController;
use App\Http\Controllers\Client\ShopController;
use App\Http\Controllers\Client\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Site cliente
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/pages/{page}', [PageController::class, 'show'])->name('pages.show');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');

// Référencement : plan du site et robots.txt générés avec l'URL réelle.
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Catalogue (J3-J4).
Route::get('/boutique', [ShopController::class, 'index'])->name('shop.index');
Route::get('/rayons', [ShopController::class, 'categories'])->name('shop.categories');
Route::get('/rayon/{category}', [ShopController::class, 'category'])->name('shop.category');
Route::get('/produit/{product}', [ProductController::class, 'show'])->name('product.show');

// Panier (session, J4-J5).
Route::get('/panier', [CartController::class, 'index'])->name('cart.index');
Route::post('/panier/ajouter', [CartController::class, 'store'])->name('cart.add');
Route::post('/panier/restaurer', [CartController::class, 'restore'])->name('cart.restore');
Route::patch('/panier/{product}', [CartController::class, 'update'])->whereNumber('product')->name('cart.update');
Route::delete('/panier/{product}', [CartController::class, 'destroy'])->whereNumber('product')->name('cart.remove');

// Commande (J5-J6) : infos, paiement, enregistrement réel et confirmation.
// block() sérialise les requêtes d'une même session : un double clic sur
// « Valider » attend la première requête puis trouve le panier déjà vidé.
Route::get('/commander', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/commander/infos', [CheckoutController::class, 'storeInfo'])->block(10, 10)->name('checkout.info');
Route::get('/commander/paiement', [CheckoutController::class, 'payment'])->name('checkout.payment');
Route::post('/commander/paiement', [CheckoutController::class, 'confirm'])->block(10, 10)->name('checkout.confirm');
Route::get('/commander/confirmation', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');

// Suivi de commande sans compte (J6) : référence + téléphone.
Route::get('/suivre-ma-commande', [OrderTrackingController::class, 'index'])->name('orders.track');
Route::post('/suivre-ma-commande', [OrderTrackingController::class, 'search'])
    ->middleware('throttle:10,1')
    ->name('orders.track.search');

// Reçu PDF (J7) : uniquement via une URL signée générée après vérification.
Route::get('/commande/{order:reference}/recu', [OrderReceiptController::class, 'show'])
    ->middleware('signed')
    ->name('orders.receipt');

// Comptes clientes (J12) : le compte reste facultatif pour commander.
Route::middleware('guest')->group(function () {
    Route::get('/compte/connexion', [ClientAuthController::class, 'showLogin'])->name('account.login');
    Route::post('/compte/connexion', [ClientAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('account.login.submit');
    Route::get('/compte/inscription', [ClientAuthController::class, 'showRegister'])->name('account.register');
    Route::post('/compte/inscription', [ClientAuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('account.register.submit');

    // Mot de passe oublié (noms de routes standard utilisés par la notification Laravel).
    Route::get('/compte/mot-de-passe-oublie', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/compte/mot-de-passe-oublie', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/compte/reinitialiser/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/compte/reinitialiser', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/compte/deconnexion', [ClientAuthController::class, 'logout'])->name('account.logout');

    Route::get('/compte', [AccountController::class, 'index'])->name('account.index');
    Route::get('/compte/commandes', [AccountController::class, 'orders'])->name('account.orders');
    Route::get('/compte/commandes/{order:reference}', [AccountController::class, 'order'])->name('account.orders.show');
    Route::get('/compte/informations', [AccountController::class, 'editInfo'])->name('account.info.edit');
    Route::put('/compte/informations', [AccountController::class, 'updateInfo'])->name('account.info.update');
    Route::put('/compte/mot-de-passe', [AccountController::class, 'updatePassword'])->name('account.password.update');

    Route::get('/compte/adresses', [AddressController::class, 'index'])->name('account.addresses.index');
    Route::post('/compte/adresses', [AddressController::class, 'store'])->name('account.addresses.store');
    Route::get('/compte/adresses/{address}/modifier', [AddressController::class, 'edit'])->name('account.addresses.edit');
    Route::put('/compte/adresses/{address}', [AddressController::class, 'update'])->name('account.addresses.update');
    Route::delete('/compte/adresses/{address}', [AddressController::class, 'destroy'])->name('account.addresses.destroy');
});

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/

Route::prefix(config('mixora.admin_path', 'admin'))->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware(['auth', 'admin', 'admin.activity'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::middleware('permission:manage-categories')->group(function () {
            Route::resource('categories', CategoryController::class)->except('show');
        });

        Route::middleware('permission:export')->group(function () {
            // Déclarée avant {order} pour ne pas être prise pour une référence.
            Route::get('orders/export', [OrderController::class, 'export'])->name('orders.export');
        });

        Route::middleware('permission:view-orders')->group(function () {
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order:reference}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order:reference}/recu', [OrderController::class, 'receipt'])->name('orders.receipt');
        });

        Route::middleware('permission:manage-orders')->group(function () {
            // Vente au comptoir (achat direct au magasin).
            Route::get('sales', [CounterSaleController::class, 'create'])->name('sales.create');
            Route::post('sales', [CounterSaleController::class, 'store'])->name('sales.store');

            Route::post('orders/{order:reference}/statut', [OrderController::class, 'updateStatus'])->name('orders.status');
            Route::post('orders/{order:reference}/paiement', [OrderController::class, 'updatePayment'])->name('orders.payment');
            Route::post('orders/{order:reference}/note', [OrderController::class, 'saveNote'])->name('orders.note');
            Route::post('orders/{order:reference}/annuler', [OrderController::class, 'cancel'])->name('orders.cancel');
        });

        Route::middleware('permission:manage-products')->group(function () {
            // Routes fixes avant la ressource (import / export / actions).
            Route::get('products/export', [AdminProductController::class, 'export'])->name('products.export');
            Route::get('products/modele', [AdminProductController::class, 'template'])->name('products.template');
            Route::post('products/import', [AdminProductController::class, 'import'])->name('products.import');
            Route::post('products/photos/import', [AdminProductController::class, 'importPhotos'])->name('products.photos.import');
            Route::post('products/{product}/toggle', [AdminProductController::class, 'toggle'])->name('products.toggle');
            Route::post('products/{product}/duplicate', [AdminProductController::class, 'duplicate'])->name('products.duplicate');
            Route::resource('products', AdminProductController::class)->except('show');
        });

        Route::middleware('permission:manage-zones')->group(function () {
            Route::post('zones/{zone}/toggle', [ZoneController::class, 'toggle'])->name('zones.toggle');
            Route::resource('zones', ZoneController::class)->except('show');
        });

        Route::middleware('permission:manage-settings')->group(function () {
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        });

        // Changement de mot de passe de son propre compte (tous les admins).
        Route::get('mot-de-passe', [PasswordController::class, 'edit'])->name('password.edit');
        Route::put('mot-de-passe', [PasswordController::class, 'update'])->name('password.update');

        Route::middleware('permission:view-customers')->group(function () {
            Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        });

        Route::middleware('permission:manage-admins')->group(function () {
            Route::post('admins/{adminUser}/toggle', [AdminUserController::class, 'toggle'])->name('admins.toggle');
            Route::resource('admins', AdminUserController::class)
                ->except(['show', 'destroy'])
                ->parameters(['admins' => 'adminUser']);
        });
    });
});
