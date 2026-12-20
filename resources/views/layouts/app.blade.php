<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f5f7fa; color: #1f2937; }
        header { background: #1e3a8a; color: white; padding: 1rem 2rem; }
        header h1 { margin: 0; font-size: 1.25rem; }
        main { max-width: 1100px; margin: 1.5rem auto; padding: 0 1rem; }
        .card { background: white; border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: .5rem .6rem; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { background: #f3f4f6; }
        .alerta { color: #b91c1c; font-weight: 700; }
        .ok { color: #15803d; }
        .form-row { display: flex; gap: .5rem; flex-wrap: wrap; margin-top: .5rem; }
        input, select, button { padding: .45rem .6rem; border: 1px solid #d1d5db; border-radius: 6px; }
        button { background: #1e3a8a; color: white; border: none; cursor: pointer; }
        #msg { margin-top: .5rem; font-size: .9rem; }
        .error { color: #b91c1c; }
    </style>
</head>
<body>
<header><h1>Academia Técnica — Cupos y Apertura de Cursos</h1></header>
<main>
    @yield('content')
</main>
<script src="{{ asset('js/academia.js') }}"></script>
</body>
</html>
