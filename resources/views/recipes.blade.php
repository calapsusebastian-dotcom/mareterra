@extends('layout')
@section('title', 'Recetas')
@section('content')
<div class="top"><h1>Recetas</h1>
    <div class="actions"><a class="btn alt" href="{{ route('pricing.index') }}">Tablas y mercado</a>
    @can('pricing') <a class="btn" href="{{ route('recipes.create') }}">+ Nueva receta</a> @endcan</div>
</div>
<p class="lead">Aquí se crean las recetas. Después se escogen en la ficha técnica, en los compromisos y en los lotes, y sus precios se llenan en «Tablas y mercado».</p>
<div class="tw"><table>
    <tr><th>Receta</th><th>Proceso</th><th>Fermentación (h)</th><th>pH</th><th class="n">Compromisos</th><th class="n">Lotes y fichas</th><th>Precios</th><th>Estado</th><th></th></tr>
    @forelse ($recipes as $r)
        @php $use = $usage[$r->id]; @endphp
        <tr><td><strong>{{ $r->name }}</strong>@if ($r->notes)<div class="muted">{{ \Illuminate\Support\Str::limit($r->notes, 90) }}</div>@endif</td>
            <td>{{ config('microlotes.processes.'.$r->process, '—') }}</td><td>{{ $r->ferment_hours ?? '—' }}</td><td>{{ $r->ph ?? '—' }}</td>
            <td class="n">{{ $use['commitments'] }}</td><td class="n">{{ $use['lots'] }}</td>
            <td>{!! in_array(mb_strtolower($r->name), $priced) ? '<span class="tag ok">En la tabla</span>' : '<span class="tag warn">Sin precios</span>' !!}</td>
            <td><span class="tag {{ $r->active ? 'ok' : 'bad' }}">{{ $r->active ? 'Activa' : 'Inactiva' }}</span></td>
            <td><div class="actions">@can('pricing') <a href="{{ route('recipes.edit', $r) }}">Editar</a>
                @unless ($use['commitments'] || $use['lots']) <form method="post" action="{{ route('recipes.destroy', $r) }}" onsubmit="return confirm('¿Eliminar la receta {{ $r->name }}?')">@csrf @method('DELETE')<button class="danger small">Eliminar</button></form> @endunless
            @endcan</div></td></tr>
    @empty
        <tr><td colspan="9" class="muted">Aún no hay recetas.</td></tr>
    @endforelse
</table></div>
@endsection
