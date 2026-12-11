<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows only the given user types, e.g. ->middleware('user_type:admin,owner').
 * Use it after auth:api.
 */
class EnsureUserType
{
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        abort_unless(in_array($request->user()?->user_type, $types, true), 403, 'You are not allowed to do this.');

        return $next($request);
    }
}
