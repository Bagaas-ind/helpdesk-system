<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A verified login without a workspace must never enter the operational app.
 * Public company onboarding creates the first tenant admin via /trial.
 */
class EnsureTenantWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->tenant_id) {
            abort(403, 'Your account is not attached to a company workspace. Register your company to continue.');
        }

        return $next($request);
    }
}
