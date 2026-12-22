@extends('layouts.app')

@section('title', 'Novo Paciente | Vitallis')
@section('header', 'Novo paciente')
@section('subtitle', 'Cadastro de paciente')

@section('content')
    @include('patients._cadastro', ['patient' => null])
@endsection
