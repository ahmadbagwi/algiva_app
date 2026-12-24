<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class ActiveSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user->active && $request->bearerToken() && $user->currentAccessToken() instanceof PersonalAccessToken, 401);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        if ($request->isMethodSafe() === false && $response->isSuccessful()) {
            logger()->info('Perubahan akun', [
                'actor_id' => $user->getKey(),
                'method' => $request->method(),
                'route' => $request->route()->uri(),
                'target' => $request->route()->originalParameters(),
            ]);
        }

        return $response;
    }
}
