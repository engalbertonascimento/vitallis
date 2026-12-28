<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contexto | Vitallis</title>
<style>body{margin:0;background:#f5f8fa;color:#17283b;font:15px system-ui}main{margin:10vh auto;padding:22px;max-width:460px}button{cursor:pointer}</style></head>
<body><main><h2 style="color:#00664f">Vitallis</h2>
@if(request()->attributes->get('work.options'))
@if(request()->attributes->get('work.current'))
<p>Seu contexto está ativo, mas não há uma tela inicial autorizada para esta função. Consulte a administração ou altere o contexto, se desejar.</p>
@else
<p>O contexto anterior não está mais disponível. Escolha outro vínculo autorizado para continuar.</p>
@endif
<button id="vc-open" style="padding:12px;background:#047857;color:white;border:0;border-radius:9px">Alterar contexto</button>
@include('partials.work-context')
@else
<p>Nenhum contexto de trabalho autorizado está disponível. Consulte a administração.</p>
@endif
<form action="{{ route('logout') }}" method="POST">@csrf <button style="border:0;background:none;color:#b91c1c;padding:16px 0">Sair</button></form>
</main></body></html>
