@extends('layouts.auth')
@section('auth-title','Alterar senha | Vitallis')
@section('auth-content')
    <div class="mb-8">
        <h2 class="text-3xl font-semibold text-slate-900">Crie sua nova senha</h2>
        <p class="mt-2 text-slate-500">Para acessar o sistema, substitua sua senha temporária por uma senha pessoal.</p>
    </div>

    <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
        A nova senha deve conter, no mínimo, 8 caracteres.
    </div>

    <form method="POST" novalidate action="{{ route('password.change.store') }}" class="space-y-5">
        @csrf
        <div>
            <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Nova senha</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72"
                placeholder="Digite sua nova senha"
                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
            @error('password')
                <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-2 block text-sm font-medium text-slate-700">Confirmar nova senha</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" maxlength="72"
                placeholder="Digite a nova senha novamente"
                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
            @error('password_confirmation')
                <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-3 font-semibold text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
            Alterar senha
        </button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Voltar ao login</button>
    </form>
@endsection
