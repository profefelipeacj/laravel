@extends('layouts.app')

@section('title', 'Administración de Personas')

@section('content')
    <div class="card">
        <div class="topbar">
            <h1>Administración de Personas</h1>
            <a class="btn" href="{{ route('personas.create') }}">Registrar Persona</a>
        </div>

        @if ($personas->isEmpty())
            <p class="empty">No hay personas registradas todavía.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Apellido</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($personas as $persona)
                            <tr>
                                <td>{{ $persona->id }}</td>
                                <td>{{ $persona->nombre }}</td>
                                <td>{{ $persona->apellido }}</td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-secondary btn-small"
                                           href="{{ route('personas.show', $persona) }}">Ver</a>
                                        <a class="btn btn-secondary btn-small"
                                           href="{{ route('personas.edit', $persona) }}">Editar</a>

                                        <form action="{{ route('personas.destroy', $persona) }}"
                                              method="POST"
                                              onsubmit="return confirm('¿Eliminar esta persona?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-small">
                                                Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($personas->hasPages())
                <div class="pagination">
                    @if ($personas->onFirstPage())
                        <span class="disabled">Anterior</span>
                    @else
                        <a href="{{ $personas->previousPageUrl() }}">Anterior</a>
                    @endif

                    <span class="current">
                        Página {{ $personas->currentPage() }} de {{ $personas->lastPage() }}
                        ({{ $personas->total() }} registros)
                    </span>

                    @if ($personas->hasMorePages())
                        <a href="{{ $personas->nextPageUrl() }}">Siguiente</a>
                    @else
                        <span class="disabled">Siguiente</span>
                    @endif
                </div>
            @endif
        @endif
    </div>
@endsection
