@extends('layouts.app')

@section('title', 'Editar Paciente | Vitallis')
@section('header', 'Editar paciente')
@section('subtitle', 'Atualização de cadastro')

@section('content')
    @include('patients._cadastro', ['patient' => $patient])
@endsection
