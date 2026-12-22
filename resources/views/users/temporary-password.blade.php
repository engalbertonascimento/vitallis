@extends('layouts.app')
@section('title','Senha temporária | Vitallis')
@section('header','Senha temporária')
@section('content')
<div class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="text-xl font-semibold text-slate-900">Senha temporária de {{ $user->name }}</h1>
    <p class="mt-2 text-sm text-slate-600">Entregue ao usuário por um canal seguro. Esta senha vence em 24 horas e deve ser trocada no próximo acesso. Não será possível consultá-la posteriormente.</p>
    <div class="mt-4 flex items-center gap-2">
        <input id="temporary-password" readonly value="{{ $password }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 p-3 font-mono text-lg">
        <button type="button" id="copy-password" class="rounded-lg bg-emerald-700 px-4 py-3 text-sm font-semibold text-white">Copiar</button>
    </div>
    <p id="copy-feedback" class="mt-2 text-sm text-slate-600" aria-live="polite"></p>
    <a href="{{ route('users.index') }}" class="mt-5 inline-block text-sm font-semibold text-emerald-700">Voltar para usuários</a>
</div>
<script>
document.getElementById('copy-password').onclick=async()=>{
    const input=document.getElementById('temporary-password');input.select();
    try{await navigator.clipboard.writeText(input.value);document.getElementById('copy-feedback').textContent='Senha copiada.';}
    catch{document.getElementById('copy-feedback').textContent='Selecione e copie a senha com Ctrl+C.';}
};
</script>
@endsection
