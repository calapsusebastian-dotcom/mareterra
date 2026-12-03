@extends('layout')
@section('title', 'Compromisos')
@section('content')
<div class="top"><h1>Compromisos de entrega</h1>
    <div class="actions"><a class="btn alt" href="{{ route('periods.index') }}">Periodos</a> <a class="btn alt" href="{{ route('reports', 'proyeccion') }}">Proyección mensual</a>
    @can('commitments') <a class="btn" href="{{ route('commitments.create') }}">+ Nuevo compromiso</a> @endcan</div>
</div>
<form class="filters">
    <select name="periodo" aria-label="Periodo">@foreach ($periods as $id => $name)<option value="{{ $id }}" @selected($period?->id === $id)>{{ $name }}</option>@endforeach<option value="todos" @selected(! $period)>Todos los periodos</option></select>
    <select name="producer_id"><option value="">Todos los productores</option>@foreach ($producers as $id => $name)<option value="{{ $id }}" @selected(request('producer_id') == $id)>{{ $name }}</option>@endforeach</select>
    <select name="process"><option value="">Todos los procesos</option>@foreach (config('microlotes.processes') as $k => $v)<option value="{{ $k }}" @selected(request('process') === $k)>{{ $v }}</option>@endforeach</select>
    <select name="status"><option value="">Todos los estados</option>@foreach (['vigente', 'cumplido', 'cancelado'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
    <div><label>Mes</label><input type="month" name="month" value="{{ request('month') }}"></div>
    <button>Filtrar</button>
</form>
<p class="muted">{{ $commitments->count() }} compromisos · {{ n($commitments->where('status', '!=', 'cancelado')->sum('kg')) }} kg de excelso comprometidos.</p>
<div class="tw"><table>
    <tr><th>Fecha</th><th>Productor</th><th>Proceso / receta</th><th>Variedad / genética</th><th>Cliente</th><th class="n">Kg</th><th class="n">Entregado</th><th>Avance</th><th>Estado</th><th></th></tr>
    @forelse ($commitments as $c)
        <tr><td>{{ $c->due_date?->format('d/m/Y') ?? 'Sin fecha' }}<div class="muted">{{ $c->period?->name }}</div></td><td><a href="{{ route('producers.show', $c->producer_id) }}">{{ $c->producer->name }}</a></td><td>{{ config("microlotes.processes.$c->process") }}<div class="muted">{{ $c->recipe }}</div></td><td>{{ $c->variety?->name ?? $c->genetics ?? '—' }}</td><td>{{ $c->customer?->name ?? '—' }}</td>
            <td class="n">{{ n($c->kg) }}</td><td class="n">{{ n($c->deliveredKg()) }}</td><td><div class="bar"><i style="width:{{ min(100, $c->compliance()) }}%"></i></div></td>
            <td><span class="tag {{ $c->isOverdue() ? 'bad' : '' }}">{{ $c->isOverdue() ? 'Atrasado' : ucfirst($c->status) }}</span></td>
            <td class="actions">@can('commitments') <a href="{{ route('commitments.edit', $c) }}">Editar</a> @endcan @can('lots') @if ($c->status === 'vigente') <a href="{{ route('lots.create', ['producer_id' => $c->producer_id, 'commitment_id' => $c->id]) }}">+ Lote</a> @endif @endcan</td></tr>
    @empty
        <tr><td colspan="10" class="muted">No hay compromisos.</td></tr>
    @endforelse
</table></div>
@endsection
