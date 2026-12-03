@extends('layout')
@section('title', 'Cataciones')
@section('content')
<div class="top"><h1>Histórico de cataciones</h1></div>
<form class="filters">
    <input name="q" value="{{ request('q') }}" placeholder="Lote, productor, muestra o nota">
    <input type="number" step="any" name="min_score" value="{{ request('min_score') }}" placeholder="Puntaje mínimo">
    <button>Buscar</button>
</form>
<div class="tw"><table>
    <tr><th>Fecha</th><th>Muestra</th><th>Lote</th><th>Productor</th><th>Variedad</th><th>Proceso</th><th class="n">Puntaje</th><th>Perfil</th><th>Catador</th><th>Certificado</th></tr>
    @forelse ($rows as $a)
        <tr><td>{{ $a->cupped_at->format('d/m/Y') }}</td><td>{{ $a->sample_number ?? '—' }}</td><td><a href="{{ route('lots.show', $a->lot) }}">{{ $a->lot->code }}</a></td><td>{{ $a->lot->producer->name }}</td><td>{{ $a->lot->variety?->name }}</td><td>{{ config('microlotes.processes.'.$a->lot->process, '—') }}</td><td class="n"><strong>{{ n($a->score, 2) }}</strong></td><td>{{ $a->profile }}</td><td>{{ $a->cupper }}</td>
            <td>@if ($a->certificate_path) <a href="{{ route('sensory.certificate', $a) }}" target="_blank">PDF</a> @endif @if ($a->certificate_url) <a href="{{ $a->certificate_url }}" target="_blank" rel="noopener">A-Catar</a> @endif</td></tr>
    @empty
        <tr><td colspan="10" class="muted">Sin resultados.</td></tr>
    @endforelse
</table></div>
{{ $rows->links() }}
@endsection
