@extends('layout')
@section('title', $own ? 'Mis entregas' : 'Entregas e ingresos')
@section('content')
@php($canAnnounce = auth()->user()->allows('announce') && (! $own || $own->status === 'vinculado'))
<div class="top">
    <h1>{{ $own ? 'Mis entregas · '.$own->name : 'Entregas anunciadas e ingresos' }}</h1>
    @if ($canAnnounce) <a class="btn" href="{{ route('deliveries.create') }}">@include('partials.icon', ['name' => 'plus']) Anunciar entrega</a> @endif
</div>

@if ($point) <p class="lead">Entregas de su ubicación: <strong>{{ $point->label() }}</strong></p> @endif

@if ($own)
    @php($unfinished = \App\Models\Lot::with(\App\Models\Lot::WITH)->where('producer_id', $own->id)->whereNotIn('status', \App\Models\Lot::EXCLUDED)->get()->filter(fn ($l) => $l->missingSheet() && ! $l->purchase())->count())
    @if ($unfinished)
        <div class="flash warn"><div><strong>Tiene {{ $unfinished }} {{ $unfinished === 1 ? 'ficha técnica' : 'fichas técnicas' }} por completar.</strong></div><a class="btn small" href="{{ route('mylots.index') }}">Completar</a></div>
    @endif
    <div class="how">
        <div class="card"><i>1</i><div><strong>Anuncie su entrega</strong><div class="muted">Indique qué día lleva el café y cuántos kilos.</div></div></div>
        <div class="card"><i>2</i><div><strong>Complete la ficha</strong><div class="muted">Registre el proceso de ese café y suba las fotos.</div></div></div>
        <div class="card"><i>3</i><div><strong>Lleve el café</strong><div class="muted">Preséntelo en la bodega en la fecha anunciada.</div></div></div>
        <div class="card"><i>4</i><div><strong>El fiel confirma</strong><div class="muted">Verá en el historial el peso recibido en su lote.</div></div></div>
    </div>
@endif

<h2>Por recibir ({{ $pending->count() }})</h2>
@if ($pending->isEmpty())
    <div class="card empty-state">
        @include('partials.icon', ['name' => 'truck'])
        <p>No hay entregas pendientes.</p>
        @if ($canAnnounce) <a class="btn alt" href="{{ route('deliveries.create') }}">Anunciar una entrega</a> @endif
    </div>
@else
    <div class="deliveries">
        @foreach ($pending as $d)
            @php($state = $d->expected_date->isToday() ? 'hoy' : ($d->expected_date->lt(today()) ? 'atrasada' : ''))
            <article class="card delivery {{ $state }}">
                <header>
                    <div class="date" title="{{ $d->expected_date->format('d/m/Y') }}"><b>{{ $d->expected_date->format('d') }}</b><small>{{ $d->expected_date->locale('es')->translatedFormat('M') }}</small></div>
                    <div>
                        <h3>{{ $own ? ($d->farm?->name ?? 'Entrega de café') : $d->producer->name }}</h3>
                        <div class="muted">{{ $d->expected_date->format('d/m/Y') }}
                            @if ($state === 'hoy') <span class="tag warn">Hoy</span> @elseif ($state === 'atrasada') <span class="tag bad">Atrasada</span> @endif</div>
                    </div>
                    <div class="qty"><b>{{ n($d->expected_kg) }}</b><span class="muted">kg aprox.</span></div>
                </header>
                <dl>
                    @unless ($own)
                        <dt>Cédula / teléfono</dt><dd>{{ collect([$d->producer->document, $d->producer->phone])->filter()->implode(' · ') ?: '—' }}</dd>
                        <dt>Finca</dt><dd>{{ $d->farm?->name ?? '—' }}</dd>
                    @endunless
                    @if ($d->purchasePoint) <dt>Entrega en</dt><dd><strong>{{ $d->purchasePoint->label() }}</strong>@if ($d->purchasePoint->address) <div class="muted">{{ $d->purchasePoint->address }}</div> @endif</dd> @endif
                    <dt>Café</dt><dd>{{ config("microlotes.processes.$d->process") }} {{ $d->variety?->name }}</dd>
                    @if ($d->notes) <dt>Observaciones</dt><dd>{{ $d->notes }}</dd> @endif
                    @if ($d->lot)
                        <dt>Ficha técnica</dt><dd>{{ $d->lot->code }} {!! $d->lot->missingSheet() ? '<span class="tag warn">Incompleta</span>' : '<span class="tag ok">Completa</span>' !!}</dd>
                    @endif
                </dl>
                @if ($own && $d->lot) <div><a class="btn" href="{{ route('mylots.show', $d->lot) }}">Ficha técnica y fotos</a></div> @endif
                @can('admin') @include('partials.admin-delivery') @endcan
                @canany(['receive', 'announce'])
                    <footer>
                        @can('receive')
                            <a class="btn" href="{{ route('deliveries.reception', $d) }}">@include('partials.icon', ['name' => 'check']) Confirmar ingreso</a>
                            <details><summary>No se recibió</summary>
                                <form method="post" action="{{ route('deliveries.reject', $d) }}" class="inline">@csrf @method('PUT')<input name="rejection_reason" placeholder="Motivo" aria-label="Motivo" required maxlength="255"><button class="danger small">Registrar</button></form>
                            </details>
                        @endcan
                        @can('announce')
                            <form method="post" action="{{ route('deliveries.cancel', $d) }}" class="inline" onsubmit="return confirm('¿Cancelar este aviso?')">@csrf @method('PUT')<button class="danger small">Cancelar aviso</button></form>
                        @endcan
                    </footer>
                @endcanany
            </article>
        @endforeach
    </div>
@endif

@if ($own)
    <h2>Mis compromisos vigentes</h2>
    <div class="tw"><table>
        <tr><th>Fecha</th><th>Proceso</th><th class="n">Comprometido (kg excelso)</th><th class="n">Entregado (kg excelso)</th><th>Avance</th></tr>
        @forelse ($commitments as $c)
            @php($pct = min(100, $c->kg > 0 ? $c->deliveredKg() / $c->kg * 100 : 0))
            <tr><td>{{ $c->due_date?->format('d/m/Y') ?? 'Sin fecha' }}</td><td>{{ config("microlotes.processes.$c->process") }} {{ $c->recipe }}</td><td class="n">{{ n($c->kg) }}</td><td class="n">{{ n($c->deliveredKg()) }}</td>
                <td><div class="muted">{{ n($pct) }} %</div><div class="bar"><i style="width:{{ $pct }}%"></i></div></td></tr>
        @empty
            <tr><td colspan="5" class="muted">No tiene compromisos vigentes.</td></tr>
        @endforelse
    </table></div>
@endif

<h2>Historial</h2>
<div class="tw"><table>
    <tr><th>Fecha anunciada</th>@unless ($own)<th>Productor</th>@endunless<th class="n">Kg anunciados</th><th>Ubicación</th><th>Resultado</th><th>Lote</th><th class="n">Kg recibidos</th><th>Registró</th>@can('admin')<th>Administrar</th>@endcan</tr>
    @forelse ($history as $d)
        <tr>
            <td>{{ $d->expected_date->format('d/m/Y') }}</td>
            @unless ($own)<td>{{ $d->producer->name }}</td>@endunless
            <td class="n">{{ n($d->expected_kg) }}</td>
            <td>{{ $d->purchasePoint?->name ?? '—' }}</td>
            <td><span class="tag {{ $d->status === 'recibida' ? 'ok' : 'bad' }}">{{ \App\Models\DeliveryNotice::STATUSES[$d->status] }}</span> <span class="muted">{{ $d->rejection_reason }}</span></td>
            <td>@if ($d->lot) @if ($own) <a href="{{ route('mylots.show', $d->lot) }}">{{ $d->lot->code }}</a> @else <a href="{{ route('lots.show', $d->lot) }}">{{ $d->lot->code }}</a> @endif @else — @endif</td>
            <td class="n">{{ n($d->lot?->parchment_kg) }}</td>
            <td>{{ $d->resolver?->name }} <span class="muted">{{ $d->resolved_at?->format('d/m/Y H:i') }}</span></td>
            @can('admin')<td>@include('partials.admin-delivery')</td>@endcan
        </tr>
    @empty
        <tr><td colspan="9" class="muted">Sin historial.</td></tr>
    @endforelse
</table></div>
{{ $history->links() }}
@endsection
