@php
    $enEstudiante = request()->is('estudiante*');
    $cedulaNav = request()->query('cedula');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
    <style>
        :root {
            --azul: #1e40af;
            --azul-claro: #3b82f6;
            --fondo: #eef2f7;
            --texto: #1f2937;
            --borde: #e5e7eb;
            --rojo: #b91c1c;
            --verde: #15803d;
        }
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 0; background: var(--fondo); color: var(--texto); }
        .topbar {
            background: linear-gradient(90deg, #172554, var(--azul));
            color: #fff; padding: .85rem 1.5rem;
            display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(15,23,42,.18);
        }
        .brand { display: flex; align-items: center; gap: .7rem; }
        .logo { background: #fff; color: var(--azul); font-weight: 800; border-radius: 9px; padding: .35rem .5rem; font-size: .85rem; }
        .brand strong { display: block; font-size: 1rem; }
        .brand small { display: block; opacity: .75; font-size: .72rem; }
        .nav { display: flex; gap: .4rem; align-items: center; flex-wrap: wrap; }
        .nav a {
            color: #dbeafe; text-decoration: none; padding: .4rem .75rem; border-radius: 8px; font-size: .85rem;
            border: 1px solid rgba(255,255,255,.18);
        }
        .nav a.activo { background: #fff; color: var(--azul); border-color: #fff; font-weight: 700; }
        .pill { background: rgba(255,255,255,.2); border-radius: 999px; padding: .3rem .6rem; font-size: .78rem; }
        main { max-width: 1180px; margin: 1.5rem auto; padding: 0 1rem 3rem; }
        .card { background: #fff; border-radius: 12px; padding: 1.15rem 1.3rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); }
        .card h2 { margin: 0 0 .8rem; font-size: 1.02rem; display: flex; align-items: center; gap: .5rem; }
        .card h2::before { content: ""; width: 4px; height: 18px; border-radius: 3px; background: var(--azul-claro); }
        .resumen { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: .75rem; }
        .metric { background: #f8fafc; border: 1px solid var(--borde); border-radius: 10px; padding: .8rem; }
        .metric span { display: block; font-size: .75rem; color: #64748b; }
        .metric strong { font-size: 1.5rem; color: var(--azul); }
        table { width: 100%; border-collapse: collapse; font-size: .86rem; }
        th { background: #f8fafc; color: #475569; font-weight: 600; text-transform: uppercase; font-size: .7rem; letter-spacing: .04em; }
        th, td { padding: .55rem .6rem; border-bottom: 1px solid var(--borde); text-align: left; vertical-align: middle; }
        tbody tr:hover { background: #f8fafc; }
        .badge { display: inline-block; padding: .15rem .5rem; border-radius: 999px; font-size: .72rem; font-weight: 700; }
        .badge.alerta { background: #fee2e2; color: var(--rojo); }
        .badge.ok { background: #dcfce7; color: var(--verde); }
        .badge.neutro { background: #e2e8f0; color: #475569; }
        .form-row { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; margin-top: .5rem; }
        input, select {
            padding: .5rem .6rem; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font: inherit; font-size: .86rem;
        }
        input:focus, select:focus { outline: 2px solid #bfdbfe; border-color: var(--azul-claro); }
        button { padding: .5rem .8rem; border-radius: 8px; border: none; cursor: pointer; font: inherit; font-size: .84rem; font-weight: 600; }
        button.primario { background: var(--azul); color: #fff; }
        button.primario:hover { background: #1e3a8a; }
        button.secundario { background: #e2e8f0; color: #334155; }
        button.peligro { background: #fee2e2; color: var(--rojo); }
        button.mini { padding: .25rem .5rem; font-size: .75rem; }
        input.mini { width: 125px; padding: .3rem .45rem; font-size: .78rem; }
        .oculto { display: none !important; }
        .vacio { color: #64748b; font-style: italic; }
        .nota { background: #eff6ff; border-left: 3px solid var(--azul-claro); padding: .6rem .8rem; border-radius: 6px; font-size: .84rem; color: #1e3a8a; }
        .toast {
            position: fixed; right: 1.2rem; bottom: 1.2rem; max-width: 340px; padding: .8rem 1rem;
            border-radius: 10px; color: #fff; font-size: .88rem; box-shadow: 0 8px 24px rgba(15,23,42,.25);
            opacity: 0; transform: translateY(12px); pointer-events: none; transition: .2s ease; z-index: 50;
        }
        .toast.visible { opacity: 1; transform: translateY(0); }
        .toast.exito { background: #166534; }
        .toast.error { background: #991b1b; }
    </style>
</head>
<body>
<header class="topbar">
    <div class="brand">
        <span class="logo">AT</span>
        <div><strong>Academia Técnica</strong><small>SIS-0321 · Saldo–Umbral–Alerta</small></div>
    </div>
    <nav class="nav">
        <a href="/gestor" class="{{ $enEstudiante ? '' : 'activo' }}">Gestor académico</a>
        <a href="/estudiante{{ $cedulaNav ? '?cedula=' . e($cedulaNav) : '' }}" class="{{ $enEstudiante ? 'activo' : '' }}">Vista estudiante</a>
        @if ($enEstudiante && $cedulaNav)
            <span class="pill">Actuando como {{ $cedulaNav }}</span>
        @endif
    </nav>
</header>

<main>
    @yield('content')
</main>

<div id="toast" class="toast"></div>
<script src="{{ asset('js/academia.js') }}"></script>
</body>
</html>
