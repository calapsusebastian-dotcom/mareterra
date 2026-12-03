<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** El caficultor solo puede usar las pantallas de sus propias entregas y lotes. */
class RestrictGrower
{
    private const ALLOWED = [
        'deliveries.index', 'deliveries.create', 'deliveries.store', 'deliveries.cancel',
        'mylots.index', 'mylots.show', 'sheet.edit', 'sheet.save', 'files.store', 'files.show', 'files.destroy', 'password.edit', 'password.update', 'logout'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->isGrower() && ! $request->routeIs(...self::ALLOWED)) {
            abort_unless($request->isMethod('GET'), 403);

            return redirect()->route('deliveries.index');
        }

        return $next($request);
    }
}
