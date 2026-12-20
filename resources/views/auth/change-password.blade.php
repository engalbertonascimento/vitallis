<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alterar senha | Vitallis</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
<div class="mx-auto flex min-h-screen max-w-lg flex-col justify-center p-5">
    <main class="rounded-xl border border-slate-200 bg-white p-7 shadow-sm">
        <h1 class="text-2xl font-semibold text-emerald-700">Vitallis</h1>
        <h2 class="mt-5 text-xl font-semibold">{{ auth()->user()->must_change_password ? 'Alteração obrigatória de senha' : 'Alterar minha senha' }}</h2>
        <p class="mt-2 text-sm text-slate-600">Escolha uma senha de pelo menos 12 caracteres, diferente da atual e das cinco anteriores.</p>
        @if($errors->any())<ul class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        <form method="POST" action="{{ route('password.change.store') }}" class="mt-5 space-y-4">
            @csrf
            @php
                $hints = [
                    'current_password' => auth()->user()->must_change_password ? 'Digite a senha temporária recebida' : 'Digite sua senha atual',
                    'password' => 'Crie uma senha com pelo menos 12 caracteres',
                    'password_confirmation' => 'Digite a nova senha novamente',
                ];
            @endphp
            @foreach(['current_password'=>'Senha atual','password'=>'Nova senha','password_confirmation'=>'Confirmar nova senha'] as $name=>$label)
                <div><label for="{{ $name }}" class="mb-1 block text-sm font-medium">{{ $label }}</label><input type="password" id="{{ $name }}" name="{{ $name }}" required placeholder="{{ $hints[$name] }}" autocomplete="{{ $name==='current_password'?'current-password':'new-password' }}" class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm focus:border-emerald-600"></div>
            @endforeach
            <button class="w-full rounded-lg bg-emerald-700 py-3 font-semibold text-white">Alterar senha</button>
        </form>
        @if(auth()->user()->must_change_password)
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="text-sm font-medium text-emerald-700">Sair do sistema</button>
            </form>
        @else
            <a id="cancel-password" href="{{ route('dashboard') }}"
               class="mt-4 inline-flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cancelar
            </a>
            <script>
            (() => {
                const link = document.getElementById('cancel-password');
                if (!document.referrer) return;
                const previous = new URL(document.referrer);
                const path = previous.pathname.replace(/\/+$/, '');
                if (previous.origin !== location.origin || previous.username || previous.password ||
                    path === location.pathname.replace(/\/+$/, '') ||
                    /\/(login|logout|alterar-senha|redefinir-senha)$/i.test(path)) return;
                link.href = previous.href;
            })();
            </script>
        @endif
    </main>
</div>
</body>
</html>
