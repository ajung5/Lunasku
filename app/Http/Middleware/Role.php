<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Role
{
    public function handle(Request $request, Closure $next, string $required)
    {
        abort_unless($request->user()?->role === $required, 403);

        return $next($request);
    }
}
