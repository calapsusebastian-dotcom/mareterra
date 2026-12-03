@extends('layout')
@section('title', 'Asignaciones y ventas')
@section('content')
<div class="top"><h1>Asignaciones, reservas y ventas</h1><a class="btn alt" href="{{ route('reports', ['report' => 'ventas', 'excel' => 1]) }}">Excel</a></div>
<p class="muted">Para reservar café abra el lote y use «Asignación comercial».</p>
<form class="filters"><select name="status" onchange="this.form.submit()"><option value="">Todos los estados</option>@foreach (['reservado', 'vendido', 'despachado', 'anulado'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></form>
<div class="tw"><table>
    <tr><th>Cliente</th><th>Lote</th><th class="n">Kg</th><th class="n">Cnt/lb</th><th class="n">Ingreso COP</th><th>Estado</th><th>Acciones</th></tr>
    @forelse ($allocations as $a)
        <tr><td>{{ $a->customer->name }}</td><td><a href="{{ route('lots.show', $a->lot) }}">{{ $a->lot->code }}</a><div class="muted">{{ $a->lot->producer->name }}</div></td><td class="n">{{ n($a->kg, 1) }}</td><td class="n">{{ n($a->sale_clb, 2) }}</td><td class="n">{{ n($a->revenue()) }}</td><td><span class="tag">{{ ucfirst($a->status) }}</span></td>
            <td>@if ($a->status === 'anulado' && $a->lot->availableKg() > 0 && ! in_array($a->lot->status, config('microlotes.manual_statuses')))
                    <div class="muted">{{ n($a->lot->availableKg(), 1) }} kg disponibles en el lote</div>
                    @can('sales') @can('lotes.ver') <a class="btn small" href="{{ route('lots.show', $a->lot) }}#comercial">Asignar de nuevo</a> @endcan @endcan
                @elseif ($a->status === 'anulado')
                    <span class="muted">{{ $a->lot->status === 'anulado' ? 'El lote fue anulado' : ($a->lot->availableKg() > 0 ? 'El lote está '.$a->lot->status : 'Sin kilos disponibles') }}</span>
                @endif
                @can('sales')
                @if ($a->status === 'reservado')
                    <form method="post" action="{{ route('allocations.update', $a) }}" class="inline">@csrf @method('PUT')<input type="hidden" name="status" value="vendido">
                        <input type="number" step="0.01" name="sale_clb" value="{{ $a->sale_clb }}" placeholder="Cnt/lb" required style="width:90px"><input type="number" step="0.01" name="trm" value="{{ $trm ?? $a->trm }}" placeholder="TRM" required style="width:100px"><button class="small">Confirmar venta</button></form>
                @elseif ($a->status === 'vendido')
                    <form method="post" action="{{ route('allocations.update', $a) }}" class="inline">@csrf @method('PUT')<input type="hidden" name="status" value="despachado"><input type="date" name="dispatched_at" value="{{ today()->toDateString() }}" required><button class="small">Despachar</button></form>
                @endif
                @if (in_array($a->status, ['reservado', 'vendido']) || ($a->status === 'despachado' && auth()->user()->allows('admin')))
                    <form method="post" action="{{ route('allocations.update', $a) }}" class="inline" onsubmit="return confirm('¿Anular la asignación?')">@csrf @method('PUT')<input type="hidden" name="status" value="anulado"><button class="danger small">Anular</button></form>
                @endif
            @endcan</td></tr>
    @empty
        <tr><td colspan="7" class="muted">Sin asignaciones.</td></tr>
    @endforelse
</table></div>
{{ $allocations->links() }}
@endsection
