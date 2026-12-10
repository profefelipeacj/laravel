@extends('layouts.app')

@section('title', 'Detalle de Persona')

@section('content')
    <div class="card" style="max-width: 640px; margin: 0 auto;">
        <h1>Detalle de Persona</h1>

        <dl class="detail">
            <dt>ID</dt>
            <dd>{{ $persona->id }}</dd>

            <dt>Nombre</dt>
            <dd>{{ $persona->nombre }}</dd>

            <dt>Apellido</dt>
            <dd>{{ $persona->apellido }}</dd>
        </dl>

        <div class="form-actions">
            <a href="{{ route('personas.index') }}" class="btn btn-secondary">
                Volver al listado
            </a>
            <a href="{{ route('personas.edit', $persona) }}" class="btn">
                Editar
            </a>
        </div>
    </div>
@endsection
