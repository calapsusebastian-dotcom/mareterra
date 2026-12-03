@extends('layout')
@section('title', 'Inventario')
@section('content')
<div class="top"><h1>Inventario y semáforo de conservación</h1><a class="btn alt" href="{{ route('reports', ['report' => 'inventario', 'excel' => 1]) }}">Excel</a></div>
<h2 style="margin-top:0">Stock frente a lo requerido <span class="muted">· kg de excelso, todos los productores</span></h2>
@php($required = $recipes->sum('required'))
@if ($periods->isNotEmpty())
    <form class="filters" action="{{ route('inventory') }}">
        <div><label for="periodo">Periodo</label><select name="periodo" id="periodo" onchange="this.form.submit()">@foreach ($periods as $id => $name)<option value="{{ $id }}" @selected($period?->id === $id)>{{ $name }}</option>@endforeach<option value="todos" @selected(! $period)>Todos los periodos</option></select></div>
        <noscript><button>Ver</button></noscript>
        @if ($period) <span class="muted">{{ $period->starts_at->format('d/m/Y') }} a {{ $period->ends_at->format('d/m/Y') }}. Solo cuenta el café de este periodo.</span> @endif
        @can('compromisos.ver') <a href="{{ route('periods.index') }}">Administrar periodos</a> @endcan
    </form>
@endif
<div class="grid" style="margin-bottom:12px">
    <div class="card"><div class="muted">Requerido</div><div class="kpi">{{ n($required) }}</div></div>
    <div class="card"><div class="muted">Recibido</div><div class="kpi">{{ n($recipes->sum('received')) }}</div></div>
    <div class="card"><div class="muted">En bodega</div><div class="kpi">{{ n($recipes->sum('stock')) }}</div></div>
    <div class="card"><div class="muted">Disponible sin asignar</div><div class="kpi">{{ n($recipes->sum('available')) }}</div></div>
    <div class="card"><div class="muted">Falta por recibir</div><div class="kpi">{{ n($recipes->sum('missing')) }}</div></div>
</div>
<div class="tw"><table>
    <tr><th>Receta</th><th class="n">Productores</th><th class="n">Requerido</th><th class="n">Recibido</th><th class="n">En bodega</th><th class="n">Disponible</th><th class="n">Falta</th><th>Avance</th></tr>
    @forelse ($recipes as $r)
        @php($pct = $r['required'] > 0 ? $r['received'] / $r['required'] * 100 : null)
        <tr><td><a href="{{ route('inventory.recipe', ['receta' => $r['recipe'], 'periodo' => $period?->id ?? 'todos']) }}"><strong>{{ $r['recipe'] }}</strong></a> @if ($r['unanalyzed']) <div class="muted">+ {{ n($r['unanalyzed']) }} kg de pergamino sin análisis físico</div> @endif</td>
            <td class="n">{{ $r['producers'] ?: '—' }}</td><td class="n">{{ n($r['required']) }}</td><td class="n">{{ n($r['received']) }}</td><td class="n">{{ n($r['stock']) }}</td><td class="n">{{ n($r['available']) }}</td><td class="n"><strong>{{ n($r['missing']) }}</strong></td>
            <td>@if ($pct === null) <span class="muted">Sin requerimiento</span> @else <div class="muted">{{ n($pct, 1) }} %</div><div class="bar"><i style="width:{{ min(100, $pct) }}%"></i></div> @endif</td></tr>
    @empty
        <tr><td colspan="8" class="muted">No hay compromisos ni café recibido.</td></tr>
    @endforelse
    @if ($recipes->isNotEmpty())
        <tr><td><strong>Total</strong></td><td></td><td class="n"><strong>{{ n($required) }}</strong></td><td class="n"><strong>{{ n($recipes->sum('received')) }}</strong></td><td class="n"><strong>{{ n($recipes->sum('stock')) }}</strong></td><td class="n"><strong>{{ n($recipes->sum('available')) }}</strong></td><td class="n"><strong>{{ n($recipes->sum('missing')) }}</strong></td>
            <td><strong>{{ $required > 0 ? n($recipes->sum('received') / $required * 100, 1).' %' : '—' }}</strong></td></tr>
    @endif
</table></div>

<h2>Inventario por ubicación <span class="muted">· café en bodega sin despachar, kg de excelso</span></h2>
@php($summary = $locations['summary'])
<div class="tw"><table>
    <tr><th>Ubicación</th><th class="n">Lotes</th><th class="n">Exportable</th><th class="n">En bodega</th><th class="n">Disponible</th><th class="n">Reservado</th><th class="n">Vendido</th><th>Semáforo</th></tr>
    @forelse ($summary as $id => $s)
        <tr @if ((string) $place === (string) $id) style="background:#e6f1ec" @endif><td><a href="{{ route('inventory', ['ubicacion' => $id] + request()->only('periodo')) }}"><strong>{{ $s['name'] }}</strong></a> @if ($s['unanalyzed']) <div class="muted">+ {{ n($s['unanalyzed']) }} kg de pergamino sin análisis físico</div> @endif</td>
            <td class="n">{{ $s['lots'] }}</td><td class="n">{{ n($s['exportable']) }}</td><td class="n"><strong>{{ n($s['stock']) }}</strong></td><td class="n">{{ n($s['available']) }}</td><td class="n">{{ n($s['reserved']) }}</td><td class="n">{{ n($s['sold']) }}</td>
            <td><span class="dot rojo"></span>{{ $s['rojo'] }} <span class="dot amarillo"></span>{{ $s['amarillo'] }} <span class="dot verde"></span>{{ $s['verde'] }}</td></tr>
    @empty
        <tr><td colspan="8" class="muted">No hay café en bodega.</td></tr>
    @endforelse
    @if (count($summary) > 1)
        <tr><td><strong>Total</strong></td><td class="n">{{ collect($summary)->sum('lots') }}</td><td class="n">{{ n(collect($summary)->sum('exportable')) }}</td><td class="n"><strong>{{ n(collect($summary)->sum('stock')) }}</strong></td><td class="n">{{ n(collect($summary)->sum('available')) }}</td><td class="n">{{ n(collect($summary)->sum('reserved')) }}</td><td class="n">{{ n(collect($summary)->sum('sold')) }}</td><td></td></tr>
    @endif
</table></div>
@if ($locations['matrix'])
    <h3 style="margin-bottom:6px">Café en bodega por receta y ubicación</h3>
    <div class="tw"><table>
        <tr><th>Receta</th>@foreach ($summary as $s)<th class="n">{{ $s['name'] }}</th>@endforeach<th class="n">Total</th></tr>
        @foreach ($locations['matrix'] as $m)
            <tr><td>{{ $m['name'] }}</td>@foreach ($summary as $id => $s)<td class="n">{{ n($m['places'][$id] ?? 0) ?: '—' }}</td>@endforeach<td class="n"><strong>{{ n(array_sum($m['places'])) }}</strong></td></tr>
        @endforeach
    </table></div>
@endif

<h2>Semáforo de conservación @if ($place) <span class="muted">· {{ $summary[$place]['name'] ?? 'ubicación sin café' }}</span> <a class="btn alt small" href="{{ route('inventory', request()->only('periodo')) }}">Ver todas las ubicaciones</a> @endif</h2>
<div class="grid" style="margin-bottom:12px">
    @foreach (['rojo' => 'Atención inmediata', 'amarillo' => 'Preventivo', 'verde' => 'En buen estado'] as $color => $label)
        <a @class(['card', 'stat', $color, 'active' => request('color') === $color]) href="{{ route('inventory', ['color' => $color] + request()->only('ubicacion', 'periodo')) }}"><div class="muted"><span class="dot {{ $color }}"></span>{{ $label }}</div><div class="kpi">{{ $counts[$color] ?? 0 }}</div></a>
    @endforeach
    <a @class(['card', 'active' => ! request('color')]) href="{{ route('inventory', request()->only('ubicacion', 'periodo')) }}"><div class="muted">Todos en bodega</div><div class="kpi">{{ $counts->sum() }}</div></a>
</div>
<p class="muted">Verde hasta {{ n($settings['green_days']) }} días · amarillo hasta {{ n($settings['yellow_days']) }} · rojo después. Rojo también si la humedad sale de {{ n($settings['min_humidity'], 1) }}–{{ n($settings['max_humidity'], 1) }} % o el lote está retenido; amarillo si falta análisis o tiene más de {{ n($settings['reanalysis_days']) }} días.</p>
<div class="tw"><table>
    <tr><th>Lote</th><th>Productor</th><th>Ingreso</th><th class="n">Días</th><th class="n">Exportable</th><th class="n">Disponible</th><th class="n">Reservado</th><th class="n">Vendido</th><th>Ubicación de compra</th><th>Ubicación en bodega</th><th>Estado</th><th>Motivos</th></tr>
    @forelse ($rows as $r)
        @php($l = $r['lot'])
        <tr><td><span class="dot {{ $r['sem'][0] }}"></span><a href="{{ route('lots.show', $l) }}">{{ $l->code }}</a></td><td>{{ $l->producer->name }}</td><td>{{ ($l->stored_at ?? $l->received_at)->format('d/m/Y') }}</td><td class="n">{{ $l->storageDays() }}</td><td class="n">{{ n($l->exportableKg()) }}</td><td class="n">{{ n($l->availableKg()) }}</td><td class="n">{{ n($l->committedKg('reservado')) }}</td><td class="n">{{ n($l->committedKg('vendido')) }}</td><td>{{ $l->purchasePoint?->name ?? '—' }}</td><td>{{ $l->location ?? '—' }}</td><td>{{ config('microlotes.lot_statuses.'.$l->status) }}</td><td>{{ implode(' · ', $r['sem'][1]) ?: '—' }}</td></tr>
    @empty
        <tr><td colspan="12" class="muted">No hay lotes.</td></tr>
    @endforelse
</table></div>
@endsection
