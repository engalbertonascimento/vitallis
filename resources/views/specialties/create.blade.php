@extends('layouts.app')
@section('title', 'Nova especialidade | Vitallis')
@section('header', 'Nova especialidade')
@section('subtitle', 'Cadastro de especialidades')
@section('content')
@include('partials.auxiliary-registration', ['kind' => 'specialties', 'record' => null])
@endsection
