<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sin acceso · Microlotes Coocentral</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}">
</head>
<body>
@php($message = $exception->getMessage())
<div class="login">
    <div class="box card empty-state">
        <h1>Sin acceso</h1>
        <p>{{ $message && $message !== 'This action is unauthorized.' ? $message : 'Su rol no tiene permiso para esta pantalla o acción. Si la necesita, pídasela al administrador.' }}</p>
        <div class="actions" style="justify-content:center">
            <a class="btn" href="{{ url('/') }}">Ir al inicio</a>
            @auth <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="alt">Salir</button></form> @endauth
        </div>
    </div>
</div>
</body>
</html>
