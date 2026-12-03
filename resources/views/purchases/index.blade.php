@extends('layout')
@section('title', 'Compras')
@section('content')
<div class="top"><h1>Compras y liquidaciones</h1><div class="actions"><a class="btn alt" href="{{ route('reports', ['report' => 'compras', 'excel' => 1]) }}">Excel</a><a class="btn" href="{{ route('purchases.simulator') }}">Simular compra</a></div></div>
<form class="filters"><select name="status" onchange="this.form.submit()"><option value="">Todos los estados</option>@foreach (['simulada', 'aprobada', 'liquidada', 'anulada'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></form>
<div class="tw"><table>
    <tr><th>#</th><th>Fecha</th><th>Lote</th><th>Productor</th><th class="n">Exportable (kg)</th><th class="n">Cnt/lb</th><th class="n">Total COP</th><th>Estado</th><th>Aprobó</th><th></th></tr>
    @forelse ($purchases as $p)
        <tr><td><a href="{{ route('purchases.show', $p) }}">{{ $p->id }}</a></td><td>{{ $p->created_at->format('d/m/Y') }}</td><td>{{ $p->lot->code }}</td><td>{{ $p->lot->producer->name }}</td><td class="n">{{ n($p->exportable_kg, 1) }}</td><td class="n">{{ n($p->price_clb, 2) }}</td><td class="n">{{ n($p->total) }}</td><td><span class="tag {{ ['aprobada' => 'ok', 'liquidada' => 'ok', 'simulada' => 'warn', 'anulada' => 'bad'][$p->status] }}">{{ ucfirst($p->status) }}</span></td><td>{{ $p->approver?->name ?? '—' }}</td>
            <td>@if ($p->status === 'simulada' && auth()->user()->allows('approve')) <a class="btn small" href="{{ route('purchases.show', $p) }}">Revisar y aprobar</a>
                @elseif ($p->status === 'aprobada' && auth()->user()->allows('purchases')) <a class="btn small" href="{{ route('purchases.show', $p) }}">Liquidar</a>
                @else <a class="btn alt small" href="{{ route('purchases.show', $p) }}">Ver</a> @endif</td></tr>
    @empty
        <tr><td colspan="10" class="muted">No hay compras.</td></tr>
    @endforelse
</table></div>
{{ $purchases->links() }}
@endsection
