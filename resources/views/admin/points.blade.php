@extends('layout')
@section('title', 'Ubicaciones de compra')
@section('content')
<div class="top"><h1>Ubicaciones de compra</h1><a class="btn" href="{{ route('points.create') }}">+ Nueva ubicación</a></div>
<p class="lead">El caficultor elige una de estas ubicaciones al anunciar su entrega. El fiel asignado a ella es quien la ve y la recibe.</p>
<div class="tw"><table>
    <tr><th>Ubicación</th><th>Municipio</th><th>Dirección</th><th>Fieles asignados</th><th class="n">Entregas</th><th>Estado</th><th></th></tr>
    @forelse ($points as $p)
        <tr><td><strong>{{ $p->name }}</strong></td><td>{{ $p->municipality ?? '—' }}</td><td>{{ $p->address ?? '—' }}</td>
            <td>{{ $p->users->pluck('name')->implode(', ') ?: '—' }}</td><td class="n">{{ $p->notices_count }}</td>
            <td><span class="tag {{ $p->active ? 'ok' : 'bad' }}">{{ $p->active ? 'Activa' : 'Inactiva' }}</span></td>
            <td class="actions"><a href="{{ route('points.edit', $p) }}">Editar</a>
                @if ($p->users->isEmpty() && ! $p->notices_count) <form method="post" action="{{ route('points.destroy', $p) }}" onsubmit="return confirm('¿Eliminar la ubicación?')">@csrf @method('DELETE')<button class="danger small">Eliminar</button></form> @endif</td></tr>
    @empty
        <tr><td colspan="7" class="muted">Aún no hay ubicaciones. Mientras no existan, las entregas se anuncian sin ubicación.</td></tr>
    @endforelse
</table></div>
@endsection
