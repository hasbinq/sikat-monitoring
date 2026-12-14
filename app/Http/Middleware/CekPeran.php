<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CekPeran
{
    /** Pemakaian: ->middleware('peran:ikg,rendal') */
    public function handle(Request $request, Closure $next, string ...$peran)
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(...$peran)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
        return $next($request);
    }
}
