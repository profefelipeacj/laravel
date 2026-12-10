@extends('layouts.app')

@section('title', 'Registrar Persona')

@section('content')
    <div class="card" style="max-width: 640px; margin: 0 auto;">
        <h1>Registrar Persona</h1>

        <form action="{{ route('personas.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="nombre">Nombre</label>
                <input id="nombre"
                       type="text"
                       name="nombre"
                       value="{{ old('nombre') }}"
                       maxlength="255"
                       required
                       autofocus
                       class="@error('nombre') is-invalid @enderror">
                @error('nombre')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="apellido">Apellido</label>
                <input id="apellido"
                       type="text"
                       name="apellido"
                       value="{{ old('apellido') }}"
                       maxlength="255"
                       required
                       class="@error('apellido') is-invalid @enderror">
                @error('apellido')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-actions">
                <button type="submit" class="btn">Guardar</button>
                <a href="{{ route('personas.index') }}" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
