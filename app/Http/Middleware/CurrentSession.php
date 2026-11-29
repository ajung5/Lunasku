<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CurrentSession
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (
            $request->session()->get('auth_version') !== (int) $user->auth_version ||
            $user->temporary_until?->isPast()
        ) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Sesi berakhir. Silakan masuk kembali.']);
        }
        if ($user->temporary_until && !$request->routeIs('password.*', 'logout')) {
            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}
