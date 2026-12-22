<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contexto | Vitallis</title>
<style>body{margin:0;background:#f5f8fa;color:#17283b;font:15px system-ui}main{margin:10vh auto;padding:22px;max-width:460px}button{cursor:pointer}</style></head>
<body><main><h2 style="color:#00664f">Vitallis</h2>
@if(request()->attributes->get('work.options'))
<p>Escolha um contexto de trabalho autorizado para continuar.</p>
<button id="vc-open" style="padding:12px;background:#047857;color:white;border:0;border-radius:9px">Alterar contexto</button>
@include('partials.work-context')
@else
<p>Nenhum vínculo disponível. Consulte a administração.</p>
@endif
<form action="{{ route('logout') }}" method="POST">@csrf <button style="border:0;background:none;color:#b91c1c;padding:16px 0">Sair</button></form>
</main></body></html>
