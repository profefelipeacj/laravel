<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f4f6f8; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        main { background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 8px 24px #0001; width: min(420px, 92vw); }
        label { display: block; margin: 1rem 0 .35rem; font-weight: 600; }
        input[type="text"], input[type="password"], input[type="number"] { width: 100%; box-sizing: border-box; padding: .6rem; border: 1px solid #ccd; border-radius: 6px; }
        .captcha { margin: 1rem 0; padding: .8rem; background: #eef6ff; border-radius: 8px; }
        button { margin-top: 1rem; width: 100%; padding: .7rem; border: 0; border-radius: 6px; background: #2563eb; color: #fff; font-weight: 700; cursor: pointer; }
        .error { background: #fee2e2; color: #991b1b; padding: .8rem; border-radius: 6px; }
        .ok { background: #dcfce7; color: #166534; padding: .8rem; border-radius: 6px; }
        small { display: block; margin-top: 1rem; color: #555; }
    </style>
</head>
<body>
    <main>
        <h1>Iniciar sesión</h1>

        @if ($errors->any())
            <div class="error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('success'))
            <div class="ok">{{ session('success') }}</div>
        @endif

        @php
            $captcha = session('login.captcha', []);
        @endphp

        <form method="POST" action="{{ route('login.intentar') }}">
            @csrf

            <label for="usuario">Usuario</label>
            <input id="usuario" type="text" name="usuario" value="{{ old('usuario') }}" required autofocus>

            <label for="password">Contraseña</label>
            <input id="password" type="password" name="password" required>

            <div class="captcha">
                <label for="captcha">Verificación: ¿cuánto es {{ $captcha['a'] ?? '?' }} + {{ $captcha['b'] ?? '?' }}?</label>
                <input id="captcha" type="number" name="captcha" inputmode="numeric" required>
            </div>

            <label style="font-weight: normal;">
                <input type="checkbox" name="recordar" value="1"> Recordarme en este navegador
            </label>

            <button type="submit">Entrar</button>
        </form>

        <small><a href="{{ route('login') }}">Generar otra suma</a></small>

        {{-- Datos de prueba: quitar esta línea en producción --}}
        <small>Pruebas: <code>admin / 123456</code> o <code>demo / demo123</code></small>
    </main>
</body>
</html>
