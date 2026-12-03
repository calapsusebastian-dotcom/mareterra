@extends('layout')
@section('title', 'Ficha '.$lot->code)
@section('content')
@php($missing = $lot->missingSheet())
<div class="top"><h1>Lote {{ $lot->code }} {!! $missing ? '<span class="tag warn">Ficha incompleta</span>' : '<span class="tag ok">Ficha completa</span>' !!}</h1>
    <div class="actions"><a class="btn alt" href="{{ route('mylots.index') }}">← Mis lotes</a>
        @can('editSheet', $lot) <a class="btn" href="{{ route('sheet.edit', $lot) }}">Diligenciar ficha</a> @endcan</div>
</div>
@cannot('editSheet', $lot) <div class="flash ok">{{ $lot->status === 'anulado' ? 'Este lote fue anulado' : 'La compra de este lote ya fue aprobada' }}; la ficha quedó cerrada.</div> @endcannot

<div class="card"><dl>
    <dt>Recibido</dt><dd>{{ $lot->received_at?->format('d/m/Y') ?? 'Pendiente' }}</dd>
    <dt>Peso en pergamino</dt><dd>{{ n($lot->parchment_kg) }} kg</dd>
    <dt>Finca</dt><dd>{{ $lot->farm?->name ?? '—' }}</dd>
    <dt>Variedad</dt><dd>{{ $lot->variety?->name ?? '—' }}</dd>
    <dt>Proceso</dt><dd>{{ config('microlotes.processes.'.$lot->process, '—') }} {{ $lot->recipe }}</dd>
</dl></div>

@if ($missing)
    <div class="flash warn"><strong>Falta para completar la ficha ({{ count($missing) }}):</strong>
        <div class="missing">@foreach ($missing as $item)<span class="tag warn">{{ $item }}</span>@endforeach</div>
        @if (! $lot->producer->document || (! $lot->farm_id && ! $lot->producer->farms()->exists())) <div style="margin-top:8px">La cédula y el registro de la finca los hace Coocentral: avísele a su extensionista.</div> @endif
    </div>
@endif

<h2>Ficha técnica</h2>
<div class="card"><dl>
    @foreach (\App\Models\TechSheet::REQUIRED + ['comments' => 'Comentarios'] as $field => $label)
        @php($v = $lot->techSheet?->{$field})
        <dt>{{ $label }}</dt><dd>{{ $v instanceof \DateTimeInterface ? $v->format('d/m/Y') : ($v ?? '—') }}</dd>
    @endforeach
</dl></div>

<h2>Fotografías</h2>
@include('partials.photos')
@endsection