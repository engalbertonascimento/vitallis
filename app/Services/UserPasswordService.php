<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserPasswordService
{
    public function candidate(User $user): string
    {
        for ($i = 0; $i < 30; $i++) {
            // O formato curto foi solicitado exclusivamente para homologação local.
            $password = app()->environment('local', 'testing')
                ? 'Vitallis@'.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT)
                : 'Vitallis@'.Str::random(20);
            if (! $this->reused($user, $password)) {
                return $password;
            }
        }
        throw ValidationException::withMessages(['password' => 'Não foi possível gerar uma senha inédita. Tente novamente.']);
    }

    public function reused(User $user, string $password): bool
    {
        if ($user->password && Hash::check($password, $user->password)) {
            return true;
        }
        return $user->exists && $user->passwordHistories()->latest('id')->limit(5)->get()
            ->contains(fn ($record) => Hash::check($password, $record->password_hash));
    }

    // Chamar dentro de transação, com o usuário bloqueado para atualização.
    public function replace(User $user, string $password, bool $temporary, ?string $reuseMessage = null): void
    {
        if ($this->reused($user, $password)) {
            throw ValidationException::withMessages(['password' => $reuseMessage ?? 'A senha não pode ser igual à atual nem às cinco anteriores.']);
        }
        if ($user->password) {
            $user->passwordHistories()->create(['password_hash' => $user->password, 'created_at' => now()]);
        }
        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
            'must_change_password' => $temporary,
            'temporary_password_expires_at' => $temporary ? now()->addHours(24) : null,
            'password_changed_at' => $temporary ? $user->password_changed_at : now(),
            'password_reset_at' => $temporary ? now() : $user->password_reset_at,
        ])->save();
        $keep = $user->passwordHistories()->latest('id')->limit(5)->pluck('id');
        $user->passwordHistories()->whereNotIn('id', $keep)->delete();
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)->delete();
        }
    }

    public static function fingerprint(User $user): string
    {
        return hash_hmac('sha256', $user->getAuthPassword(), (string) config('app.key'));
    }
}
