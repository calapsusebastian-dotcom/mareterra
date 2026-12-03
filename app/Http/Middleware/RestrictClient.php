<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** El cliente solo consulta el calendario de embarques y las fichas de los lotes que van en ellos. */
class RestrictClient
{
    private const ALLOWED = ['shipments.index', 'lots.print', 'files.show', 'sensory.certificate', 'password.edit', 'password.update', 'logout'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->role === 'cliente' && ! $request->routeIs(...self::ALLOWED)) {
            abort_unless($request->isMethod('GET'), 403);

            return redirect()->route('shipments.index');
        }

        return $next($request);
    }
}
