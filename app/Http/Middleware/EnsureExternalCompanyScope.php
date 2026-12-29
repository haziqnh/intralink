<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\ZeroTrust\ExternalSessionContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureExternalCompanyScope
{
    public function __construct(
        private readonly ExternalSessionContext $context
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->context->companyId() === null || $this->context->contactId() === null) {
            return redirect()->route('visitor')->with('status', 'External company scope is missing.');
        }

        return $next($request);
    }
}
