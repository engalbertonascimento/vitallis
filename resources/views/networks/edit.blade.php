@extends('layouts.app')

@section('title', 'Editar Rede | Vitallis')
@section('header', 'Editar rede')
@section('subtitle', 'Atualização dos dados da organização')

@section('content')
    @include('partials.administrative-registration', ['kind' => 'network', 'record' => $network])
@endsection
