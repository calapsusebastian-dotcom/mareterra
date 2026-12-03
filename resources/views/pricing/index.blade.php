@extends('layout')
@section('title', 'Tablas y mercado')
@section('content')
<div class="top"><h1>Tablas de precios y condiciones de mercado</h1>@can('pricing') <div class="actions"><a class="btn alt" href="{{ route('tables.create', ['modelo' => 'mareterra']) }}">+ Tabla modelo Mare Terra</a><a class="btn" href="{{ route('tables.create') }}">+ Nueva tabla</a></div> @endcan</div>
<div class="tw"><table>
    <tr><th>Tabla</th><th>Estado</th><th>Notas</th><th></th></tr>
    @foreach ($tables as $t)
        <tr><td>{{ $t->name }}</td><td><span class="tag {{ $t->official ? 'ok' : 'warn' }}">{{ $t->official ? 'Oficial' : 'Borrador' }}</span> @if ($t->active) <span class="tag ok">Activa</span> @endif</td><td>{{ $t->notes }}</td>
            <td>@can('pricing') <a href="{{ route('tables.edit', $t) }}">Editar</a> · <a href="{{ route('tables.create', ['copy' => $t->id]) }}">Duplicar</a> @endcan</td></tr>
    @endforeach
</table></div>

@foreach ($tables->where('active', true) as $t)
    @if ($t->byRecipe())
        <h2>Tabla activa: {{ $t->name }} <span class="muted">(precios en Cnt/lb)</span></h2>
        <p class="muted">Genética V.1 +{{ n($t->values['genetics']['V1']) }} · V.2 +{{ n($t->values['genetics']['V2']) }} · V.3 +{{ n($t->values['genetics']['V3']) }} · Miembro MTCP +{{ n($t->values['mtcp']) }} · Delux 90+ precio fijo {{ n($t->values['delux']) }}</p>
        @include('pricing.recipes', ['table' => $t])
        @continue
    @endif
    <h2>Tabla activa: {{ $t->name }} <span class="muted">(reconocimientos en Cnt/lb)</span></h2>
    <div class="tw"><table>
        <tr><th>Concepto</th>@foreach (config('microlotes.ny_ranges') as $label)<th class="n">NY {{ mb_strtolower($label) }}</th>@endforeach</tr>
        @foreach (['sca' => config('microlotes.sca_bands'), 'process' => config('microlotes.processes'), 'genetics' => config('microlotes.genetics')] as $group => $items)
            @foreach ($items as $key => $label)
                <tr><td>{{ $group === 'genetics' ? 'Genética ' : ($group === 'process' ? 'Proceso ' : '') }}{{ $label }}</td>@foreach (array_keys(config('microlotes.ny_ranges')) as $range)<td class="n">{{ n($t->values[$range][$group][$key], 2) }}</td>@endforeach</tr>
            @endforeach
        @endforeach
    </table></div>
@endforeach

<h2>Cotizaciones de mercado</h2>
@can('purchases')
    <form method="post" action="{{ route('quotes.store') }}" class="card filters">@csrf
        <div><label>Fecha</label><input type="date" name="quoted_at" value="{{ old('quoted_at', today()->toDateString()) }}" required></div>
        <div><label>NY (Cnt/lb)</label><input type="number" step="0.01" name="ny" value="{{ old('ny') }}" required></div>
        <div><label>Diferencial (Cnt/lb)</label><input type="number" step="0.01" name="differential" value="{{ old('differential') }}" required></div>
        <div><label>TRM</label><input type="number" step="0.01" name="trm" value="{{ old('trm') }}" required></div>
        <button>Registrar</button>
    </form>
@endcan
<div class="tw"><table>
    <tr><th>Fecha</th><th class="n">NY</th><th>Rango</th><th class="n">Diferencial</th><th class="n">TRM</th></tr>
    @forelse ($quotes as $q)
        <tr><td>{{ $q->quoted_at->format('d/m/Y') }}</td><td class="n">{{ n($q->ny, 2) }}</td><td>{{ config('microlotes.ny_ranges.'.\App\Support\Pricing::nyRange((float) $q->ny)) }}</td><td class="n">{{ n($q->differential, 2) }}</td><td class="n">{{ n($q->trm, 2) }}</td></tr>
    @empty
        <tr><td colspan="5" class="muted">Registre la primera cotización para usarla en el simulador.</td></tr>
    @endforelse
</table></div>
@endsection
