<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('auth-title','Vitallis | Acesso ao sistema')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50">

    <main class="min-h-screen flex">

        {{-- Área institucional --}}
        <section class="hidden lg:flex lg:w-1/2 bg-emerald-700 text-white p-16 flex-col justify-between">

            <div>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-white/15 flex items-center justify-center text-2xl font-bold">
                        V
                    </div>

                    <div>
                        <h1 class="text-3xl font-semibold tracking-tight">
                            Vitallis
                        </h1>
                        <p class="text-emerald-100 text-sm">
                            Prontuário Eletrônico
                        </p>
                    </div>
                </div>
            </div>

            <div class="max-w-lg">
                <h2 class="text-4xl font-semibold leading-tight">
                    Informação clínica segura para um cuidado mais conectado.
                </h2>

                <p class="mt-6 text-lg text-emerald-100 leading-relaxed">
                    Gestão integrada de pacientes, atendimentos e informações
                    clínicas entre unidades autorizadas.
                </p>
            </div>

            <div class="text-sm text-emerald-100">
                © {{ date('Y') }} Vitallis
            </div>

        </section>

        {{-- Conteúdo de autenticação --}}
        <section class="w-full lg:w-1/2 flex items-center justify-center px-6 py-12">

            <div class="w-full max-w-md">

                {{-- Marca no mobile --}}
                <div class="lg:hidden text-center mb-10">
                    <h1 class="text-3xl font-semibold text-emerald-700">
                        Vitallis
                    </h1>
                    <p class="text-slate-500">
                        Prontuário Eletrônico
                    </p>
                </div>

                @yield('auth-content')

                <div class="mt-10 border-t border-slate-200 pt-6 text-center">

                    <p class="text-xs text-slate-400">
                        Acesso restrito a usuários autorizados.
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        As operações realizadas no sistema poderão ser registradas para fins de segurança e auditoria.
                    </p>

                </div>

            </div>

        </section>

    </main>

</body>
</html>
