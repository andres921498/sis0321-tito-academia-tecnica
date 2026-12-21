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
            --bg: #070b17;
            --panel: rgba(15, 23, 44, .82);
            --line: rgba(148, 163, 184, .15);
            --text: #e8eefc;
            --muted: #8ea3c4;
            --cyan: #22d3ee;
            --violet: #8b5cf6;
            --green: #34d399;
            --red: #fb7185;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--text);
            background:
                radial-gradient(900px 520px at 10% -12%, rgba(34, 211, 238, .13), transparent 60%),
                radial-gradient(820px 520px at 96% -4%, rgba(139, 92, 246, .15), transparent 58%),
                linear-gradient(180deg, #070b17, #0a1020 45%, #070b17);
            background-attachment: fixed;
        }
        body::before {
            content: ""; position: fixed; inset: 0; pointer-events: none; z-index: 0;
            background-image:
                linear-gradient(rgba(148, 163, 184, .035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, .035) 1px, transparent 1px);
            background-size: 38px 38px;
            -webkit-mask-image: linear-gradient(#000, transparent 78%);
            mask-image: linear-gradient(#000, transparent 78%);
        }
        .topbar {
            position: sticky; top: 0; z-index: 10;
            display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;
            padding: .8rem 1.6rem;
            background: rgba(8, 13, 28, .8);
            border-bottom: 1px solid var(--line);
            backdrop-filter: blur(14px);
        }
        .brand { display: flex; align-items: center; gap: .75rem; }
        .logo {
            display: grid; place-items: center; width: 38px; height: 38px; border-radius: 11px;
            background: linear-gradient(135deg, var(--cyan), var(--violet));
            color: #fff; font-weight: 900; font-size: .85rem;
            box-shadow: 0 0 22px rgba(34, 211, 238, .35);
        }
        .brand strong { display: block; font-size: .98rem; letter-spacing: .01em; }
        .nav { display: flex; gap: .45rem; align-items: center; flex-wrap: wrap; }
        .nav a {
            color: var(--muted); text-decoration: none; padding: .45rem .85rem; border-radius: 10px;
            font-size: .83rem; font-weight: 650; border: 1px solid transparent; transition: .18s;
        }
        .nav a:hover { color: var(--text); background: rgba(148, 163, 184, .08); }
        .nav a.activo {
            color: #fff; border-color: rgba(34, 211, 238, .35);
            background: linear-gradient(120deg, rgba(34, 211, 238, .16), rgba(139, 92, 246, .16));
            box-shadow: 0 0 18px rgba(34, 211, 238, .12);
        }
        .pill {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .35rem .7rem; border-radius: 999px; font-size: .75rem; font-weight: 700;
            color: #a5f3fc; background: rgba(34, 211, 238, .1); border: 1px solid rgba(34, 211, 238, .25);
        }
        main { position: relative; z-index: 1; width: 100%; max-width: none; margin: 0; padding: 1.6rem 2rem 4rem; }
        .page-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.3rem; }
        .eyebrow { color: var(--cyan); font-size: .68rem; font-weight: 800; letter-spacing: .22em; text-transform: uppercase; }
        .page-head h1 { margin: .3rem 0 0; font-size: 1.8rem; letter-spacing: -.03em; }
        .grid { display: grid; gap: 1rem; }
        .kpis { grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); }
        .dashboard { grid-template-columns: minmax(0, 2.2fr) minmax(320px, 1fr); align-items: start; }
        @media (max-width: 980px) { .dashboard { grid-template-columns: 1fr; } }
        .card {
            position: relative; overflow: hidden; z-index: 0;
            padding: 1.2rem 1.3rem; border-radius: 18px;
            background: linear-gradient(160deg, rgba(19, 29, 54, .88), rgba(10, 16, 32, .9));
            border: 1px solid var(--line);
            box-shadow: 0 18px 42px rgba(2, 6, 23, .38), inset 0 1px 0 rgba(255, 255, 255, .04);
        }
        /* Permite que los desplegables salgan de la tarjeta y queden encima del contenido. */
        .card.dropdown-card { overflow: visible; z-index: 20; }
        .card.dropdown-card:focus-within,
        .card.dropdown-card.dd-abierto { z-index: 200; }
        .card.dropdown-card .dropdown { z-index: 200; }
        .card::before {
            content: ""; position: absolute; top: 0; left: 1.3rem; right: 1.3rem; height: 1px;
            background: linear-gradient(90deg, transparent, var(--cyan), transparent); opacity: .5;
        }
        .card h2 {
            display: flex; align-items: center; gap: .55rem;
            margin: 0 0 .9rem; font-size: .98rem; font-weight: 750; letter-spacing: -.01em;
        }
        .card h2::before {
            content: ""; width: 4px; height: 17px; border-radius: 4px;
            background: linear-gradient(var(--cyan), var(--violet)); box-shadow: 0 0 12px rgba(34, 211, 238, .45);
        }
        .kpi {
            --accent: var(--cyan); position: relative; overflow: hidden;
            padding: 1.1rem 1.2rem; border-radius: 16px;
            background: linear-gradient(145deg, rgba(20, 31, 58, .92), rgba(9, 15, 30, .92));
            border: 1px solid var(--line);
        }
        .kpi::after {
            content: ""; position: absolute; top: -44px; right: -38px; width: 132px; height: 132px;
            border-radius: 50%; background: radial-gradient(circle, var(--accent), transparent 66%); opacity: .15;
        }
        .kpi.cyan { --accent: var(--cyan); }
        .kpi.violet { --accent: var(--violet); }
        .kpi.green { --accent: var(--green); }
        .kpi.red { --accent: var(--red); }
        .kpi .label { display: block; color: var(--muted); font-size: .7rem; font-weight: 700; letter-spacing: .11em; text-transform: uppercase; }
        .kpi .value { display: block; margin: .45rem 0 .2rem; color: #fff; font-size: 2.1rem; font-weight: 850; letter-spacing: -.05em; }
        .kpi .detail { color: var(--muted); font-size: .73rem; }
        .anillo {
            --p: 0%; position: relative; display: grid; place-items: center;
            width: 138px; height: 138px; margin: .2rem auto .85rem; border-radius: 50%;
            background: conic-gradient(var(--cyan) 0 var(--p), rgba(148, 163, 184, .12) var(--p) 100%);
            box-shadow: 0 0 34px rgba(34, 211, 238, .13);
        }
        .anillo::before { content: ""; position: absolute; inset: 12px; border-radius: 50%; background: #0b1224; border: 1px solid var(--line); }
        .anillo strong { position: relative; z-index: 1; font-size: 1.75rem; letter-spacing: -.04em; }
        .anillo small { position: relative; z-index: 1; margin-top: -2.2rem; color: var(--muted); font-size: .68rem; }
        .tabla-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: .84rem; }
        th {
            padding: .65rem .6rem; color: var(--muted); border-bottom: 1px solid var(--line);
            font-size: .67rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; text-align: left;
        }
        td { padding: .7rem .6rem; border-bottom: 1px solid rgba(148, 163, 184, .08); vertical-align: middle; }
        tbody tr:hover { background: rgba(34, 211, 238, .04); }
        .barra { min-width: 78px; height: 6px; border-radius: 999px; background: rgba(148, 163, 184, .14); overflow: hidden; }
        .barra i { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--cyan), var(--violet)); box-shadow: 0 0 10px rgba(34, 211, 238, .45); }
        .badge {
            display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap;
            padding: .22rem .6rem; border-radius: 999px; font-size: .7rem; font-weight: 800; letter-spacing: .03em;
        }
        .badge.alerta { color: #fda4af; background: rgba(251, 113, 133, .13); border: 1px solid rgba(251, 113, 133, .3); }
        .badge.ok { color: #6ee7b7; background: rgba(52, 211, 153, .12); border: 1px solid rgba(52, 211, 153, .28); }
        .badge.neutro { color: #b6c5dd; background: rgba(148, 163, 184, .12); border: 1px solid rgba(148, 163, 184, .2); }
        .lista { display: grid; gap: .6rem; margin: 0; padding: 0; list-style: none; }
        .lista li {
            display: flex; justify-content: space-between; align-items: center; gap: .7rem;
            padding: .72rem .8rem; border-radius: 12px; font-size: .83rem;
            background: rgba(148, 163, 184, .06); border: 1px solid var(--line);
        }
        .lista li strong { color: #fff; font-weight: 700; }
        .form-row { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; margin-top: .65rem; }
        input {
            padding: .55rem .7rem; border-radius: 10px; font: inherit; font-size: .84rem;
            color: var(--text); background: rgba(8, 14, 28, .85); border: 1px solid var(--line);
        }
        input::placeholder { color: #61749a; }
        input:focus { outline: none; border-color: var(--cyan); box-shadow: 0 0 0 3px rgba(34, 211, 238, .12); }
        input.mini { width: 128px; padding: .4rem .55rem; font-size: .78rem; }
        /* Dropdown custom - estilo oscuro futurista de la página */
        .dropdown { position: relative; min-width: 190px; display: inline-block; z-index: 50; }
        .dropdown.dd-open { z-index: 500; }
        .dd-trigger {
            width: 100%; display: flex; justify-content: space-between; align-items: center; gap: .6rem;
            padding: .55rem .7rem; border-radius: 10px; cursor: pointer; text-align: left;
            font: inherit; font-size: .84rem; color: var(--text);
            background: rgba(8, 14, 28, .95); border: 1px solid var(--line); transition: .18s;
        }
        .dd-trigger:hover { border-color: rgba(34, 211, 238, .45); }
        .dd-trigger.abierto { border-color: var(--cyan); box-shadow: 0 0 0 3px rgba(34, 211, 238, .12); border-radius: 10px 10px 0 0; }
        .dd-texto { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dd-icono { color: var(--cyan); font-size: 1rem; line-height: 1; transition: transform .15s; }
        .dd-trigger.abierto .dd-icono { transform: rotate(180deg); }
        .dd-panel {
            position: absolute; z-index: 500; top: calc(100% + 6px); left: 0; right: 0;
            padding: .35rem; border-radius: 0 0 12px 12px; background: #0b1224;
            border: 1px solid rgba(34, 211, 238, .35);
            box-shadow: 0 24px 50px rgba(2, 6, 23, .85), 0 0 0 1px rgba(34,211,238,.08);
            min-width: 100%;
        }
        .dd-panel.oculto { display: none; }
        .dd-buscar { width: 100%; margin-bottom: .45rem; }
        .dd-lista { display: grid; gap: .2rem; max-height: 220px; overflow-y: auto; }
        .dd-vacio { padding: .55rem; color: var(--muted); font-size: .8rem; }
        .dd-opcion {
            padding: .55rem .7rem; border-radius: 9px; cursor: pointer;
            font-size: .83rem; color: var(--muted); transition: .12s;
        }
        .dd-opcion:hover { color: #fff; background: rgba(34, 211, 238, .16); }
        .dd-opcion.seleccionada { color: #fff; background: linear-gradient(90deg, rgba(34, 211, 238, .2), rgba(139, 92, 246, .12)); }
        .dd-opcion.deshabilitado { color: #61749a; background: rgba(148, 163, 184, .08); cursor: not-allowed; }
        .dd-lista::-webkit-scrollbar { width: 6px; }
        .dd-lista::-webkit-scrollbar-thumb { background: rgba(34, 211, 238, .3); border-radius: 6px; }
        .filtro { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; margin-bottom: .85rem; }
        .filtro input { flex: 1; min-width: 190px; }
        .conteo { color: var(--muted); font-size: .74rem; white-space: nowrap; }
        .combo { position: relative; min-width: 190px; display: inline-block; }
        .combo-trigger {
            width: 100%; display: flex; justify-content: space-between; align-items: center; gap: .6rem;
            padding: .55rem .7rem; border-radius: 10px; cursor: pointer; text-align: left;
            font: inherit; font-size: .84rem; color: var(--text);
            background: rgba(8, 14, 28, .85); border: 1px solid var(--line); transition: .18s;
            position: relative;
        }
        .combo-trigger:hover { border-color: rgba(34, 211, 238, .45); }
        .combo-trigger.activo { border-color: var(--cyan); box-shadow: 0 0 0 3px rgba(34, 211, 238, .12); border-radius: 10px 10px 0 0; }
        .combo-texto { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .combo-icono { color: var(--cyan); font-size: 1rem; line-height: 1; }
        .combo-panel {
            position: absolute; z-index: 50; top: calc(100% + 8px); left: 0; right: 0;
            padding: .4rem; border-radius: 0 0 12px 12px; background: #0b1224;
            border: 1px solid rgba(34, 211, 238, .35);
            border-top: 1px solid rgba(34, 211, 238, .35);
            box-shadow: 0 20px 45px rgba(2, 6, 23, .7);
            min-width: 100%;
        }
        .combo-buscar { width: 100%; margin-bottom: .45rem; }
        .combo-lista { display: grid; gap: .2rem; max-height: 220px; overflow-y: auto; }
        .combo-opcion {
            padding: .5rem .6rem; border-radius: 9px; cursor: pointer;
            font-size: .83rem; color: var(--muted); transition: .12s;
        }
        .combo-opcion:hover, .combo-opcion.seleccionada {
            color: #fff; background: linear-gradient(90deg, rgba(34, 211, 238, .16), rgba(139, 92, 246, .12));
        }
        .combo-vacio { padding: .55rem; color: var(--muted); font-size: .8rem; }
        .combo-lista::-webkit-scrollbar { width: 6px; }
        .combo-lista::-webkit-scrollbar-thumb { background: rgba(34, 211, 238, .3); border-radius: 6px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
            padding: .55rem .9rem; border-radius: 10px; border: 1px solid var(--line);
            color: var(--text); background: rgba(148, 163, 184, .09);
            font: inherit; font-size: .83rem; font-weight: 750; cursor: pointer; text-decoration: none; transition: .18s;
        }
        .btn:hover { transform: translateY(-1px); border-color: rgba(34, 211, 238, .4); }
        .btn-primary {
            color: #fff; border-color: transparent;
            background: linear-gradient(120deg, #0891b2, #7c3aed);
            box-shadow: 0 10px 24px rgba(34, 211, 238, .18);
        }
        .btn-danger { color: #fda4af; background: rgba(251, 113, 133, .11); border-color: rgba(251, 113, 133, .3); }
        .btn-sm { padding: .32rem .58rem; font-size: .74rem; border-radius: 8px; }
        .oculto { display: none !important; }
        .vacio { color: var(--muted); font-style: italic; }
        .toast {
            position: fixed; right: 1.2rem; bottom: 1.2rem; z-index: 50; max-width: 350px;
            padding: .85rem 1.05rem; border-radius: 12px; font-size: .86rem; font-weight: 650;
            color: #fff; box-shadow: 0 14px 36px rgba(2, 6, 23, .5);
            opacity: 0; transform: translateY(12px); pointer-events: none; transition: .2s ease;
        }
        .toast.visible { opacity: 1; transform: translateY(0); }
        .toast.exito { background: linear-gradient(120deg, #0f766e, #15803d); }
        .toast.error { background: linear-gradient(120deg, #9f1239, #b91c1c); }
    </style>
</head>
<body>
<header class="topbar">
    <div class="brand">
        <span class="logo">AT</span>
        <div><strong>Academia Técnica</strong></div>
    </div>
    <nav class="nav">
        <a href="/gestor" class="{{ $enEstudiante ? '' : 'activo' }}">Gestor académico</a>
        <a href="/estudiante{{ $cedulaNav ? '?cedula=' . e($cedulaNav) : '' }}" class="{{ $enEstudiante ? 'activo' : '' }}">Vista estudiante</a>
        @if ($enEstudiante && $cedulaNav)
            <span class="pill">{{ $cedulaNav }}</span>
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
