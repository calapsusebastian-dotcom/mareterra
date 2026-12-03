@extends('layout')
@section('title', 'Configuración')
@section('content')
<div class="top"><h1>Configuración</h1></div>
<form method="post" action="{{ route('settings.save') }}" class="card">@csrf @method('PUT')
    <div class="fields">
        @foreach (config('microlotes.settings') as $key => $s)
            <div><label>{{ $s['label'] }}</label><input type="number" step="any" name="{{ $key }}" value="{{ old($key, $values[$key]) }}" required></div>
        @endforeach
    </div>
    <p><button>Guardar parámetros</button></p>
</form>
<h2>Variedades y nivel genético</h2>
<form method="post" action="{{ route('varieties.save') }}" class="card filters">@csrf
    <div><label>Variedad (si ya existe, se actualiza)</label><input name="name" required maxlength="100"></div>
    <div><label>Genética</label><select name="genetics">@foreach (config('microlotes.genetics') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <button>Guardar variedad</button>
</form>
<div class="tw"><table><tr><th>Variedad</th><th>Genética</th></tr>@foreach ($varieties as $v)<tr><td>{{ $v->name }}</td><td>{{ config("microlotes.genetics.$v->genetics") }}</td></tr>@endforeach</table></div>
@endsection
