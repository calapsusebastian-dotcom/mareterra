@extends('layout')
@section('title', 'Compra '.$p->id)
@section('content')
@php($d = $p->detail)
<div class="top"><h1>{{ $p->status === 'liquidada' ? 'Liquidación' : 'Compra' }} #{{ $p->id }} <span class="tag">{{ ucfirst($p->status) }}</span></h1><button onclick="print()" class="alt">Imprimir / PDF</button></div>
@if ($blockers) <div class="flash warn"><strong>No se puede aprobar todavía:</strong>@foreach ($blockers as $b)<div>• {{ $b }}</div>@endforeach</div> @endif
<div class="cols">
    <div class="card"><dl>
        <dt>Lote</dt><dd><a href="{{ route('lots.show', $p->lot) }}">{{ $p->lot->code }}</a></dd>
        <dt>Productor</dt><dd>{{ $p->lot->producer->name }} · {{ $p->lot->producer->document ?? 'sin cédula' }}</dd>
        <dt>Puntaje SCA</dt><dd>{{ n($d['score'], 2) }}</dd>
        <dt>Proceso / genética</dt><dd>{{ config('microlotes.processes.'.$d['process']) }} · {{ config('microlotes.genetics.'.$d['genetics']) }}</dd>
        @if (! empty($d['recipe_model'])) <dt>Receta / MTCP</dt><dd>{{ $d['recipe'] }} · {{ $d['mtcp'] ? 'miembro' : 'no miembro' }}</dd> @endif
        <dt>Pergamino</dt><dd>{{ n($d['parchment_kg'], 2) }} kg</dd>
        <dt>Factor</dt><dd>{{ n($d['factor'], 2) }}</dd>
        <dt>Mercado</dt><dd>NY {{ n($d['ny'], 2) }} ({{ config('microlotes.ny_ranges.'.$d['range']) }}) @empty($d['recipe_model']) · Dif. {{ n($d['differential'], 2) }} @endempty · TRM {{ n($d['trm'], 2) }}</dd>
        <dt>Tabla de precios</dt><dd>{{ $d['table'] }}</dd>
        <dt>Simuló</dt><dd>{{ $p->creator?->name ?? '—' }} · {{ $p->created_at->format('d/m/Y H:i') }}</dd>
        @if ($p->approved_at) <dt>Aprobó</dt><dd>{{ $p->approver?->name }} · {{ $p->approved_at->format('d/m/Y H:i') }}</dd> @endif
        @if ($p->settled_at) <dt>Liquidada</dt><dd>{{ $p->settled_at->format('d/m/Y H:i') }} · soporte {{ $p->payment_reference }}</dd> @endif
    </dl></div>
    <div>
        <div class="tw"><table>
            @foreach ($d['concepts'] as $name => $value)<tr><td>{{ $name }}</td><td class="n">{{ n($value, 2) }}</td></tr>@endforeach
            <tr><td><strong>Precio Cnt/lb</strong></td><td class="n"><strong>{{ n($p->price_clb, 2) }}</strong></td></tr>
            <tr><td>COP por kg excelso</td><td class="n">{{ n($p->price_kg, 2) }}</td></tr>
            <tr><td>Kg exportables</td><td class="n">{{ n($p->exportable_kg, 2) }}</td></tr>
            <tr><td><strong>Total a pagar (COP)</strong></td><td class="n kpi">$ {{ n($p->total) }}</td></tr>
        </table></div>
        <div class="actions">
            @if ($p->status === 'simulada' && ! $blockers)
                @can('approve') <form method="post" action="{{ route('purchases.approve', $p) }}" onsubmit="return confirm('¿Aprobar esta compra?')">@csrf @method('PUT')<button>Aprobar compra</button></form> @endcan
            @endif
            @if ($p->status === 'aprobada')
                @can('purchases') <form method="post" action="{{ route('purchases.settle', $p) }}" class="inline">@csrf @method('PUT')<input name="payment_reference" placeholder="Soporte / comprobante de pago" required maxlength="100"><button>Liquidar</button></form> @endcan
            @endif
            @if ($p->status === 'simulada' || ($p->status === 'aprobada' && auth()->user()->allows('approve')) || ($p->status !== 'anulada' && auth()->user()->allows('admin')))
                @can('purchases') <form method="post" action="{{ route('purchases.annul', $p) }}" onsubmit="return confirm('¿Anular esta compra?')">@csrf @method('PUT')<button class="danger">Anular</button></form> @endcan
            @endif
        </div>
    </div>
</div>
@endsection
