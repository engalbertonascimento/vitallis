@extends('layouts.app')
@section('title', 'Novo Usuário | Vitallis')
@section('header', 'Novo usuário')
@section('subtitle', 'Cadastro e definição dos acessos')
@section('content')
    @include('users._form')
@endsection
