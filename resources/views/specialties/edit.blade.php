@extends('layouts.app')
@section('title', 'Editar especialidade | Vitallis')
@section('header', 'Editar especialidade')
@section('subtitle', 'Cadastro de especialidades')
@section('content')
@include('partials.auxiliary-registration', ['kind' => 'specialties', 'record' => $specialty])
@endsection
