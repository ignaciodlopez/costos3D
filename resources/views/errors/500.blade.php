@extends('errors.layout')

@section('code', '500')
@section('title', 'Algo salió mal')

@section('message')
    <p>Ocurrió un error inesperado. Tus datos guardados no se perdieron.</p>
    <p>Si se repite, el detalle técnico quedó registrado en:<br>
        <code>{{ storage_path('logs') }}</code></p>
@endsection
