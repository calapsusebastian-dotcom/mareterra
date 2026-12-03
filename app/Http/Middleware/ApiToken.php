<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) config('services.microlotes.token');
        abort_if($token === '', 503, 'La API no está habilitada.');
        abort_unless(hash_equals($token, (string) $request->bearerToken()), 401, 'Token no válido.');

        return $next($request);
    }
}
