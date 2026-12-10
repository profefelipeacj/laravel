<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel</title>
</head>
<body>
    <h1>Panel privado</h1>

    @if (session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <p>
        Sesión iniciada como
        <strong>{{ $usuario->nombre }} ({{ $usuario->getAuthIdentifier() }})</strong>.
    </p>

    <p><a href="{{ route('productos.listado') }}">Ir al listado de productos</a></p>
    <p><a href="{{ route('personas.index') }}">Administrar personas (MariaDB)</a></p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Cerrar sesión</button>
    </form>
</body>
</html>
