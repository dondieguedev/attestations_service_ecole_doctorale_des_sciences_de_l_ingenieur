<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectGuestsWithFrenchMessage
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Vous devez vous connecter pour consulter cette ressource.',
                ], 401);
            }

            return redirect()->guest(route('login'))->withErrors([
                'email' => 'Veuillez vous connecter pour accéder à cette page.',
            ]);
        }

        return $next($request);
    }
}
