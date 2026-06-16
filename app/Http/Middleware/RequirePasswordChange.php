<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password
            && ! $request->routeIs('password.change', 'password.update', 'logout')) {
            return redirect()->route('password.change')
                ->with('warning', 'Please set a new password before continuing.');
        }

        return $next($request);
    }
}
