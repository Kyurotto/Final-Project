<?php

namespace App\Http\Middleware;

use App\Models\AccessLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasAnyRole($roles)) {
            AccessLog::record(
                resource: $request->path(),
                action: 'access_attempt',
                outcome: 'denied',
                user: $user,
            );

            abort(403, 'You do not have the required role to access this resource.');
        }

        return $next($request);
    }
}
