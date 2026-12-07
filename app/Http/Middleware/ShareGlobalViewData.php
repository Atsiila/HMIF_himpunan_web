<?php

namespace App\Http\Middleware;

use App\Models\ManagementPeriod;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareGlobalViewData
{
    public function handle(Request $request, Closure $next): Response
    {
        View::share('site', Setting::cachedAll());
        View::share('activePeriod', ManagementPeriod::current());

        return $next($request);
    }
}
