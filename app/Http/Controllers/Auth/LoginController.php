<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\RateLimiter;
use App\Services\UserPasswordService;
use App\Services\WorkContext;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'password.required' => 'Informe sua senha.',
            'password.string' => 'A senha deve ser um texto válido.',
        ]);

        $emailKey = hash('sha256', mb_strtolower(trim($credentials['email'])));
        $shortKey = 'vitallis-login:'.$emailKey;
        $dayKey = 'vitallis-login-day:'.$emailKey;
        $ipKey = 'vitallis-login-ip:'.hash('sha256', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($shortKey, 5) ||
            RateLimiter::tooManyAttempts($dayKey, 20) ||
            RateLimiter::tooManyAttempts($ipKey, 60)) {
            throw ValidationException::withMessages(['email' => 'Muitas tentativas. Aguarde antes de tentar novamente.']);
        }
        RateLimiter::hit($shortKey, 900);
        RateLimiter::hit($dayKey, 86400);
        RateLimiter::hit($ipKey, 900);
        if (! Auth::attempt($credentials + ['active' => true], false)) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }
        $request->session()->regenerate();
        /** @var User $user */
        $user = $request->user();
        if ($user->must_change_password && (! $user->temporary_password_expires_at || $user->temporary_password_expires_at->isPast())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'Senha temporária expirada. Solicite uma nova.']);
        }
        RateLimiter::clear($shortKey);
        RateLimiter::clear($dayKey);
        $request->session()->put('vitallis_password_fingerprint', UserPasswordService::fingerprint($user));
        // Não reutilize valores de outro login ou de uma sessão anterior.
        $request->session()->forget([
            'work.key', 'active_role_id', 'active_network_id',
            'active_unit_id', 'active_service_location_id',
        ]);
        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        // A escolha inicial vem exclusivamente do catálogo de vínculos autorizados.
        if (! WorkContext::initializeLogin($request, $user->id)) {
            $request->session()->forget('url.intended');
            return redirect()->route('context.index');
        }

        // A tela inicial da função tem prioridade sobre um endereço antigo da sessão.
        $request->session()->forget('url.intended');
        return \App\Services\RoleHomePage::redirect($user);
    }

    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
