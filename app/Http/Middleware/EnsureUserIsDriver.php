<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsDriver
{
    /**
     * Redirect station owners and admins to the operator dashboard.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isDriver()) {
            return redirect()->route('operator.index');
        }

        return $next($request);
    }
}
