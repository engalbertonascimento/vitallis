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
        return response()->view('auth.change-password')->header('Cache-Control', 'no-store');
    }
    public function store(Request $request, UserPasswordService $service)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:72'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);
        if (preg_match('/^Vitallis@\d{4,}$/i', $data['password'])) {
            throw ValidationException::withMessages(['password' => 'Não utilize o padrão de senha temporária como senha definitiva.']);
        }
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'A senha deve ter no máximo 72 bytes.']);
        }
        $user = DB::transaction(function () use ($request, $service, $data) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Senha atual incorreta.']);
            }
            if ($user->must_change_password && (! $user->temporary_password_expires_at || $user->temporary_password_expires_at->isPast())) {
                throw ValidationException::withMessages(['current_password' => 'Senha temporária expirada. Solicite uma nova.']);
            }
            $service->replace($user, $data['password'], false);
            return $user;
        });
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Senha alterada. Entre com a nova senha.');
    }
}
