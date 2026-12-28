@extends('layouts.app')
@section('title','Caixa | Vitallis')
@section('header','Caixa da clínica')
@section('subtitle',$work->unit_name)
@section('content')
@include('clinic.style')
@include('partials.vitallis-confirmacao')
@php
    $money=fn($c)=>'R$ '.number_format($c/100,2,',','.');
    $methods=\App\Services\ClinicCash::METHODS;
    $can=fn($op)=>auth()->user()->hasPermission('clinic_cash.'.$op);
@endphp
<div class="vc4">
@if($errors->any())<p class="vc-error" role="alert">{{ $errors->first() }}</p>@endif
<section class="vc-card">
<div class="vc-row"><h2>Movimento diário · {{ $closed?'Fechado':($day===$today?'Aberto':'Histórico') }}</h2>
<form class="vc-row" method="GET"><label>Dia<input type="date" name="day" max="{{ $today }}" value="{{ $day }}" required></label><button class="vc-btn vc-alt">Consultar</button></form>
<a class="vc-btn vc-alt" href="{{ route('appointments.index') }}">Voltar à agenda</a></div>
<div class="vc-fields"><div><small>Saldo do dia</small><h2>{{ $money($totals->sum()) }}</h2></div>
@foreach($methods as $id=>$label)<div><small>{{ $label }}</small><b>{{ $money($totals->get($id,0)) }}</b></div>@endforeach</div>
<p class="vc-note">Os valores representam lançamentos internos. Registre somente valores já recebidos. Estornos entram no movimento de hoje.</p>
</section>
@if($open && $can('receive'))
<section class="vc-card"><h2>Registrar recebimento de hoje</h2>
@if($appointments->count())
<form method="post" action="{{ route('clinic.cash.post') }}" data-vit-confirm="Registrar recebimento?" data-message="Confira a consulta, o valor e o meio de pagamento. A correção será feita por estorno." data-primary="Registrar">
@include('clinic.cash-token',['operation'=>'receive'])
<div class="vc-fields">
<label>Atendimento do dia consultado<select name="appointment_id" required><option value="">Selecione o atendimento</option>
@foreach($appointments as $a)<option value="{{ $a->id }}" @selected(old('appointment_id')==$a->id)>#{{ $a->id }} · {{ $a->starts_at->format('H:i') }} · {{ $a->patient?->name }}</option>@endforeach</select></label>
<label>Valor em reais<input name="amount" inputmode="decimal" value="{{ old('amount') }}" required maxlength="10" placeholder="Ex. 150,00"></label>
<label>Meio de pagamento<select name="method" required><option value="">Selecione</option>@foreach($methods as $id=>$label)<option value="{{ $id }}" @selected(old('method')===$id)>{{ $label }}</option>@endforeach</select></label>
<button class="vc-btn">Registrar recebimento</button></div></form>
@else<p class="vc-note">Nenhum atendimento com chegada registrada neste dia.</p>@endif
</section>
@endif
<section class="vc-card"><div class="vc-row"><h2>Extrato · {{ $entries->total() }} registros</h2>
@if($day===$today && $open && $can('close'))
<form method="post" action="{{ route('clinic.cash.post') }}" data-vit-confirm="Fechar o caixa da unidade?" data-message="Saldo de {{ $money($totals->sum()) }}. O fechamento bloqueia novos lançamentos e estornos até amanhã." data-primary="Fechar caixa" data-danger="1">
@include('clinic.cash-token',['operation'=>'close'])<input type="hidden" name="last" value="{{ $last }}"><button class="vc-btn vc-alt">Fechar caixa</button></form>
@endif</div>
@forelse($entries as $entry)
<div class="vc-row vc-item"><div><b>#{{ $entry->id }} · {{ ['close'=>'Fechamento','receive'=>'Recebimento','reverse'=>'Estorno'][$entry->kind] }}</b>
<small>{{ substr($entry->created_at,11,5) }} · Usuário #{{ $entry->author_id }} @if($entry->appointment_id) · Consulta #{{ $entry->appointment_id }} · {{ $methods[$entry->method] }} @endif</small>
@if($entry->reversal_of)<small>Ref. #{{ $entry->reversal_of }} · {{ $entry->reason }}</small>@endif</div>
@if($entry->kind!=='close')<b>{{ $money($entry->cents) }}</b>@endif
@if($entry->kind==='receive')
@if($reversed->contains($entry->id))<small>Estornado</small>
@elseif($open && $can('reverse'))
<details><summary>Estornar</summary><form method="post" action="{{ route('clinic.cash.post') }}" data-vit-confirm="Estornar {{ $money($entry->cents) }}?" data-message="O original permanecerá no extrato. Este registro não realiza devolução bancária." data-danger="1">
@include('clinic.cash-token',['operation'=>'reverse'])<input type="hidden" name="entry" value="{{ $entry->id }}">
<label>Motivo<input required minlength="3" maxlength="255" name="reason" placeholder="Informe o motivo do estorno"></label><button class="vc-btn vc-warn">Confirmar estorno</button></form></details>
@endif
@endif
</div>
@empty<p class="vc-note">Nenhum lançamento nessa data.</p>@endforelse
{{ $entries->links() }}
</section></div>
@endsection
