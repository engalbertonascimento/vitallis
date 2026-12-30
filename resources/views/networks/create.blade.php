@extends('layouts.app')

@section('title', 'Nova Rede | Vitallis')
@section('header', 'Nova rede')
@section('subtitle', 'Cadastro de uma nova organização no Vitallis')

@section('content')
    @include('partials.administrative-registration', ['kind' => 'network', 'record' => null])
@endsection
