@extends('layout')
@section('title', 'Clientes')
@section('content')
<div class="top"><h1>Clientes</h1>@can('customers') <a class="btn" href="{{ route('customers.create') }}">+ Nuevo cliente</a> @endcan</div>
<div class="tw"><table>
    <tr><th>Cliente</th><th>Tipo</th><th>País</th><th class="n">SCA mín.</th><th>Procesos</th><th class="n">Comprometido por productores (kg)</th><th class="n">Reservado</th><th class="n">Vendido</th></tr>
    @forelse ($customers as $c)
        <tr><td><a href="{{ route('customers.show', $c) }}">{{ $c->name }}</a></td><td>{{ ucfirst($c->type) }}</td><td>{{ $c->country ?? '—' }}</td><td class="n">{{ n($c->min_score, 2) }}</td><td>{{ implode(', ', $c->processes ?? []) ?: 'Todos' }}</td><td class="n">{{ n($c->commitments->where('status', '!=', 'cancelado')->sum('kg')) }}</td><td class="n">{{ n($c->allocations->where('status', 'reservado')->sum('kg')) }}</td><td class="n">{{ n($c->allocations->whereIn('status', ['vendido', 'despachado'])->sum('kg')) }}</td></tr>
    @empty
        <tr><td colspan="8" class="muted">No hay clientes.</td></tr>
    @endforelse
</table></div>
@endsection
