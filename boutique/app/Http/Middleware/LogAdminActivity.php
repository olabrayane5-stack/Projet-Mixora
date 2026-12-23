<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trace les actions d'écriture des administrateurs dans un canal dédié
 * (storage/logs/admin-AAAA-MM-JJ.log), sans enregistrer les données sensibles.
 */
class LogAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        $isWrite = ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);

        if ($user === null || ! $isWrite || $response->getStatusCode() >= 400) {
            return $response;
        }

        Log::channel('admin')->info('Action admin', [
            'user_id' => $user->id,
            'email' => $user->email,
            'method' => $request->method(),
            'route' => $request->route()?->getName(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
        ]);

        return $response;
    }
}
