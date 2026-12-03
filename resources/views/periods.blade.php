@extends('layout')
@section('title', 'Periodos')
@section('content')
<div class="top"><h1>Periodos</h1>
    <div class="actions"><a class="btn alt" href="{{ route('commitments.index') }}">← Compromisos</a>
    @can('commitments') <a class="btn" href="{{ route('periods.create') }}">+ Nuevo periodo</a> @endcan</div>
</div>
<p class="lead">Cada periodo tiene sus propios compromisos, y de ellos sale el café requerido.</p>
<div class="tw"><table>
    <tr><th>Periodo</th><th>Desde</th><th>Hasta</th><th class="n">Compromisos</th><th class="n">Requerido (kg excelso)</th><th></th></tr>
    @forelse ($periods as $p)
        <tr><td><strong>{{ $p->name }}</strong> @if ($current?->id === $p->id) <span class="tag ok">Actual</span> @endif</td>
            <td>{{ $p->starts_at->format('d/m/Y') }}</td><td>{{ $p->ends_at->format('d/m/Y') }}</td>
            <td class="n">{{ $p->commitments->count() }}</td><td class="n">{{ n($p->commitments->where('status', '!=', 'cancelado')->sum('kg')) }}</td>
            <td class="actions"><a href="{{ route('commitments.index', ['periodo' => $p->id]) }}">Ver compromisos</a>
                @can('commitments') <a href="{{ route('periods.edit', $p) }}">Editar</a>
                    @if ($p->commitments->isEmpty()) <form method="post" action="{{ route('periods.destroy', $p) }}" onsubmit="return confirm('¿Eliminar el periodo?')">@csrf @method('DELETE')<button class="danger small">Eliminar</button></form> @endif
                @endcan</td></tr>
    @empty
        <tr><td colspan="6" class="muted">No hay periodos.</td></tr>
    @endforelse
</table></div>
@endsection
