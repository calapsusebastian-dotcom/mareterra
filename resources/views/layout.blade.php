<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#12231d">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>@yield('title', 'Inicio') · Microlotes Coocentral</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}?v={{ filemtime(public_path('app.css')) }}">
    <script src="{{ asset('app.js') }}?v={{ filemtime(public_path('app.js')) }}" defer></script>
</head>
<body>
@php
    $user = auth()->user();
    $pendingNotices = \App\Models\DeliveryNotice::where('status', 'anunciada')->atPointOf($user)
        ->when($user->isGrower(), fn ($q) => $q->where('producer_id', $user->producer_id))->count();
    $link = function (string $route, string $label, string $icon, ?string $match = null, int $count = 0) {
        $on = request()->routeIs($match ?? $route);

        return '<a href="'.route($route).'"'.($on ? ' class="on" aria-current="page"' : '').'>'
            .view('partials.icon', ['name' => $icon])->render().'<span>'.e($label).'</span>'
            .($count ? '<span class="count" title="Entregas por recibir">'.$count.'</span>' : '').'</a>';
    };
    $initials = collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<div class="shell">
    <aside id="sidebar">
        <div class="brand">@include('partials.logo')<div><b>Coocentral</b><small>Programa de Microlotes</small></div></div>
        <nav>
        @php
            // [título del grupo => [[ruta, texto, icono, permiso, patrón activo]]]
            $menu = $user->isGrower() ? ['Mi café' => [['deliveries.index', 'Mis entregas', 'truck', 'entregas.ver', 'deliveries.*'], ['mylots.index', 'Mis lotes y fichas', 'box', 'entregas.ver', 'mylots.*']]] : [
                'General' => [['home', 'Tablero de control', 'home', 'tablero'], ['reports', 'Planeación y reportes', 'chart', 'reportes']],
                'Abastecimiento' => [
                    ['deliveries.index', 'Entregas e ingresos', 'truck', 'entregas.ver', 'deliveries.*'],
                    ['producers.index', 'Productores y fincas', 'users', 'productores.ver', 'producers.*'],
                    ['commitments.index', 'Compromisos', 'calendar', 'compromisos.ver', 'commitments.*'],
                    ['lots.index', 'Lotes y fichas', 'box', 'lotes.ver', 'lots.*'],
                ],
                'Calidad e inventario' => [['cuppings', 'Cataciones', 'cup', 'calidad.ver'], ['inventory', 'Inventario y semáforo', 'archive', 'inventario.ver']],
                'Compras y precios' => [
                    ['purchases.simulator', 'Simulador de compra', 'calc', 'compras.ver'],
                    ['purchases.index', 'Compras y liquidaciones', 'receipt', 'compras.ver'],
                    ['pricing.index', 'Tablas y mercado', 'tag', 'precios.ver'],
                    ['recipes.index', 'Recetas', 'box', 'precios.ver', 'recipes.*'],
                    ['pricing.client', 'Simulador cliente', 'globe', 'precios.ver'],
                ],
                'Comercial' => [['customers.index', 'Clientes', 'briefcase', 'clientes.ver', 'customers.*'], ['allocations.index', 'Asignaciones y ventas', 'check', 'ventas.ver', 'allocations.*'], ['shipments.index', 'Calendario de embarques', 'calendar', 'embarques.ver', 'shipments.*']],
                'Administración' => [
                    ['users.index', 'Usuarios y perfiles', 'users', 'admin', 'users.*'],
                    ['roles.index', 'Roles y permisos', 'shield', 'admin', 'roles.*'],
                    ['points.index', 'Ubicaciones de compra', 'archive', 'admin', 'points.*'],
                    ['settings', 'Configuración', 'gear', 'admin'],
                    ['audit', 'Historial de cambios', 'clock', 'audit'],
                ],
            ];
        @endphp
        @foreach ($menu as $group => $items)
            @php($items = array_filter($items, fn ($i) => $user->allows($i[3]) && ($i[0] !== 'pricing.client' || is_file(database_path('data/mare_terra.json')))))
            @if ($items)
                <h4>{{ $group }}</h4>
                @foreach ($items as $i)
                    {!! $link($i[0], $i[1], $i[2], $i[4] ?? null, $i[0] === 'deliveries.index' ? $pendingNotices : 0) !!}
                @endforeach
            @endif
        @endforeach
        </nav>
    </aside>
    <div class="scrim" data-menu></div>
    <div class="page">
        <header class="topbar">
            <button type="button" id="menu" class="alt small" data-menu aria-controls="sidebar">@include('partials.icon', ['name' => 'menu']) <span class="label">Menú</span></button>
            <span class="spacer"></span>
            <div class="who">
                <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                <div><b>{{ $user->name }}</b><small>{{ $user->roleName() }}</small></div>
            </div>
            <a class="btn alt small" href="{{ route('password.edit') }}" title="Cambiar contraseña">@include('partials.icon', ['name' => 'key']) <span class="label">Contraseña</span></a>
            <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="alt small" title="Cerrar sesión">@include('partials.icon', ['name' => 'logout']) <span class="label">Salir</span></button></form>
        </header>
        <main>
            @if (session('ok')) <div class="flash ok" role="status"><div>{{ session('ok') }}</div><button type="button" class="close" aria-label="Cerrar">×</button></div> @endif
            @if ($errors->any()) <div class="flash bad" role="alert"><div><strong>Revise lo siguiente:</strong>@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div><button type="button" class="close" aria-label="Cerrar">×</button></div> @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
