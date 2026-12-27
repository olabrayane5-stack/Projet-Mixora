<?php

use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\LogAdminActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'permission' => EnsureUserHasPermission::class,
            'admin.activity' => LogAdminActivity::class,
        ]);

        // Invités : connexion admin pour l'administration, connexion cliente pour « Mon compte ».
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->is(config('mixora.admin_path', 'admin'), config('mixora.admin_path', 'admin').'/*') => route('admin.login'),
            $request->is('compte', 'compte/*') => route('account.login'),
            default => route('home'),
        });

        // Utilisateurs déjà connectés renvoyés depuis les pages de connexion.
        $middleware->redirectUsersTo(fn (Request $request) => match (true) {
            $request->user()?->isAdmin() => route('admin.dashboard'),
            $request->is('compte/*') => route('account.index'),
            default => route('home'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
