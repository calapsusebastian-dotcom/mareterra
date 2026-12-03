@extends('layout')
@section('title', $customer->name)
@section('content')
@php($active = $customer->commitments->where('status', '!=', 'cancelado'))
<div class="top"><h1>{{ $customer->name }}</h1>@can('customers') <a class="btn alt" href="{{ route('customers.edit', $customer) }}">Editar requisitos</a> @endcan</div>
<div class="cols">
    <div class="card"><dl>
        <dt>Tipo</dt><dd>{{ ucfirst($customer->type) }} {{ $customer->country }}</dd>
        <dt>Contacto</dt><dd>{{ collect([$customer->contact, $customer->email, $customer->phone])->filter()->implode(' · ') ?: '—' }}</dd>
        <dt>SCA mínimo</dt><dd>{{ n($customer->min_score, 2) }}</dd>
        <dt>Procesos</dt><dd>{{ implode(', ', $customer->processes ?? []) ?: 'Sin restricción' }}</dd>
        <dt>Genéticas</dt><dd>{{ implode(', ', $customer->genetics ?? []) ?: 'Sin restricción' }}</dd>
        <dt>Factor máximo</dt><dd>{{ n($customer->max_factor, 2) }}</dd>
        <dt>Humedad</dt><dd>{{ n($customer->min_humidity, 1) }} – {{ n($customer->max_humidity, 1) }}</dd>
        <dt>Notas buscadas</dt><dd>{{ $customer->profile_keywords ?? '—' }}</dd>
        <dt>Especificaciones</dt><dd style="white-space:pre-line">{{ $customer->specifications ?? '—' }}</dd>
    </dl></div>
    <div class="grid">
        <div class="card"><div class="muted">Comprometido por productores</div><div class="kpi">{{ n($active->sum('kg')) }} kg</div></div>
        <div class="card"><div class="muted">Entregado contra compromisos</div><div class="kpi">{{ n($active->sum(fn ($c) => $c->deliveredKg())) }} kg</div></div>
        <div class="card"><div class="muted">Reservado</div><div class="kpi">{{ n($customer->allocations->where('status', 'reservado')->sum('kg')) }} kg</div></div>
        <div class="card"><div class="muted">Vendido / despachado</div><div class="kpi">{{ n($customer->allocations->whereIn('status', ['vendido', 'despachado'])->sum('kg')) }} kg</div></div>
    </div>
</div>

<h2>Lotes disponibles frente a sus requisitos</h2>
<div class="tw"><table>
    <tr><th>Lote</th><th>Productor</th><th>Proceso</th><th class="n">SCA</th><th class="n">Disponible</th><th>Cumplimiento</th><th>No cumple en</th></tr>
    @forelse ($candidates as $c)
        <tr><td><a href="{{ route('lots.show', $c['lot']) }}">{{ $c['lot']->code }}</a></td><td>{{ $c['lot']->producer->name }}</td><td>{{ config('microlotes.processes.'.$c['lot']->process, '—') }}</td><td class="n">{{ n($c['lot']->score(), 2) }}</td><td class="n">{{ n($c['lot']->availableKg(), 1) }}</td>
            <td><span class="tag {{ $c['met'] === count($c['rows']) ? 'ok' : 'warn' }}">{{ count($c['rows']) ? $c['met'].' de '.count($c['rows']) : 'Sin requisitos' }}</span></td><td>{{ collect($c['rows'])->where('ok', false)->pluck('name')->implode(', ') ?: '—' }}</td></tr>
    @empty
        <tr><td colspan="7" class="muted">No hay café disponible.</td></tr>
    @endforelse
</table></div>

<h2>Lotes asignados</h2>
<div class="tw"><table>
    <tr><th>Lote</th><th>Productor</th><th class="n">Kg</th><th>Estado</th><th>Reserva</th><th>Despacho</th></tr>
    @forelse ($customer->allocations as $a)
        <tr><td><a href="{{ route('lots.show', $a->lot) }}">{{ $a->lot->code }}</a></td><td>{{ $a->lot->producer->name }}</td><td class="n">{{ n($a->kg, 1) }}</td><td>{{ ucfirst($a->status) }}</td><td>{{ $a->reserved_at->format('d/m/Y') }}</td><td>{{ $a->dispatched_at?->format('d/m/Y') ?? '—' }}</td></tr>
    @empty
        <tr><td colspan="6" class="muted">Sin asignaciones.</td></tr>
    @endforelse
</table></div>
@endsection
