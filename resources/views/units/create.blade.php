@extends('layouts.app')

@section('title', 'Nova Unidade | Vitallis')
@section('header', 'Nova unidade')
@section('subtitle', 'Cadastro de uma nova unidade de atendimento')

@section('content')
    @include('partials.administrative-registration', ['kind' => 'unit', 'record' => null])
@endsection
