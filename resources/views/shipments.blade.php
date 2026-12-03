@extends('layout')
@section('title', 'Calendario de embarques')
@section('content')
@php
    $dm = fn ($d) => $d->locale('es')->translatedFormat('d M');
    $all = $selected?->milestones ?? collect();
    $start = $all->min('planned_date');
    $end = $all->max('planned_date');
    $span = $start && $end ? max(1, $start->diffInDays($end)) : 1;
    $pc = fn ($d) => max(0, min(100, $start->diffInDays($d, false) / $span * 100));

    // Ruta general: todos los embarques sobre un mismo eje de fechas.
    $every = $shipments->flatMap->milestones;
    $g0 = $every->min('planned_date');
    $g1 = $every->max('planned_date');
    $gspan = $g0 && $g1 ? max(1, $g0->diffInDays($g1)) : 1;
    $gp = fn ($d) => max(0, min(100, $g0->diffInDays($d, false) / $gspan * 100));
    $totalKg = $shipments->sum('kg');
    $totalStock = $shipments->sum(fn ($s) => $s->stockKg());
@endphp

@include('partials.ship-sprite')

<header class="ship-hero">
    <div class="hero-text">
        <small>Plan Mare Terra × Coocentral 2026-2027</small>
        <h1>Calendario de embarques</h1>
        <p>De la recepción del café al pago del productor: cada embarque con sus hitos y su acopio.</p>
    </div>
    <div class="hero-nums">
        <div><b>{{ $shipments->count() }}</b><span>embarques</span></div>
        <div><b>{{ n($totalKg) }}</b><span>kg requeridos</span></div>
        <div><b>{{ n($totalStock) }}</b><span>kg en acopio</span></div>
    </div>
    @can('sales') <a class="btn gold" href="{{ route('shipments.create') }}">+ Nuevo embarque</a> @endcan
</header>

@if (! $selected)
    <div class="card empty-state"><p>No hay embarques registrados.</p>@can('sales') <a class="btn" href="{{ route('shipments.create') }}">Crear el primero</a> @endcan</div>
@else

{{-- Ruta: un carril por embarque --}}
<section class="card route" aria-label="Ruta de los embarques">
    <div class="route-box"><div class="route-grid">
        <div class="route-axis">
            <span></span>
            <div class="axis-track">
                @for ($m = $g0->copy()->startOfMonth()->addMonth(); $m->lte($g1); $m->addMonth())
                    <i style="left:{{ $gp($m) }}%"><em>{{ $m->locale('es')->translatedFormat($m->month === 1 ? 'M y' : 'M') }}</em></i>
                @endfor
            </div>
        </div>
        <div class="route-lanes">
            @if (today()->betweenIncluded($g0, $g1)) <div class="lane-area" aria-hidden="true"><div class="today-line" style="left:{{ $gp(today()) }}%"><span>Hoy</span></div></div> @endif
            @foreach ($shipments as $s)
    @php
        $first = $s->milestones->min('planned_date');
        $last = $s->milestones->max('planned_date');
        $sail = $s->sailsAt();
                    $here = today()->lt($first) ? $first : (today()->gt($last) ? $last : today());
                    $barW = max($gp($last) - $gp($first), 1.5);
                    $seaL = $sail ? min(100, max(0, ($gp($sail) - $gp($first)) / $barW * 100)) : 100;
        $doneCount = $s->milestones->whereNotNull('done_at')->count();
        $total = max(1, $s->milestones->count());
        $stock = $s->stockKg();
    @endphp
                <a class="lane {{ $s->id === $selected->id ? 'on' : '' }}" href="{{ route('shipments.index', ['embarque' => $s->id]) }}" style="--i:{{ $loop->index }}">
                    <div class="lane-label"><b>Embarque {{ $s->number }}</b><small>{{ $s->kg > 0 ? n($stock / $s->kg * 100, 0).' % acopiado' : 'sin volumen' }}</small></div>
                    <div class="lane-track">
                        <div class="lane-bar" style="left:{{ $gp($first) }}%;width:{{ $barW }}%"><u class="sea" style="left:{{ $seaL }}%;width:{{ 100 - $seaL }}%"></u><i style="width:{{ $doneCount / $total * 100 }}%"></i></div>
                        @foreach ($s->milestones as $tm)
                            @if ($tm->done_at || $tm->planned_date->lte(today()))
                                <b class="tick-boat {{ $tm->state()[1] }}" style="left:{{ $gp($tm->planned_date) }}%" title="{{ $tm->number }}. {{ $tm->name }} · {{ $tm->planned_date->format('d/m/Y') }} · {{ $tm->state()[0] }}"><svg><use href="#i-boat"/></svg></b>
                            @else
                                <b class="tick {{ $tm->state()[1] }}" style="left:{{ $gp($tm->planned_date) }}%" title="{{ $tm->number }}. {{ $tm->name }} · {{ $tm->planned_date->format('d/m/Y') }}"></b>
                            @endif
                        @endforeach
                        @if ($sail) <span class="lane-flag" style="left:{{ $gp($sail) }}%" title="Salida del barco · {{ $sail->format('d/m/Y') }}"><em>{{ $sail->lte(today()) ? 'Zarpó' : 'Sale' }} {{ $dm($sail) }}</em></span> @endif
                        <span class="lane-ship" style="left:{{ $gp($sail ?? $here) }}%" title="Embarque {{ $s->number }} · salida del barco{{ $sail ? ' · '.$sail->format('d/m/Y') : '' }}"><svg><use href="#i-ship"/></svg></span>
                    </div>
                </a>
            @endforeach
        </div>
    </div></div>
    <div class="route-legend"><span><svg class="lg-ship"><use href="#i-ship"/></svg>Salida del barco</span><span><i class="lg-sea"></i>Travesía y llegada</span><span class="boat-key"><svg><use href="#i-boat"/></svg>Hito ya pasado</span><span><i class="lg-today"></i>Hoy</span></div>
</section>

@php
    $sail = $selected->sailsAt();
    $days = $sail ? today()->diffInDays($sail, false) : null;
    $stock = $selected->stockKg();
    $pct = $selected->kg > 0 ? $stock / $selected->kg * 100 : null;
    $missing = max(0, $selected->kg - $stock);
    $doneCount = $all->whereNotNull('done_at')->count();
    $next = $all->first(fn ($m) => ! $m->done_at);
@endphp

{{-- Embarque elegido --}}
@php
    $late = $all->filter(fn ($m) => ! $m->done_at && $m->planned_date->lt(today()));
@endphp
@if ($late->isNotEmpty())
    <div class="flash warn late-alert"><div><strong>{{ $late->count() }} {{ $late->count() === 1 ? 'hito atrasado' : 'hitos atrasados' }} en el embarque {{ $selected->number }}.</strong>
        El más antiguo: «{{ $late->sortBy('planned_date')->first()->name }}» ({{ $late->sortBy('planned_date')->first()->planned_date->format('d/m/Y') }}). Márquelo como cumplido o ajuste su fecha.</div></div>
@endif
<section class="ship-panel">
    <div class="card ring-card">
        <svg class="ring" viewBox="0 0 120 120" role="img" aria-label="Acopio {{ $pct === null ? 'sin volumen' : n($pct, 1).' %' }}">
            <circle class="ring-bg" cx="60" cy="60" r="52"/>
            @if ($pct !== null) <circle class="ring-fill" cx="60" cy="60" r="52" stroke-dasharray="{{ min(100, $pct) * 3.2673 }} 999" transform="rotate(-90 60 60)"/> @endif
            <text x="60" y="62" class="ring-num">{{ $pct === null ? '—' : n($pct, 0).'%' }}</text>
            <text x="60" y="80" class="ring-sub">acopio</text>
        </svg>
        <dl class="ring-stats">
            <div><dt>Requerido</dt><dd>{{ n($selected->kg) }} kg</dd></div>
            <div><dt>Acopio</dt><dd>{{ n($stock) }} kg</dd></div>
            <div><dt>Falta</dt><dd>{{ n($missing) }} kg</dd></div>
        </dl>
        <div class="muted">Solo kg exportables @can('lotes.ver') · café sin asignar: <strong>{{ n($unassigned->sum(fn ($l) => $l->exportableKg())) }} kg</strong> ({{ $unassigned->count() }} lotes)@endcan</div>
    </div>

    <div class="card sail-card">
        <small class="sail-label"><span class="mini-ship"><svg><use href="#i-ship"/></svg></span>Embarque {{ $selected->number }} · salida del barco</small>
        <div class="sail-date">{{ $sail?->locale('es')->translatedFormat('d \d\e F, Y') ?? '—' }}</div>
        @if ($days !== null)
            <div class="countdown {{ $days < 0 ? 'past' : ($days <= 14 ? 'soon' : '') }}"><b>{{ abs($days) }}</b> {{ abs($days) === 1 ? 'día' : 'días' }}<span>{{ $days < 0 ? 'desde la salida' : ($days === 0 ? 'sale hoy' : 'para la salida') }}</span></div>
        @endif
        <div class="dots" role="img" aria-label="{{ $doneCount }} de {{ $all->count() }} hitos cumplidos">
            @foreach ($all as $m)<i class="{{ $m->state()[1] }}" title="{{ $m->number }}. {{ $m->name }} · {{ $m->state()[0] }}"></i>@endforeach
        </div>
        <div class="muted">{{ $doneCount }} de {{ $all->count() }} hitos cumplidos</div>
        @can('sales')
            <div class="actions"><a class="btn alt small" href="{{ route('shipments.edit', $selected) }}">Editar embarque</a>
                <form method="post" action="{{ route('shipments.destroy', $selected) }}" onsubmit="return confirm('¿Eliminar el embarque {{ $selected->number }} y sus 20 hitos?')">@csrf @method('DELETE')<button class="danger small">Eliminar</button></form></div>
        @endcan
    </div>

    <div class="card next-card">
        <small>Lo que sigue</small>
        @php
            $pending = $all->whereNull('done_at')->values();
            $overdue = $pending->filter(fn ($m) => $m->planned_date->lt(today()));
        @endphp
        @forelse ($pending->take(4) as $m)
            @php
                [$nt, $nc] = $m->state();
                $d = today()->diffInDays($m->planned_date, false);
            @endphp
            <div class="up {{ $nc ?: 'pending' }}">
                <div><strong>{{ $m->name }}</strong><span class="resp {{ str_contains($m->responsible, '+') ? 'b' : ($m->responsible === 'MTC' ? 'm' : 'c') }}">{{ $m->responsible }}</span></div>
                <small>{{ $m->planned_date->format('d/m/Y') }} · {{ $d < 0 ? 'hace '.abs($d).' d' : ($d === 0 ? 'hoy' : 'en '.$d.' d') }}</small>
            </div>
        @empty
            <div class="next-name">Todos los hitos están cumplidos</div>
        @endforelse
        @if ($pending->count() > 4) <small>y {{ $pending->count() - 4 }} hitos más…</small> @endif
        @if ($selected->notes) <p class="muted">{{ $selected->notes }}</p> @endif
    </div></section>

<h2>Café del embarque {{ $selected->number }}</h2>
<div class="tw"><table>
    <tr><th>Lote</th><th>Productor</th><th>Receta</th>@can('lotes.ver')<th>Estado</th>@endcan<th class="n">Exportable (kg)</th><th>Ficha</th>@can('sales')<th></th>@endcan</tr>
    @forelse ($selected->assigned->sortBy('code') as $l)
        <tr><td>@can('lotes.ver') <a href="{{ route('lots.show', $l) }}">{{ $l->code }}</a> @else {{ $l->code }} @endcan</td><td>{{ $l->producer->name }}</td><td>{{ $l->recipeName() ?? '—' }}</td>
            @can('lotes.ver')<td><span class="tag st-{{ $l->status }}">{{ config('microlotes.lot_statuses.'.$l->status) }}</span></td>@endcan
            <td class="n">@if ($l->received_at && ! in_array($l->status, \App\Models\Lot::EXCLUDED)) {{ $l->exportableKg() === null ? 'sin análisis físico' : n($l->exportableKg(), 1) }} @else <span class="muted">no cuenta</span> @endif</td>
            <td><a class="btn small" href="{{ route('lots.print', $l) }}">Ver ficha</a></td>
            @can('sales')<td><form method="post" action="{{ route('shipments.lots.remove', [$selected, $l]) }}">@csrf @method('DELETE')<button class="alt small">Quitar</button></form></td>@endcan</tr>
    @empty
        <tr><td colspan="7" class="muted">Este embarque aún no tiene lotes asignados.</td></tr>
    @endforelse
    @if ($selected->unanalyzedKg())
        <tr><td colspan="7" class="muted">+ {{ n($selected->unanalyzedKg()) }} kg de pergamino sin análisis físico: no suman hasta tenerlo.</td></tr>
    @endif
</table></div>
@can('sales')
    @if ($unassigned->isNotEmpty())
        <form method="post" action="{{ route('shipments.lots.add', $selected) }}" class="card filters">@csrf
            <div><label for="lot_id">Asignar un lote a este embarque</label>
                <select name="lot_id" id="lot_id" required><option value="">— Seleccione —</option>@foreach ($unassigned as $l)<option value="{{ $l->id }}">{{ $l->code }} · {{ $l->producer->name }} · {{ $l->recipeName() ?? 'sin receta' }} · {{ n($l->exportableKg(), 1) }} kg</option>@endforeach</select></div>
            <button>Asignar</button>
        </form>
    @endif
@endcan

<h2>Fases <span class="muted">· {{ $start->format('d/m/Y') }} → {{ $end->format('d/m/Y') }}</span></h2>
<div class="card phases">
    <div class="legend">
        <span><i class="g-ok"></i>Cumplida</span><span><i class="g-now"></i>En curso</span><span><i class="g-late"></i>Atrasada</span><span><i class="g-next"></i>Pendiente</span>
        <span><b class="hm-key"></b>Hito por venir</span><span class="boat-key"><svg><use href="#i-boat"/></svg>Hito ya pasado</span><span><i class="g-today"></i>Hoy</span>
    </div>
    <div class="ph-box"><div class="ph">
        <div class="ph-head"><span></span>
            <div class="ph-axis">
                @for ($m = $start->copy()->startOfMonth()->addMonth(); $m->lte($end); $m->addMonth())
                    <i style="left:{{ $pc($m) }}%"><em>{{ $m->locale('es')->translatedFormat($m->month === 1 ? 'M y' : 'M') }}</em></i>
                @endfor
            </div>
        </div>
        <div class="ph-body">
            <div class="ph-grid" aria-hidden="true">
                @for ($m = $start->copy()->startOfMonth()->addMonth(); $m->lte($end); $m->addMonth())<i style="left:{{ $pc($m) }}%"></i>@endfor
                @if (today()->betweenIncluded($start, $end)) <div class="ph-today" style="left:{{ $pc(today()) }}%"><span>Hoy</span></div> @endif
            </div>
            
            @foreach (\App\Models\Shipment::PHASES as $n => [$name, $firstNo, $lastNo])
                @php
                    $items = $all->whereBetween('number', [$firstNo, $lastNo])->values();
                    $from = $items->min('planned_date');
                    $to = $items->max('planned_date');
                    $doneN = $items->whereNotNull('done_at')->count();
                    $allDone = $doneN === $items->count();
                    $late = ! $allDone && $to->lt(today());
                    $state = $allDone ? 'g-ok' : ($late ? 'g-late' : ($from->lte(today()) ? 'g-now' : 'g-next'));
                    $label = $allDone ? 'Cumplida' : ($late ? 'Atrasada' : ($from->lte(today()) ? 'En curso' : 'Pendiente'));
                    $left = $pc($from);
                    $width = max($pc($to) - $left, 1.4);
                    $days = $from->diffInDays($to) + 1;
                @endphp
                <div class="ph-row" style="--i:{{ $n }}">
                    <div class="ph-label">
                        <span class="g-n {{ $state }}">{{ $allDone ? '✓' : $n + 1 }}</span>
                        <span class="ph-name">{{ $name }}
                            <small>{{ $firstNo === $lastNo ? 'Hito '.$firstNo : 'Hitos '.$firstNo.'–'.$lastNo }} · {{ $items->pluck('responsible')->unique()->implode(' / ') }}</small>
                            <em class="ph-pill {{ $state }}">{{ $label }} · {{ $doneN }}/{{ $items->count() }}</em></span>
                    </div>
                    <div class="ph-track">
                        <div class="ph-bar {{ $state }}" style="left:{{ $left }}%;width:{{ $width }}%" title="{{ $name }}">
                            <i class="ph-fill" style="width:{{ $items->count() ? $doneN / $items->count() * 100 : 0 }}%"></i>
                        </div>
                        @foreach ($items as $m)
                            @if ($m->done_at || $m->planned_date->lte(today()))
                                <b class="hm-boat {{ $m->state()[1] }}" style="left:{{ $pc($m->planned_date) }}%" title="{{ $m->number }}. {{ $m->name }} · {{ $m->planned_date->format('d/m/Y') }} · {{ $m->state()[0] }}"><svg><use href="#i-boat"/></svg></b>
                            @else
                                <b class="hm {{ $m->state()[1] }}" style="left:{{ $pc($m->planned_date) }}%" title="{{ $m->number }}. {{ $m->name }} · {{ $m->planned_date->format('d/m/Y') }} · {{ $m->state()[0] }}"></b>
                            @endif
                        @endforeach
                        <span class="ph-text" style="{{ $left + $width < 62 ? 'left:calc('.($left + $width).'% + 14px)' : 'right:calc('.(100 - $left).'% + 14px)' }}">
                            <b>{{ $firstNo === $lastNo ? $dm($from) : $dm($from).' → '.$dm($to) }}</b><small>{{ $days }} {{ $days === 1 ? 'día' : 'días' }}</small></span>
                    </div>
                </div>
            @endforeach
        </div>
    </div></div>
</div>
<div class="top"><h2 style="margin:0">Hitos y fechas</h2>
    <form class="filters" action="{{ route('shipments.index') }}" style="margin:0">
        <input type="hidden" name="embarque" value="{{ $selected->id }}">
        <div><label for="responsable">Responsable</label><select name="responsable" id="responsable" onchange="this.form.submit()"><option value="">Todos</option>@foreach ($responsibles as $r)<option @selected($who === $r)>{{ $r }}</option>@endforeach</select></div>
    </form>
</div>
@php
    $open = $milestones->filter(fn ($m) => ! $m->done_at);
    $closed = $milestones->filter(fn ($m) => (bool) $m->done_at);
    $row = function ($m) use ($who) { return compact('m', 'who'); };
@endphp
<ol class="ms-list">
    @forelse ($open as $m)
        @include('partials.milestone', ['m' => $m, 'who' => $who])
    @empty
        <li class="card empty-state" style="margin:0"><p>No hay hitos pendientes{{ $who ? ' para '.$who : '' }}. ¡Todo al día!</p></li>
    @endforelse
</ol>
@if ($closed->isNotEmpty())
    <details class="done-box"><summary>Hitos cumplidos ({{ $closed->count() }})</summary>
        <ol class="ms-list">@foreach ($closed as $m) @include('partials.milestone', ['m' => $m, 'who' => $who]) @endforeach</ol>
    </details>
@endif
@can('sales')
<p class="muted">Las fechas estimadas vienen del plan. «Cumplido hoy» registra la fecha de hoy; en «Fechas» puede escribir otra fecha real o cambiar la estimada.</p>
@else
<p class="muted">Las fechas son estimadas del plan; los hitos cumplidos se marcan con la fecha real.</p>
@endcan
@endif
@endsection
