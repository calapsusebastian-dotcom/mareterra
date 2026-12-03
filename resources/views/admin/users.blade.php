@extends('layout')
@section('title', 'Usuarios')
@section('content')
<div class="top"><h1>Usuarios y perfiles</h1>
    <div class="actions"><a class="btn alt" href="{{ route('roles.index') }}">Roles y permisos</a><a class="btn" href="{{ route('users.create') }}">+ Nuevo usuario</a></div>
</div>
<div class="tw"><table>
    <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Ubicación</th><th>Estado</th><th></th></tr>
    @foreach ($users as $u)
        <tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->roleName() }}</td><td>{{ $u->purchasePoint?->name ?? '—' }}</td><td><span class="tag {{ $u->active ? 'ok' : 'bad' }}">{{ $u->active ? 'Activo' : 'Inactivo' }}</span></td><td><a href="{{ route('users.edit', $u) }}">Editar</a></td></tr>
    @endforeach
</table></div>
@endsection