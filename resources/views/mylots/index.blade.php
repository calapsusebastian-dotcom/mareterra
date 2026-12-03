@extends('layout')
@section('title', 'Mis lotes y fichas')
@section('content')
<div class="top"><h1>Mis lotes y fichas técnicas</h1></div>
<p class="lead">Cada entrega anunciada queda como un lote. Diligencie su ficha técnica y suba las fotografías.</p>
@if ($lots->isEmpty())
    <div class="card empty-state">
        @include('partials.icon', ['name' => 'box'])
        <p>Todavía no tiene lotes. Aparecerán cuando anuncie una entrega.</p>
        <a class="btn alt" href="{{ route('deliveries.index') }}">Ver mis entregas</a>
    </div>
@else
    <div class="deliveries">
        @foreach ($lots as $lot)
            @php($missing = count($lot->missingSheet()))
            <article class="card delivery {{ $missing ? 'hoy' : '' }}">
                <header>
                    <div>
                        <h3>{{ $lot->code }}</h3>
                        <div class="muted">{{ $lot->received_at ? 'Recibido el '.$lot->received_at->format('d/m/Y') : ($lot->status === 'anulado' ? 'Anulado' : ($lot->status === 'rechazado' ? 'No recibido' : 'Pendiente de recibir')) }}</div>
                    </div>
                    <div class="qty"><b>{{ n($lot->parchment_kg) }}</b><span class="muted">kg pergamino</span></div>
                </header>
                <div>{!! $missing ? '<span class="tag warn">Ficha incompleta · faltan '.$missing.'</span>' : '<span class="tag ok">Ficha completa</span>' !!}</div>
                <footer><a class="btn {{ $missing ? '' : 'alt' }}" href="{{ route('mylots.show', $lot) }}">{{ $missing && auth()->user()->can('editSheet', $lot) ? 'Completar ficha' : 'Ver ficha' }}</a></footer>
            </article>
        @endforeach
    </div>
@endif
@endsection