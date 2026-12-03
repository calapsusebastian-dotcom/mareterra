@extends('layout')
@section('title', 'Roles y permisos')
@section('content')
<div class="top"><h1>Roles y permisos</h1>
    <div class="actions"><a class="btn alt" href="{{ route('users.index') }}">Usuarios</a><a class="btn" href="{{ route('roles.create') }}">@include('partials.icon', ['name' => 'plus']) Nuevo rol</a></div>
</div>
<p class="lead">Cada rol define qué módulos ve una persona y qué puede hacer en ellos. Después se asigna en <a href="{{ route('users.index') }}">Usuarios y perfiles</a>.</p>

<div class="cols">
    @foreach ($roles as $role)
        <div class="card">
            <div class="top">
                <div><strong>{{ $role->name }}</strong><div class="muted">{{ $role->users_count }} {{ $role->users_count === 1 ? 'usuario' : 'usuarios' }}</div></div>
                <div class="actions">
                    @if (in_array($role->key, \App\Models\Role::FIXED))
                        <span class="tag">Fijo</span>
                    @else
                        <a class="btn alt small" href="{{ route('roles.edit', $role) }}">Editar permisos</a>
                        @unless (array_key_exists($role->key, config('microlotes.default_roles')))
                            <form method="post" action="{{ route('roles.destroy', $role) }}" class="inline" onsubmit="return confirm('¿Eliminar este rol?')">@csrf @method('DELETE')<button class="danger small">Eliminar</button></form>
                        @endunless
                    @endif
                </div>
            </div>
            @if ($role->key === 'admin')
                <p class="muted">Acceso total, incluidos usuarios, roles y configuración.</p>
            @elseif ($role->key === 'caficultor')
                <p class="muted">Solo «Mis entregas»: anuncia y consulta el café de su propio productor.</p>
            @else
                <dl>
                    @forelse ($role->summary() as $module => $actions)
                        <dt>{{ $module }}</dt><dd>@forelse ($actions as $a)<span class="tag ok">{{ $a }}</span> @empty <span class="tag">Solo ver</span> @endforelse</dd>
                    @empty
                        <dt class="muted">Sin módulos asignados.</dt><dd></dd>
                    @endforelse
                </dl>
            @endif
        </div>
    @endforeach
</div>
@endsection
