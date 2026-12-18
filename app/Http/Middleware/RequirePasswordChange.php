<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Someone given a temporary password can do nothing until they have chosen their own. */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->temporaryPasswordExpired()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        if ($user && $user->must_change_password
            && ! $request->routeIs('password.change')
            && ! $request->is('livewire/*', 'livewire-*/*')) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}