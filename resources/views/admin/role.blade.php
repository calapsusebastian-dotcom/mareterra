@extends('layout')
@section('title', $role->exists ? 'Editar rol' : 'Nuevo rol')
@section('content')
@php($selected = old('_token') ? (array) old('permissions') : \App\Models\Role::expand($role->permissions ?? []))
<div class="top"><h1>{{ $role->exists ? 'Editar rol: '.$role->name : 'Nuevo rol' }}</h1><a class="btn alt small" href="{{ route('roles.index') }}">← Volver</a></div>
<p class="lead">Marque <strong>Ver</strong> para que el módulo aparezca en el menú. Al marcar una acción, «Ver» se activa solo.</p>

<form method="post" action="{{ $role->exists ? route('roles.update', $role) : route('roles.store') }}">
    @csrf @if ($role->exists) @method('PUT') @endif
    <div class="card form-card">
        <label for="name" class="req">Nombre del rol</label>
        <input id="name" name="name" value="{{ old('name', $role->name) }}" maxlength="60" required class="block">
    </div>

    <div class="cols">
        @foreach (config('microlotes.modules') as $module)
            <fieldset class="card module">
                <legend class="sr">{{ $module['label'] }}</legend>
                <strong>{{ $module['label'] }}</strong>
                <div class="checks actions">
                    <label><input type="checkbox" name="permissions[]" value="{{ $module['view'] }}" data-view @checked(in_array($module['view'], $selected))> Ver</label>
                    @foreach ($module['actions'] as $ability => $label)
                        <label><input type="checkbox" name="permissions[]" value="{{ $ability }}" data-action @checked(in_array($ability, $selected))> {{ $label }}</label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>
    <p class="muted">Registrar análisis, retener lotes o reservar ventas también permite ver «Lotes y fichas», porque esas acciones se hacen en el lote. Usuarios, roles y configuración son exclusivos del Administrador.</p>
    <p class="actions"><button>Guardar rol</button><a class="btn alt" href="{{ route('roles.index') }}">Cancelar</a></p>
</form>
@endsection
