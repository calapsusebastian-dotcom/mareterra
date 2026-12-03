<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#12231d">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>Ingresar · Microlotes Coocentral</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}?v={{ filemtime(public_path('app.css')) }}">
    <script src="{{ asset('app.js') }}?v={{ filemtime(public_path('app.js')) }}" defer></script>
</head>
<body class="lg-body">
@include('partials.ship-sprite')
<div class="lg">
    <section class="lg-art">
        <div class="lg-brand">@include('partials.logo')<div><b>Coocentral</b><small>Programa de Microlotes</small></div></div>
        <div class="lg-copy">
            <h2>Café microlote, de la finca al cliente</h2>
            <p>Productores, calidad, inventario, compras y embarques en un solo lugar, con trazabilidad de cada lote.</p>
            <ol class="lg-steps">
                <li><span>@include('partials.icon', ['name' => 'truck'])</span><div><b>El caficultor anuncia su entrega</b><small>Elige la ubicación y diligencia la ficha técnica.</small></div></li>
                <li><span>@include('partials.icon', ['name' => 'check'])</span><div><b>El fiel confirma el ingreso</b><small>Pesa y recibe el café en su ubicación.</small></div></li>
                <li><span>@include('partials.icon', ['name' => 'cup'])</span><div><b>Calidad analiza y cata cada lote</b><small>Análisis físico y certificado de catación.</small></div></li>
                <li><span>@include('partials.icon', ['name' => 'receipt'])</span><div><b>Compra, venta y embarque</b><small>Del acopio a la salida del barco.</small></div></li>
            </ol>
        </div>
        <div class="lgn-sea" aria-hidden="true"><i class="wave w1"></i><i class="wave w2"></i><svg class="lgn-ship"><use href="#i-ship"/></svg></div>
    </section>

    <main class="lg-panel">
        <div class="lg-card">
            <div class="lg-mark">@include('partials.logo')</div>
            <h1>Bienvenido</h1>
            <p class="lg-sub">Ingrese con su correo de Coocentral. Los caficultores también pueden usar su cédula.</p>
            @if ($errors->any())
                <div class="lg-error" role="alert">@include('partials.icon', ['name' => 'alert'])<span>{{ $errors->first() }}</span></div>
            @endif
            <form method="post" action="{{ route('login') }}" data-loading>
                @csrf
                <label for="email">Correo o cédula</label>
                <div class="lg-field">@include('partials.icon', ['name' => 'users'])<input id="email" type="text" name="email" value="{{ old('email') }}" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="255" required autofocus placeholder="nombre@correo.com o 1234567890"></div>
                <label for="password">Contraseña</label>
                <div class="lg-field">@include('partials.icon', ['name' => 'key'])<input id="password" type="password" name="password" autocomplete="current-password" required placeholder="Su contraseña"><button type="button" class="lg-eye" data-reveal="password" aria-label="Mostrar u ocultar la contraseña">Ver</button></div>
                <div class="lg-caps" data-caps hidden>@include('partials.icon', ['name' => 'alert']) Tiene activado el bloqueo de mayúsculas.</div>
                <label class="lg-check"><input type="checkbox" name="remember" value="1"> Recordarme en este equipo</label>
                <button class="lg-submit">Ingresar <span aria-hidden="true">→</span></button>
            </form>
            <p class="lg-help">¿Olvidó su contraseña? Pídale al administrador que le asigne una nueva.</p>
        </div>
        <p class="lg-foot">Coocentral · Programa de Microlotes · La sesión se cierra sola tras 2 horas sin actividad.</p>
    </main>
</div>
</body>
</html>
