<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$codes): Response
    {
        $user = $request->user();

        abort_unless($user && $user->hasRole(...$codes), 403, 'Hanya role tertentu yang dapat mengakses bagian ini.');

        return $next($request);
    }
}
