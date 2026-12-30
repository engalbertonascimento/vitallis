@extends('layouts.app')

@section('title', 'Editar Unidade | Vitallis')
@section('header', 'Editar unidade')
@section('subtitle', 'Atualização dos dados da unidade de atendimento')

@section('content')
    @include('partials.administrative-registration', ['kind' => 'unit', 'record' => $unit])
@endsection
