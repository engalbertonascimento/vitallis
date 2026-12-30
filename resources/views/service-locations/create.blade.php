@extends('layouts.app')
@section('title', 'Novo local | Vitallis')
@section('header', 'Novo local')
@section('subtitle', 'Estrutura física e assistencial da unidade')
@section('content')
@include('partials.auxiliary-registration', ['kind' => 'service-locations', 'record' => null])
@endsection
