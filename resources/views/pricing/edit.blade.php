@extends('layout')
@section('title', 'Tabla de precios')
@section('content')
<div class="top"><h1>{{ $table->exists ? 'Editar tabla de precios' : 'Nueva tabla de precios' }}</h1></div>
<form method="post" action="{{ $table->exists ? route('tables.update', $table) : route('tables.store') }}">
    @csrf @if ($table->exists) @method('PUT') @endif
    <div class="card"><div class="fields">
        <div><label class="req">Nombre</label><input name="name" value="{{ old('name', $table->name) }}" required></div>
        <div class="wide"><label>Notas</label><textarea name="notes" rows="2">{{ old('notes', $table->notes) }}</textarea></div>
        <div><label><input type="checkbox" name="official" value="1" @checked(old('_token') ? old('official') : $table->official)> Oficial (autorizada para aprobar compras)</label></div>
        <div><label><input type="checkbox" name="active" value="1" @checked(old('_token') ? old('active') : $table->active)> Activa (la usa el simulador)</label></div>
    </div></div>
    <p class="muted">Valores en centavos de dólar por libra que se suman a NY + diferencial. Use la columna del rango en el que se encuentre NY.</p>
    <div class="tw"><table>
        <tr><th>Concepto</th>@foreach (config('microlotes.ny_ranges') as $label)<th>NY {{ mb_strtolower($label) }}</th>@endforeach</tr>
        @foreach (['sca' => ['Puntaje', config('microlotes.sca_bands')], 'process' => ['Proceso', config('microlotes.processes')], 'genetics' => ['Genética', config('microlotes.genetics')]] as $group => [$title, $items])
            <tr><th colspan="4">{{ $title }}</th></tr>
            @foreach ($items as $key => $label)
                <tr><td>{{ $label }}</td>@foreach (array_keys(config('microlotes.ny_ranges')) as $range)<td><input type="number" step="0.01" name="values[{{ $range }}][{{ $group }}][{{ $key }}]" value="{{ old("values.$range.$group.$key", $table->values[$range][$group][$key] ?? 0) }}" required style="width:110px"></td>@endforeach</tr>
            @endforeach
        @endforeach
    </table></div>
    <p class="actions"><button>Guardar tabla</button><a class="btn alt" href="{{ route('pricing.index') }}">Cancelar</a></p>
</form>
@endsection
