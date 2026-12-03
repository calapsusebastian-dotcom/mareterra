@extends('layout')
@section('title', 'Lotes')
@section('content')
<div class="top"><h1>Lotes</h1>
    <div class="actions"><a class="btn alt" href="{{ route('reports', ['report' => 'inventario', 'excel' => 1]) }}">Excel</a>
    @can('lots') <a class="btn" href="{{ route('lots.create') }}">+ Registrar lote</a> @endcan</div>
</div>
<form class="filters">
    <input name="q" value="{{ request('q') }}" placeholder="Código de lote">
    @foreach ([
        'producer_id' => ['Productor', $producers], 'process' => ['Proceso', config('microlotes.processes')], 'genetics' => ['Genética', config('microlotes.genetics')],
        'status' => ['Estado', config('microlotes.lot_statuses')], 'customer_id' => ['Cliente', $customers],
    ] as $name => [$label, $options])
        <select name="{{ $name }}"><option value="">{{ $label }}: todos</option>@foreach ($options as $k => $v)<option value="{{ $k }}" @selected((string) request($name) === (string) $k)>{{ $v }}</option>@endforeach</select>
    @endforeach
    <input type="number" step="any" name="min_score" value="{{ request('min_score') }}" placeholder="Puntaje mínimo" style="width:140px">
    <input type="number" step="any" name="min_kg" value="{{ request('min_kg') }}" placeholder="Kg disponibles mín." style="width:160px">
    <button>Filtrar</button> <a href="{{ route('lots.index') }}">Limpiar</a>
</form>
<div class="tw"><table>
    <tr><th>Código</th><th>Productor</th><th>Proceso</th><th>Variedad</th><th class="n">SCA</th><th class="n">Factor</th><th class="n">Pergamino</th><th class="n">Exportable</th><th class="n">Disponible</th><th>Estado</th><th>Ficha</th></tr>
    @forelse ($lots as $l)
        @php($sem = $l->semaphore())
        <tr><td><span class="dot {{ $sem[0] ?? 'gris' }}" title="{{ implode(' · ', $sem[1] ?? []) }}"></span><a href="{{ route('lots.show', $l) }}">{{ $l->code }}</a></td><td>{{ $l->producer->name }}</td><td>{{ config('microlotes.processes.'.$l->process, '—') }}</td><td>{{ $l->variety ? $l->variety->name.' ('.$l->genetics().')' : '—' }}</td>
            <td class="n">{{ n($l->score(), 2) }}</td><td class="n">{{ n($l->factor(), 2) }}</td><td class="n">{{ n($l->parchment_kg) }}</td><td class="n">{{ n($l->exportableKg()) }}</td><td class="n">{{ n($l->availableKg()) }}</td>
            <td><span class="tag st-{{ $l->status }}">{{ config('microlotes.lot_statuses.'.$l->status) }}</span></td><td>{!! $l->missingSheet() ? '<span class="tag warn">Incompleta</span>' : '<span class="tag ok">Completa</span>' !!}</td></tr>
    @empty
        <tr><td colspan="11" class="muted">No hay lotes con esos filtros.</td></tr>
    @endforelse
</table></div>
@endsection
