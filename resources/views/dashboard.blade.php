@extends('layout')
@section('title', 'Tablero de control')
@section('content')
@php
    $can = fn (string $ability) => auth()->user()->allows($ability);
    $first = \Illuminate\Support\Str::before(auth()->user()->name.' ', ' ');
    $late = $notices->filter(fn ($d) => $d->expected_date->lte(today()))->count();
    $pctDelivered = $committed > 0 ? min(100, $delivered / $committed * 100) : 0;
    $stockTotal = $available + $reserved + $sold;
    $part = fn ($v) => $stockTotal > 0 ? $v / $stockTotal * 100 : 0;
    $maxProcess = max(1, $byProcess->max() ?: 1);
    $months = $months->take(8);
@endphp
@include('partials.ship-sprite')

<header class="ship-hero dash-hero">
    <div class="hero-text">
        <small>Programa de Microlotes · Coocentral</small>
        <h1>Hola, {{ $first }}</h1>
        <p>{{ \Illuminate\Support\Str::ucfirst(today()->locale('es')->translatedFormat('l j \d\e F \d\e Y')) }}</p>
        @if ($quote)
            <div class="quote-chips"><span>NY <b>{{ n($quote->ny, 2) }}</b></span><span>Diferencial <b>{{ n($quote->differential, 2) }}</b></span><span>TRM <b>{{ n($quote->trm, 2) }}</b></span><em>{{ $quote->quoted_at->format('d/m/Y') }}</em></div>
        @endif
    </div>
    <div class="hero-actions">
        @can('announce') <a class="btn gold" href="{{ route('deliveries.create') }}">@include('partials.icon', ['name' => 'plus']) Anunciar entrega</a> @endcan
        @can('lots') <a class="btn glass" href="{{ route('lots.create') }}">@include('partials.icon', ['name' => 'plus']) Registrar lote</a> @endcan
        @can('producers') <a class="btn glass" href="{{ route('producers.create') }}">@include('partials.icon', ['name' => 'plus']) Productor</a> @endcan
    </div>
</header>

@can('receive')
    @if ($late)
        <div class="flash warn"><div><strong>{{ $late }} {{ $late === 1 ? 'entrega está' : 'entregas están' }} para hoy o atrasadas.</strong> Confirme el ingreso cuando reciba el café.</div><a class="btn small" href="{{ route('deliveries.index') }}">Ver entregas</a></div>
    @endif
@endcan

{{-- Tres tarjetas principales --}}
<section class="dash-feature">
    @if ($can('compromisos.ver'))
        <a class="card feat" href="{{ route('commitments.index') }}">
            <small>Cumplimiento del plan</small>
            <div class="feat-row">
                <svg class="ring sm" viewBox="0 0 120 120" role="img" aria-label="{{ n($pctDelivered, 1) }} % entregado">
                    <circle class="ring-bg" cx="60" cy="60" r="52"/>
                    <circle class="ring-fill" cx="60" cy="60" r="52" stroke-dasharray="{{ $pctDelivered * 3.2673 }} 999" transform="rotate(-90 60 60)"/>
                    <text x="60" y="66" class="ring-num">{{ n($pctDelivered, 1) }}%</text>
                </svg>
                <dl class="feat-stats">
                    <div><dt>Comprometido</dt><dd>{{ n($committed) }} kg</dd></div>
                    <div><dt>Entregado</dt><dd>{{ n($delivered) }} kg</dd></div>
                    <div><dt>Falta</dt><dd>{{ n(max(0, $committed - $delivered)) }} kg</dd></div>
                </dl>
            </div>
            <div class="muted">Kg de excelso de {{ $producers }} productores vinculados</div>
        </a>
    @endif
    @if ($can('inventario.ver'))
        <a class="card feat" href="{{ route('inventory') }}">
            <small>Café en bodega · excelso</small>
            <div class="feat-big">{{ n($exportable) }}<span> kg exportables</span></div>
            <div class="bar-stack" role="img" aria-label="Disponible, reservado y vendido">
                <i class="s-av" style="width:{{ $part($available) }}%"></i><i class="s-re" style="width:{{ $part($reserved) }}%"></i><i class="s-so" style="width:{{ $part($sold) }}%"></i>
            </div>
            <ul class="stack-key">
                <li><i class="s-av"></i>Disponible <b>{{ n($available) }}</b></li>
                <li><i class="s-re"></i>Reservado <b>{{ n($reserved) }}</b></li>
                <li><i class="s-so"></i>Vendido <b>{{ n($sold) }}</b></li>
            </ul>
            @if ($withoutAnalysis) <div class="muted">{{ $withoutAnalysis }} {{ $withoutAnalysis === 1 ? 'lote recibido sin' : 'lotes recibidos sin' }} análisis físico</div> @endif
        </a>
    @endif
    @if ($can('embarques.ver'))
        <a class="card feat ship-feat" href="{{ route('shipments.index', $nextShipment ? ['embarque' => $nextShipment->id] : []) }}">
            <small>Próximo embarque</small>
            @if ($nextShipment)
                @php
                    $sail = $nextShipment->sailsAt();
                    $days = today()->diffInDays($sail, false);
                @endphp
                <svg class="feat-ship"><use href="#i-ship"/></svg>
                <div class="feat-row between">
                    <div><div class="feat-date">{{ $sail->locale('es')->translatedFormat('j \d\e F') }}</div><div class="muted">Embarque {{ $nextShipment->number }} · {{ n($nextShipment->kg) }} kg</div></div>
                    <div class="countdown {{ $days <= 14 ? 'soon' : '' }}"><b>{{ $days }}</b> {{ $days === 1 ? 'día' : 'días' }}</div>
                </div>
                @if ($nextMilestone)
                    <div class="next-h"><span>Sigue</span> {{ $nextMilestone->name }} <em class="{{ $nextMilestone->state()[1] }}">{{ $nextMilestone->planned_date->format('d/m') }} · {{ $nextMilestone->state()[0] }}</em></div>
                @endif
            @else
                <svg class="feat-ship"><use href="#i-ship"/></svg>
                <div class="muted">No hay embarques por salir.</div>
            @endif
        </a>
    @endif
</section>

{{-- Indicadores --}}
<div class="dash-tiles">
    @foreach (array_filter([
        ['Entregas por recibir', n($notices->count()), n($notices->sum('expected_kg')).' kg de pergamino anunciados', 'truck', 'gold', route('deliveries.index'), 'entregas.ver'],
        ['Requieren atención', n($alerts->count()), $alerts->filter(fn ($a) => $a['sem'][0] === 'rojo')->count().' en rojo', 'alert', $alerts->count() ? 'red' : '', route('inventory'), 'inventario.ver'],
        ['Lotes recibidos', n($lotsReceived), $lotsPending.' registrados pendientes de recibir', 'box', 'coffee', route('lots.index'), 'lotes.ver'],
        ['Productores vinculados', n($producers), $applicants.' postulados', 'users', '', route('producers.index'), 'productores.ver'],
        ['Compras por aprobar', n($toApprove->count()), $toApprove->count() ? '$ '.n($toApprove->sum('total')).' COP' : 'Ninguna pendiente', 'receipt', $toApprove->count() ? 'gold' : '', route('purchases.index'), 'compras.ver'],
    ], fn ($tile) => $can($tile[6])) as [$label, $value, $sub, $icon, $tone, $url])
        <a class="card tile {{ $tone }}" href="{{ $url }}">
            <span class="ico">@include('partials.icon', ['name' => $icon])</span>
            <div><div class="t-label">{{ $label }}</div><div class="t-val">{{ $value }}</div><div class="muted">{{ $sub }}</div></div>
        </a>
    @endforeach
</div>

<div class="cols dash-cols">
    <div>
        @canany(['inventario.ver', 'lotes.ver'])
            <div class="panel">
                <h2>Lotes que requieren atención</h2>
                @forelse ($alerts->take(6) as $a)
                    <div class="row-item">
                        <span class="dot {{ $a['sem'][0] }}"></span>
                        <div class="grow"><strong>@can('lotes.ver') <a href="{{ route('lots.show', $a['lot']) }}">{{ $a['lot']->code }}</a> @else {{ $a['lot']->code }} @endcan</strong> <span class="muted">· {{ $a['lot']->producer->name }}</span>
                            <div class="muted">{{ implode(' · ', $a['sem'][1]) }}</div></div>
                    </div>
                @empty
                    <div class="all-good">@include('partials.icon', ['name' => 'check'])<span>Sin alertas. Todo en orden.</span></div>
                @endforelse
                @if ($alerts->count() > 6) <a class="more" href="{{ route('inventory') }}">Ver los {{ $alerts->count() }} lotes →</a> @endif
            </div>
        @endcanany

        @can('compromisos.ver')
            <div class="panel">
                <h2>Compromisos atrasados</h2>
                @forelse ($overdue->sortBy('due_date')->take(6) as $c)
                    @php $p = min(100, $c->compliance()); @endphp
                    <div class="row-item">
                        <div class="grow"><strong>@can('productores.ver') <a href="{{ route('producers.show', $c->producer_id) }}">{{ $c->producer->name }}</a> @else {{ $c->producer->name }} @endcan</strong>
                            <div class="muted">{{ $c->due_date->format('d/m/Y') }} · {{ n($c->kg) }} kg · {{ $c->recipe ?? config('microlotes.processes.'.$c->process) }}</div>
                            <div class="bar"><i style="width:{{ $p }}%"></i></div></div>
                        <span class="tag bad">{{ n($p) }} %</span>
                    </div>
                @empty
                    <div class="all-good">@include('partials.icon', ['name' => 'check'])<span>No hay compromisos atrasados.</span></div>
                @endforelse
            </div>
        @endcan
    </div>
    <div>
        @can('compromisos.ver')
            <div class="panel">
                <h2>Compromisos y entregas por mes</h2>
                @forelse ($months as $month => $m)
                    @php $p = min(100, $m['committed'] > 0 ? $m['delivered'] / $m['committed'] * 100 : 0); @endphp
                    <div class="month">
                        <div class="month-top"><strong>{{ $month === 'zz' ? 'Sin fecha programada' : \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Carbon::parse($month.'-01')->locale('es')->translatedFormat('F Y')) }}</strong>
                            <span class="muted">{{ n($m['delivered']) }} de {{ n($m['committed']) }} kg</span></div>
                        <div class="bar thick"><i style="width:{{ max($p, $p > 0 ? 1 : 0) }}%"></i></div>
                    </div>
                @empty
                    <div class="muted">Aún no hay compromisos.</div>
                @endforelse
            </div>
        @endcan

        @canany(['inventario.ver', 'lotes.ver'])
            <div class="panel">
                <h2>Disponible por proceso</h2>
                @forelse ($byProcess as $p => $kg)
                    <div class="month">
                        <div class="month-top"><strong>{{ config("microlotes.processes.$p", 'Sin definir') }}</strong><span><b>{{ n($kg) }}</b> <span class="muted">kg</span></span></div>
                        <div class="bar thick coffee"><i style="width:{{ $kg / $maxProcess * 100 }}%"></i></div>
                    </div>
                @empty
                    <div class="muted">Sin inventario.</div>
                @endforelse
            </div>
        @endcanany

        @can('compras.ver')
            <div class="panel">
                <h2>Compras pendientes de aprobación</h2>
                @forelse ($toApprove->take(6) as $p)
                    <div class="row-item">
                        <div class="grow"><strong><a href="{{ route('purchases.show', $p) }}">Compra #{{ $p->id }}</a></strong>
                            <div class="muted">{{ $p->lot->code }} · {{ $p->lot->producer->name }}</div></div>
                        <strong class="amount">$ {{ n($p->total) }}</strong>
                    </div>
                @empty
                    <div class="all-good">@include('partials.icon', ['name' => 'check'])<span>Ninguna pendiente.</span></div>
                @endforelse
                @if ($toApprove->count() > 6) <a class="more" href="{{ route('purchases.index', ['status' => 'simulada']) }}">Ver las {{ $toApprove->count() }} compras →</a> @endif
            </div>
        @endcan
    </div>
</div>
@endsection
