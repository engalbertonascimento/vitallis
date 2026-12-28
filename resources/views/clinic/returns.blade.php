@extends('layouts.app')
@section('title','Retornos | Vitallis')
@section('header','Retornos a agendar')
@section('subtitle',$work->unit_name)
@section('content')
@include('clinic.style')
<div class="vc4">
<section class="vc-card">
<div class="vc-row"><h2>Retornos pendentes · {{ $rows->total() }}</h2><a class="vc-btn vc-alt" href="{{ route('appointments.index') }}">Voltar à agenda</a></div>
<p class="vc-note">Consultas finalizadas com prazo de retorno. Confirme o dia e a vaga com o paciente antes de agendar.</p>
@if($errors->any())<p role="alert" class="vc-error">{{ $errors->first() }}</p>@endif
@forelse($rows as $row)
@php
    $suggested=\App\Services\ClinicAgenda::suggested($row);
@endphp
<div class="vc-row vc-item"><div><b>{{ $row->name }} · Nº {{ $row->patient_id }}</b><small>{{ $row->professional }} · Consulta de {{ \Illuminate\Support\Carbon::parse($row->starts_at)->format('d/m/Y') }}</small></div>
<span class="vc-badge">{{ $suggested->isBefore(today())?'Prazo vencido':'Sugestão' }} · {{ $suggested->format('d/m/Y') }}</span>
<a class="vc-btn" href="{{ route('appointments.create',['return_from'=>$row->id]) }}">Agendar retorno</a></div>
@empty<p class="vc-item">Nenhum retorno com prazo definido aguarda agendamento nesta unidade.</p>@endforelse
{{ $rows->links() }}
</section></div>
@endsection
