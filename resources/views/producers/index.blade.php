@extends('layout')
@section('title', 'Productores')
@section('content')
<div class="top"><h1>Productores y fincas</h1>
    <div class="actions"><a class="btn alt" href="{{ route('reports', ['report' => 'productores', 'excel' => 1]) }}">Excel</a>
    @can('producers') <a class="btn" href="{{ route('producers.create') }}">+ Nuevo productor</a> @endcan</div>
</div>
<form class="filters">
    <input name="q" value="{{ request('q') }}" placeholder="Nombre, cédula o municipio">
    <select name="status"><option value="">Todos los estados</option>@foreach (['postulado', 'vinculado', 'retirado'] as $s)<option @selected(request('status') === $s) value="{{ $s }}">{{ ucfirst($s) }}</option>@endforeach</select>
    <button>Filtrar</button>
</form>
<div class="tw"><table>
    <tr><th>Productor</th><th>Cédula</th><th>Municipio / vereda</th><th>Estado</th><th class="n">Fincas</th><th class="n">Compromisos</th><th class="n">Lotes</th></tr>
    @forelse ($producers as $p)
        <tr><td><a href="{{ route('producers.show', $p) }}">{{ $p->name }}</a> @if ($p->is_mtcp) <span class="tag">MTCP</span> @endif</td><td>{{ $p->document ?? '—' }}</td><td>{{ collect([$p->municipality, $p->village])->filter()->implode(' · ') ?: '—' }}</td>
            <td><span class="tag {{ $p->status === 'vinculado' ? 'ok' : ($p->status === 'postulado' ? 'warn' : '') }}">{{ ucfirst($p->status) }}</span></td><td class="n">{{ $p->farms_count }}</td><td class="n">{{ $p->commitments_count }}</td><td class="n">{{ $p->lots_count }}</td></tr>
    @empty
        <tr><td colspan="7" class="muted">No hay productores.</td></tr>
    @endforelse
</table></div>
{{ $producers->links() }}
@endsection
