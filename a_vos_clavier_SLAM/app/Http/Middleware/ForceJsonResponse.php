<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceJsonResponse
{
    /**
     * L'API répond toujours en JSON, même quand le client n'envoie pas
     * l'en-tête Accept: application/json (Postman, curl…). Sans cela,
     * Fortify répondrait par une redirection au lieu de 200 ou 201.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api', 'api/*')) {
            $request->headers->set('Accept', 'application/json');
        }

        return $next($request);
    }
}
