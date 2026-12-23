<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Vérifie une permission du tableau de bord (ex. permission:manage-categories).
     */
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        abort_unless($user && $user->hasPermission($ability), 403, "Vous n'avez pas la permission d'effectuer cette action.");

        return $next($request);
    }
}
