@extends('layout')
@section('title', 'Tabla de precios')
@section('content')
<div class="top"><h1>{{ $table->exists ? 'Editar tabla de precios' : 'Nueva tabla · modelo Mare Terra' }}</h1></div>
<form method="post" action="{{ $table->exists ? route('tables.update', $table) : route('tables.store') }}">
    @csrf @if ($table->exists) @method('PUT') @endif
    <div class="card"><div class="fields">
        <div><label class="req">Nombre</label><input name="name" value="{{ old('name', $table->name) }}" required></div>
        <div class="wide"><label>Notas</label><textarea name="notes" rows="2">{{ old('notes', $table->notes) }}</textarea></div>
        <div><label><input type="checkbox" name="official" value="1" @checked(old('_token') ? old('official') : $table->official)> Oficial (autorizada para aprobar compras)</label></div>
        <div><label><input type="checkbox" name="active" value="1" @checked(old('_token') ? old('active') : $table->active)> Activa (la usa el simulador)</label></div>
    </div></div>
    <p class="muted">Precio en Cnt/lb = precio base + genética + MTCP. Desde 90 puntos se paga el precio fijo Delux, sin sumar nada. Casilla vacía: la receta no tiene precio en esa banda.</p>
    <div class="card"><div class="fields">
        @foreach (['V1' => 'Genética V.1 (suma)', 'V2' => 'Genética V.2 (suma)', 'V3' => 'Genética V.3 (suma)'] as $key => $label)
            <div><label class="req">{{ $label }}</label><input type="number" step="0.01" name="values[genetics][{{ $key }}]" value="{{ old("values.genetics.$key", $table->values['genetics'][$key]) }}" required></div>
        @endforeach
        <div><label class="req">Miembro MTCP (suma)</label><input type="number" step="0.01" name="values[mtcp]" value="{{ old('values.mtcp', $table->values['mtcp']) }}" required></div>
        <div><label class="req">Delux 90+ (precio fijo)</label><input type="number" step="0.01" name="values[delux]" value="{{ old('values.delux', $table->values['delux']) }}" required></div>
    </div></div>
    <p class="muted">Las recetas se crean en <a href="{{ route('recipes.index') }}">Recetas</a>; las nuevas aparecen aquí con las casillas vacías para llenar sus precios. Casilla vacía: no hay precio en esa banda.</p>
    @include('pricing.recipes', ['edit' => true])
    <p class="actions"><button>Guardar tabla</button><a class="btn alt" href="{{ route('pricing.index') }}">Cancelar</a></p>
</form>
@endsection
