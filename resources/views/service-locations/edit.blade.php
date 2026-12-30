@extends('layouts.app')
@section('title', 'Editar local | Vitallis')
@section('header', 'Editar local')
@section('subtitle', 'Estrutura física e assistencial da unidade')
@section('content')
@include('partials.auxiliary-registration', ['kind' => 'service-locations', 'record' => $serviceLocation])
@endsection
