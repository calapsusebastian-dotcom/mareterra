@extends('layout')
@section('title', $producer->name)
@section('content')
<div class="top"><h1>{{ $producer->name }}</h1>
    <div class="actions">
        @can('producers')
            <a class="btn alt" href="{{ route('producers.edit', $producer) }}">Editar / vincular</a>
            <a class="btn alt" href="{{ route('farms.create', $producer) }}">+ Finca</a>
        @endcan
        @can('commitments')
            @if ($producer->status === 'vinculado') <a class="btn alt" href="{{ route('commitments.create', ['producer_id' => $producer->id]) }}">+ Compromiso</a> @endif
        @endcan
        @can('lots') <a class="btn" href="{{ route('lots.create', ['producer_id' => $producer->id]) }}">+ Lote</a> @endcan
    </div>
</div>
<div class="card"><dl>
    <dt>Estado</dt><dd>{{ ucfirst($producer->status) }} @if ($producer->joined_at) desde {{ $producer->joined_at->format('d/m/Y') }} @endif</dd>
    <dt>Cédula / NIT</dt><dd>{{ $producer->document ?? '—' }}</dd>
    <dt>Contacto</dt><dd>{{ collect([$producer->phone, $producer->email])->filter()->implode(' · ') ?: '—' }}</dd>
    <dt>Ubicación</dt><dd>{{ collect([$producer->village, $producer->municipality])->filter()->implode(', ') ?: '—' }}</dd>
    <dt>Vinculaciones</dt><dd>{{ $producer->is_associate ? 'Asociado Coocentral' : 'No asociado' }} @if ($producer->is_mtcp) · Miembro MTCP @endif</dd>
    @if ($producer->notes) <dt>Observaciones</dt><dd>{{ $producer->notes }}</dd> @endif
</dl></div>

<h2>Fincas</h2>
<div class="tw"><table>
    <tr><th>Finca</th><th>Vereda / municipio</th><th class="n">Altitud</th><th class="n">Área (ha)</th><th>Variedades</th><th class="n">Producción anual (kg)</th><th></th></tr>
    @forelse ($producer->farms as $f)
        <tr><td>{{ $f->name }}</td><td>{{ collect([$f->village, $f->municipality])->filter()->implode(', ') }}</td><td class="n">{{ n($f->altitude) }}</td><td class="n">{{ n($f->coffee_area, 2) }}</td><td>{{ $f->varieties }}</td><td class="n">{{ n($f->annual_production_kg) }}</td>
            <td>@can('producers') <a href="{{ route('farms.edit', $f) }}">Editar</a> @endcan</td></tr>
    @empty
        <tr><td colspan="7" class="muted">Sin fincas registradas.</td></tr>
    @endforelse
</table></div>

<h2>Compromisos de entrega</h2>
<div class="tw"><table>
    <tr><th>Fecha</th><th>Proceso / receta</th><th>Variedad</th><th class="n">Comprometido (kg)</th><th class="n">Entregado (kg)</th><th class="n">Cumplimiento</th><th>Estado</th><th></th></tr>
    @forelse ($producer->commitments->sortBy('due_date') as $c)
        <tr><td>{{ $c->due_date?->format('d/m/Y') ?? 'Sin fecha' }}</td><td>{{ config("microlotes.processes.$c->process") }} {{ $c->recipe }}</td><td>{{ $c->variety?->name ?? $c->genetics }}</td><td class="n">{{ n($c->kg) }}</td><td class="n">{{ n($c->deliveredKg()) }}</td><td class="n">{{ n($c->compliance()) }} %</td>
            <td><span class="tag {{ $c->isOverdue() ? 'bad' : '' }}">{{ $c->isOverdue() ? 'Atrasado' : ucfirst($c->status) }}</span></td><td>@can('commitments') <a href="{{ route('commitments.edit', $c) }}">Editar</a> @endcan</td></tr>
    @empty
        <tr><td colspan="8" class="muted">Sin compromisos.</td></tr>
    @endforelse
</table></div>

<h2>Lotes</h2>
<div class="tw"><table>
    <tr><th>Código</th><th>Proceso</th><th>Variedad</th><th class="n">Puntaje</th><th class="n">Factor</th><th class="n">Pergamino (kg)</th><th>Estado</th></tr>
    @forelse ($producer->lots as $l)
        <tr><td><a href="{{ route('lots.show', $l) }}">{{ $l->code }}</a></td><td>{{ config('microlotes.processes.'.$l->process, '—') }}</td><td>{{ $l->variety?->name ?? '—' }}</td><td class="n">{{ n($l->score(), 2) }}</td><td class="n">{{ n($l->factor(), 2) }}</td><td class="n">{{ n($l->parchment_kg) }}</td><td>{{ config('microlotes.lot_statuses.'.$l->status) }}</td></tr>
    @empty
        <tr><td colspan="7" class="muted">Sin lotes.</td></tr>
    @endforelse
</table></div>
@endsection
