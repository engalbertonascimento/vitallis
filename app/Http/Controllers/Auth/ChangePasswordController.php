<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserPasswordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ChangePasswordController extends Controller
{
    public function create(Request $request)
    {
        $view = $request->user()->must_change_password
            ? 'auth.change-password-required'
            : 'auth.change-password';
        return response()->view($view)->header('Cache-Control', 'no-store');
    }
    public function store(Request $request, UserPasswordService $service)
    {
        // A troca obrigatória ocorre em sessão já autenticada pela senha temporária.
        // A alteração voluntária mantém a confirmação da senha atual.
        $forced = (bool) $request->user()->must_change_password;
        $minimum = $forced ? 8 : 12;
        $rules = [
            'password' => ['required', 'string', 'min:'.$minimum, 'max:72', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'max:72'],
        ];
        if (! $forced) {
            $rules['current_password'] = ['required', 'string', 'max:72'];
        }
        $data = $request->validate($rules, [
            'current_password.required' => 'Informe sua senha atual.',
            'current_password.string' => 'A senha atual deve ser um texto válido.',
            'current_password.max' => 'A senha atual deve ter no máximo 72 caracteres.',
            'password.required' => 'Informe a nova senha.',
            'password.string' => 'A nova senha deve ser um texto válido.',
            'password.min' => 'A nova senha deve ter pelo menos '.$minimum.' caracteres.',
            'password.max' => 'A nova senha deve ter no máximo 72 caracteres.',
            'password.confirmed' => 'A confirmação da nova senha não corresponde.',
            'password_confirmation.required' => 'Confirme a nova senha.',
            'password_confirmation.string' => 'A confirmação deve ser um texto válido.',
            'password_confirmation.max' => 'A confirmação deve ter no máximo 72 caracteres.',
        ]);
        if (preg_match('/^Vitallis@\d{4,}$/i', $data['password'])) {
            throw ValidationException::withMessages(['password' => 'Não utilize o padrão de senha temporária como senha definitiva.']);
        }
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'A senha deve ter no máximo 72 bytes.']);
        }
        DB::transaction(function () use ($request, $service, $data, $forced) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            // Repete a guarda de sessão com o registro bloqueado para impedir alterações
            // concorrentes usando uma sessão anterior a uma redefinição de senha.
            $fingerprint = $request->session()->get('vitallis_password_fingerprint');
            if (! $user->active || ! is_string($fingerprint)
                || ! hash_equals(UserPasswordService::fingerprint($user), $fingerprint)
                || (bool) $user->must_change_password !== $forced) {
                throw ValidationException::withMessages(['password' => 'A sessão não é mais válida. Saia e entre novamente.']);
            }
            if ($forced) {
                if (! $user->temporary_password_expires_at || $user->temporary_password_expires_at->isPast()) {
                    throw ValidationException::withMessages(['password' => 'Senha temporária expirada. Solicite uma nova.']);
                }
            } elseif (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Senha atual incorreta.']);
            }
            $service->replace($user, $data['password'], false, $forced
                ? 'Esta senha já foi utilizada. Escolha uma nova senha.' : null);
        });
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Senha alterada. Entre com a nova senha.');
    }
}
