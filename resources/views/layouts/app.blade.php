<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Personas')</title>
    <style>
        :root {
            --azul: #2563eb;
            --azul-oscuro: #1d4ed8;
            --gris: #64748b;
            --borde: #dbe2ea;
            --fondo: #f4f6f8;
            --texto: #1e293b;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            background: var(--fondo);
            color: var(--texto);
        }

        .container { width: min(1000px, 94vw); margin: 2rem auto; }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
        }

        .topbar nav { display: flex; gap: 1rem; }

        .topbar a { color: var(--azul); text-decoration: none; font-weight: 600; }
        .topbar a:hover { text-decoration: underline; }

        .card {
            background: #fff;
            border: 1px solid var(--borde);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 8px 24px #0000000d;
        }

        h1 { margin: 0 0 1rem; font-size: clamp(1.4rem, 4vw, 2rem); }

        .alert { padding: .8rem 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .alert ul { margin: .25rem 0 0; padding-left: 1.2rem; }

        .btn {
            display: inline-block;
            padding: .55rem .9rem;
            border-radius: 7px;
            border: 1px solid transparent;
            background: var(--azul);
            color: #fff;
            text-decoration: none;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        .btn:hover { background: var(--azul-oscuro); }

        .btn-secondary {
            background: #fff;
            color: var(--texto);
            border-color: var(--borde);
        }

        .btn-secondary:hover { background: #f1f5f9; }

        .btn-danger { background: #dc2626; }
        .btn-danger:hover { background: #b91c1c; }

        .btn-small { padding: .35rem .6rem; font-size: .875rem; }

        .actions { display: flex; gap: .4rem; flex-wrap: wrap; align-items: center; }
        .actions form { margin: 0; }

        .table-wrap { overflow-x: auto; }

        table { width: 100%; border-collapse: collapse; }

        th, td {
            padding: .75rem;
            text-align: left;
            border-bottom: 1px solid var(--borde);
            vertical-align: middle;
        }

        th {
            background: #f8fafc;
            font-size: .8rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--gris);
        }

        .empty { text-align: center; color: var(--gris); padding: 1.5rem; }

        .form-group { margin-bottom: 1rem; }

        label { display: block; font-weight: 600; margin-bottom: .35rem; }

        input[type="text"] {
            width: 100%;
            padding: .65rem .75rem;
            border: 1px solid var(--borde);
            border-radius: 7px;
            font: inherit;
        }

        input[type="text"]:focus {
            outline: 2px solid #bfdbfe;
            border-color: var(--azul);
        }

        .is-invalid { border-color: #dc2626 !important; }

        .error-text {
            display: block;
            color: #b91c1c;
            font-size: .85rem;
            margin-top: .3rem;
        }

        .form-actions {
            display: flex;
            gap: .6rem;
            flex-wrap: wrap;
            margin-top: 1.25rem;
        }

        .detail {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: .6rem 1rem;
            margin: 0 0 1.5rem;
        }

        .detail dt { color: var(--gris); font-weight: 600; }
        .detail dd { margin: 0; }

        .pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .pagination .current { color: var(--gris); font-size: .9rem; }

        .pagination a,
        .pagination span.disabled {
            padding: .45rem .7rem;
            border: 1px solid var(--borde);
            border-radius: 6px;
            text-decoration: none;
            color: var(--texto);
            background: #fff;
        }

        .pagination span.disabled { color: #94a3b8; background: #f8fafc; }

        @media (max-width: 640px) {
            .detail { grid-template-columns: 1fr; gap: .2rem; }
            .detail dd { margin-bottom: .8rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="topbar">
            <strong>Gestión</strong>
            <nav>
                <a href="{{ route('personas.index') }}">Personas</a>
                <a href="{{ route('panel') }}">Panel</a>
            </nav>
        </header>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Revisa el formulario:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</body>
</html>
