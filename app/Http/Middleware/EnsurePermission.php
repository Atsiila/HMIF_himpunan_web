<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$slugs): Response
    {
        $user = $request->user();

        abort_unless($user && $user->hasAnyPermission(...$slugs), 403, 'Anda tidak memiliki hak akses untuk bagian ini.');

        return $next($request);
    }
}
