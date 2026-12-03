@extends('layout')
@section('title', $recipe)
@section('content')
@php
    $required = $producers->sum('required');
    $received = $producers->sum('received');
    $pct = $required > 0 ? $received / $required * 100 : null;
@endphp
<div class="top"><h1>{{ $recipe }}</h1><a class="btn alt small" href="{{ route('inventory', ['periodo' => $period?->id ?? 'todos']) }}">← Inventario</a></div>
<p class="lead">{{ $period?->name ?? 'Todos los periodos' }} · detalle por productor y por lote, en kg de café excelso.</p>

<div class="grid" style="margin-bottom:12px">
    <div class="card"><div class="muted">Requerido</div><div class="kpi">{{ n($required) }}</div></div>
    <div class="card"><div class="muted">Recibido</div><div class="kpi">{{ n($received) }}</div>@if ($pct !== null) <div class="muted">{{ n($pct, 1) }} %</div><div class="bar"><i style="width:{{ min(100, $pct) }}%"></i></div> @endif</div>
    <div class="card"><div class="muted">En bodega</div><div class="kpi">{{ n($producers->sum('stock')) }}</div></div>
    <div class="card"><div class="muted">Disponible sin asignar</div><div class="kpi">{{ n($producers->sum('available')) }}</div></div>
    <div class="card"><div class="muted">Falta por recibir</div><div class="kpi">{{ n(max(0, $required - $received)) }}</div></div>
</div>

<h2>Por productor ({{ $producers->count() }})</h2>
<div class="tw"><table>
    <tr><th>Productor</th><th>Fecha comprometida</th><th class="n">Requerido</th><th class="n">Recibido</th><th class="n">En bodega</th><th class="n">Disponible</th><th class="n">Falta</th><th>Avance</th></tr>
    @forelse ($producers as $p)
        @php($done = $p['required'] > 0 ? $p['received'] / $p['required'] * 100 : null)
        <tr><td>@can('productores.ver') <a href="{{ route('producers.show', $p['producer']) }}">{{ $p['producer']->name }}</a> @else {{ $p['producer']->name }} @endcan</td>
            <td>{{ $p['dates'] ?: ($p['required'] ? 'Sin fecha' : '—') }}</td><td class="n">{{ n($p['required']) }}</td><td class="n">{{ n($p['received']) }}</td><td class="n">{{ n($p['stock']) }}</td><td class="n">{{ n($p['available']) }}</td><td class="n"><strong>{{ n(max(0, $p['required'] - $p['received'])) }}</strong></td>
            <td>@if ($done === null) <span class="muted">Sin compromiso</span> @else <div class="muted">{{ n($done, 1) }} %</div><div class="bar"><i style="width:{{ min(100, $done) }}%"></i></div> @endif</td></tr>
    @empty
        <tr><td colspan="8" class="muted">Ningún productor tiene esta receta.</td></tr>
    @endforelse
</table></div>

<h2>Lotes ({{ $lots->count() }})</h2>
<div class="tw"><table>
    <tr><th>Lote</th><th>Productor</th><th>Estado</th><th>Ingreso</th><th class="n">Pergamino</th><th class="n">Factor</th><th class="n">SCA</th><th class="n">Exportable</th><th class="n">Disponible</th><th>Ubicación</th></tr>
    @forelse ($lots as $l)
        <tr><td>@can('lotes.ver') <a href="{{ route('lots.show', $l) }}">{{ $l->code }}</a> @else {{ $l->code }} @endcan</td><td>{{ $l->producer->name }}</td>
            <td><span class="tag st-{{ $l->status }}">{{ config('microlotes.lot_statuses.'.$l->status) }}</span></td><td>{{ $l->received_at?->format('d/m/Y') ?? 'Pendiente' }}</td>
            <td class="n">{{ n($l->parchment_kg) }}</td><td class="n">{{ n($l->factor(), 2) }}</td><td class="n">{{ n($l->score(), 2) }}</td><td class="n">{{ n($l->exportableKg()) }}</td><td class="n">{{ n($l->availableKg()) }}</td><td>{{ $l->location ?? '—' }}</td></tr>
    @empty
        <tr><td colspan="10" class="muted">Todavía no hay lotes de esta receta.</td></tr>
    @endforelse
</table></div>
@endsection
