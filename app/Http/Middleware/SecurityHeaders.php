<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Cabeceras que frenan clics encubiertos, tipos de archivo adivinados y páginas privadas guardadas en el navegador. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        // Una sesión abierta no deja páginas con datos en la memoria del navegador (equipos compartidos).
        if ($request->user() && ! $request->routeIs('files.show', 'sensory.certificate')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
