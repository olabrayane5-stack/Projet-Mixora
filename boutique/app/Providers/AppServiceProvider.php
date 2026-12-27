<?php

namespace App\Providers;

use App\Support\Cart;
use App\Support\Format;
use App\Support\Store;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Les URLs des photos stockées suivent l'hôte réellement utilisé par la requête
        // (localhost sur PC, IP locale depuis un mobile, domaine en production) au lieu de l'APP_URL fixe.
        if (! $this->app->runningInConsole() && $this->app->bound('request')) {
            $request = $this->app->make('request');
            $baseUrl = rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl(), '/');

            if ($baseUrl !== '') {
                config(['filesystems.disks.public.url' => $baseUrl.'/storage']);
            }
        }

        // Les informations du magasin sont disponibles dans les layouts et les vues client/admin.
        View::composer(['layouts.client', 'layouts.admin', 'client.*', 'admin.*'], function ($view): void {
            $store = Store::info();

            $view->with('store', $store);
            $view->with('whatsappUrl', Format::whatsapp(
                $store['whatsapp'],
                'Bonjour '.$store['name'].', je souhaite passer une commande.'
            ));
            $view->with('cartCount', Cart::count());
            $view->with('cartSubtotal', Cart::subtotal());
        });
    }
}
