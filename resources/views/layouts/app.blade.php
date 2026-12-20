<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f5f7fa; color: #1f2937; }
        header { background: #1e3a8a; color: white; padding: 1rem 2rem; }
        header .barra { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
        header h1 { margin: 0; font-size: 1.25rem; }
        .nav { display: flex; gap: .9rem; align-items: center; font-size: .9rem; }
        .nav a { color: white; text-decoration: underline; }
        .nav .actor { background: rgba(255,255,255,.18); padding: .25rem .5rem; border-radius: 6px; }
        main { max-width: 1100px; margin: 1.5rem auto; padding: 0 1rem; }
        .card { background: white; border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .card h2 { margin-top: 0; font-size: 1.1rem; }
        table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        th, td { padding: .5rem .6rem; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { background: #f3f4f6; }
        .alerta { color: #b91c1c; font-weight: 700; }
        .ok { color: #15803d; }
        .form-row { display: flex; gap: .5rem; flex-wrap: wrap; margin-top: .5rem; align-items: center; }
        input, select, button { padding: .45rem .6rem; border: 1px solid #d1d5db; border-radius: 6px; }
        button { background: #1e3a8a; color: white; border: none; cursor: pointer; }
        button.secundario { background: #6b7280; }
        button.peligro { background: #b91c1c; }
        .mini { padding: .25rem .45rem; font-size: .8rem; }
        input.mini { width: 130px; }
        #msg { margin-top: .5rem; font-size: .9rem; }
        .error { color: #b91c1c; }
        .vacio { color: #6b7280; font-style: italic; }
    </style>
</head>
<body>
<header>
    <div class="barra">
        <h1>Academia Técnica — Cupos y Apertura de Cursos</h1>
        <nav class="nav">
            <a href="/gestor">Gestor académico</a>
            <a href="/estudiante">Vista estudiante</a>
            @if (session('cedula'))
                <span class="actor">Actuando como: {{ session('cedula') }}</span>
                <a href="/estudiante/salir">Salir del rol</a>
            @endif
        </nav>
    </div>
</header>
<main>
    @yield('content')
</main>
<script src="{{ asset('js/academia.js') }}"></script>
</body>
</html>
