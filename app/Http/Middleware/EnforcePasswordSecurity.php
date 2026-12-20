<?php

namespace App\Http\Middleware;

use App\Services\UserPasswordService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforcePasswordSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        $fingerprint = $request->session()->get('vitallis_password_fingerprint');
        if (! $user->active || ! is_string($fingerprint)
            || ! hash_equals(UserPasswordService::fingerprint($user), $fingerprint)
            || ($user->must_change_password && (! $user->temporary_password_expires_at || $user->temporary_password_expires_at->isPast()))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Sessão encerrada. Entre novamente ou solicite uma nova senha temporária.']);
        }
        if ($user->must_change_password && ! $request->routeIs('password.change', 'password.change.store', 'logout')) {
            return redirect()->route('password.change');
        }
        return $next($request);
    }
}
