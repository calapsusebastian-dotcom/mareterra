@extends('layout')
@section('title', 'Simulador de compra')
@section('content')
@php($byRecipe = (bool) $table?->byRecipe())
<div class="top"><h1>Simulador de precio de compra</h1></div>
@if (! $table) <div class="flash bad">No hay una tabla de precios activa.</div>
@elseif (! $table->official) <div class="flash warn">La tabla activa «{{ $table->name }}» es un <strong>borrador</strong>: puede simular, pero no aprobar compras hasta que Gerencia la marque como oficial.</div> @endif

<form class="card filters">
    <div><label>Lote (opcional)</label>
        <select name="lot_id" onchange="location='{{ route('purchases.simulator') }}?calc=1&lot_id='+this.value">
            <option value="">— Simulación libre —</option>
            @foreach ($lots as $l)<option value="{{ $l->id }}" @selected($lot?->id === $l->id)>{{ $l->code }} · {{ $l->producer->name }}</option>@endforeach
        </select></div>
</form>

<form class="card">
    <input type="hidden" name="calc" value="1">
    @if ($lot) <input type="hidden" name="lot_id" value="{{ $lot->id }}"> @endif
    <div class="fields">
        @foreach (['ny' => 'Precio NY (Cnt/lb)'] + ($byRecipe ? [] : ['differential' => 'Diferencial (Cnt/lb)']) + ['trm' => 'TRM (COP por USD)'] as $k => $label)
            <div><label>{{ $label }}</label><input type="number" step="any" name="{{ $k }}" value="{{ $input[$k] }}" required></div>
        @endforeach
        @foreach (['score' => 'Puntaje SCA', 'factor' => 'Factor de rendimiento', 'parchment_kg' => 'Kg en pergamino'] as $k => $label)
            <div><label>{{ $label }}</label><input type="number" step="any" name="{{ $k }}" value="{{ $input[$k] }}" @disabled($lot) required></div>
        @endforeach
        @foreach (['process' => ['Proceso', config('microlotes.processes')], 'genetics' => ['Genética', config('microlotes.genetics')]] as $k => [$label, $options])
            <div><label>{{ $label }}</label><select name="{{ $k }}" @disabled($lot) required><option value="">—</option>@foreach ($options as $key => $v)<option value="{{ $key }}" @selected($input[$k] === $key)>{{ $v }}</option>@endforeach</select></div>
        @endforeach
        @if ($byRecipe)
            <div><label>Receta</label>
                @if ($lot) <input value="{{ $input['recipe'] ?? 'Sin receta' }}" disabled>
                @else <select name="recipe" required><option value="">—</option>@foreach (array_keys($table->values['recipes']) as $name)<option @selected($input['recipe'] === $name)>{{ $name }}</option>@endforeach</select> @endif
            </div>
            <div><label>Miembro MTCP</label><select name="mtcp" @disabled($lot)><option value="0">No</option><option value="1" @selected($input['mtcp'])>Sí</option></select></div>
        @endif
    </div>
    <p><button>Calcular</button></p>
</form>

@if ($error) <div class="flash bad">{{ $error }}</div> @endif

@if ($result)
    <div class="cols">
        <div class="tw"><table>
            <tr><th colspan="2">Construcción del precio · NY {{ mb_strtolower(config('microlotes.ny_ranges.'.$result['range'])) }}</th></tr>
            @foreach ($result['concepts'] as $name => $value)<tr><td>{{ $name }}</td><td class="n">{{ n($value, 2) }}</td></tr>@endforeach
            <tr><td><strong>Precio final (Cnt/lb)</strong></td><td class="n"><strong>{{ n($result['price_clb'], 2) }}</strong></td></tr>
        </table></div>
        <div class="card">
            <div class="muted">Total a pagar</div><div class="kpi">$ {{ n($result['total']) }} COP</div>
            <dl>
                <dt>Kg exportables</dt><dd>{{ n($result['exportable_kg'], 2) }} ({{ n($result['parchment_kg'], 2) }} × 70 ÷ {{ n($result['factor'], 2) }})</dd>
                <dt>Precio por kg excelso</dt><dd>$ {{ n($result['price_kg'], 2) }}</dd>
                <dt>Equivale por kg pergamino</dt><dd>$ {{ n($result['price_kg_parchment'], 2) }}</dd>
            </dl>
            @if ($lot)
                @can('purchases')
                    <form method="post" action="{{ route('purchases.store') }}">@csrf
                        @foreach (['ny', 'differential', 'trm'] as $k)<input type="hidden" name="{{ $k }}" value="{{ $input[$k] }}">@endforeach
                        <input type="hidden" name="lot_id" value="{{ $lot->id }}">
                        <p><button>Guardar y enviar a aprobación</button></p>
                    </form>
                @endcan
            @else
                <p class="muted">Para guardar y aprobar una compra seleccione un lote.</p>
            @endif
        </div>
    </div>
@endif
<p class="muted">Fórmula: Cnt/lb = {{ $byRecipe ? 'precio base (receta, rango NY y banda de puntaje) + genética + MTCP; desde 90 puntos, precio fijo Delux' : 'NY + diferencial + reconocimiento SCA + proceso + genética' }}. COP/kg excelso = Cnt/lb ÷ 100 × 2,2046226 × TRM. Total = COP/kg × kg exportables.</p>
@endsection
