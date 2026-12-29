<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockDemoSwitcherInProduction
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('intralink.demo_switcher') || app()->isProduction()) {
            abort(404);
        }

        return $next($request);
    }
}
