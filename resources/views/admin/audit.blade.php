@extends('layout')
@section('title', 'Historial de cambios')
@section('content')
<div class="top"><h1>Historial de cambios y operaciones</h1></div>
<form class="filters">
    <select name="model"><option value="">Todo</option>@foreach ($models as $m)<option value="{{ $m }}" @selected(request('model') === $m)>{{ $m }}</option>@endforeach</select>
    <input name="model_id" value="{{ request('model_id') }}" placeholder="ID del registro"><button>Filtrar</button>
</form>
<div class="tw"><table>
    <tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Registro</th><th>Detalle</th></tr>
    @forelse ($logs as $l)
        <tr><td>{{ $l->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $l->user?->name ?? 'Sistema / API' }}</td><td>{{ ['created' => 'Creó', 'updated' => 'Modificó', 'deleted' => 'Eliminó'][$l->action] ?? $l->action }}</td><td>{{ $l->model }} #{{ $l->model_id }}</td>
            <td><details><summary>Ver</summary><pre style="white-space:pre-wrap;max-width:560px">{{ json_encode($l->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
    @empty
        <tr><td colspan="5" class="muted">Sin registros.</td></tr>
    @endforelse
</table></div>
{{ $logs->links() }}
@endsection
