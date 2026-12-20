<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVitallisAdmin
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        abort_unless(
            $request->user()?->isVitallisAdmin(),
            403,
            'Acesso exclusivo ao Administrador Vitallis.'
        );

        return $next($request);
    }
}
