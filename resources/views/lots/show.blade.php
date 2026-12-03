@extends('layout')
@section('title', $lot->code)
@section('content')
@php
    $sem = $lot->semaphore();
    $p = $lot->physical();
    $s = $lot->sensory();
    $missing = $lot->missingSheet();
    $purchase = $lot->purchase();
@endphp
<div class="top">
    <h1>Lote {{ $lot->code }} <span class="tag st-{{ $lot->status }}">{{ config('microlotes.lot_statuses.'.$lot->status) }}</span></h1>
    <div class="actions">
        <a class="btn alt" href="{{ route('lots.print', $lot) }}">Informe del lote (PDF)</a>
        @can('lots') <a class="btn alt" href="{{ route('lots.edit', $lot) }}">Editar lote</a> @endcan
        @can('compras.ver') <a class="btn" href="{{ route('purchases.simulator', ['lot_id' => $lot->id, 'calc' => 1]) }}">Calcular precio</a> @endcan
        @can('audit') <a class="btn alt" href="{{ route('audit', ['model' => 'Lot', 'model_id' => $lot->id]) }}">Historial</a> @endcan
    </div>
</div>
@if ($sem && $sem[0] !== 'verde') <div class="flash {{ $sem[0] === 'rojo' ? 'bad' : 'warn' }}"><div><span class="dot {{ $sem[0] }}"></span>{{ implode(' · ', $sem[1]) }}</div></div> @endif

@php
    // Avance del lote: [título, detalle, completado, sección]
    $steps = [
        ['Recepción', $lot->received_at?->format('d/m/Y') ?? 'Pendiente', (bool) $lot->received_at, 'resumen'],
        ['Ficha técnica', $missing ? 'Faltan '.count($missing).' datos' : 'Completa', ! $missing, 'ficha'],
        ['Análisis físico', $p ? 'Factor '.n($p->factor, 2) : 'Pendiente', (bool) $p, 'fisico'],
        ['Catación', $s ? 'SCA '.n($s->score, 2) : 'Pendiente', (bool) $s, 'sensorial'],
    ];
    if (auth()->user()->allows('compras.ver')) {
        $steps[] = ['Compra', $purchase ? ucfirst($purchase->status) : 'Pendiente', (bool) $purchase, 'resumen'];
    }
    $soldKg = $lot->allocations->whereIn('status', ['vendido', 'despachado'])->sum('kg');
    $steps[] = ['Venta', $soldKg ? n($soldKg, 1).' kg' : 'Pendiente', $soldKg > 0, 'comercial'];
    $next = collect($steps)->search(fn ($step) => ! $step[2]);
@endphp
<ol class="steps">
    @foreach ($steps as $i => [$title, $detail, $done, $anchor])
        <li @class(['done' => $done, 'now' => $next === $i])><a href="#{{ $anchor }}"><i>{{ $done ? '✓' : $i + 1 }}</i><span><b>{{ $title }}</b><small>{{ $detail }}</small></span></a></li>
    @endforeach
</ol>

<div class="cols anchor" id="resumen">
    <div class="card"><dl>
        <dt>Productor</dt><dd>@can('productores.ver') <a href="{{ route('producers.show', $lot->producer_id) }}">{{ $lot->producer->name }}</a> @else {{ $lot->producer->name }} @endcan</dd>
        <dt>Finca</dt><dd>{{ $lot->farm ? $lot->farm->name.' · '.collect([$lot->farm->village, $lot->farm->municipality])->filter()->implode(', ') : '—' }}</dd>
        <dt>Variedad / genética</dt><dd>{{ $lot->variety ? $lot->variety->name.' · '.$lot->genetics() : '—' }}</dd>
        <dt>Proceso</dt><dd>{{ config('microlotes.processes.'.$lot->process, 'Sin definir') }} {{ $lot->recipe }}</dd>
        <dt>Compromiso</dt><dd>{{ $lot->commitment ? '#'.$lot->commitment->id.' · '.n($lot->commitment->kg).' kg · '.($lot->commitment->due_date?->format('d/m/Y') ?? 'sin fecha') : '—' }}</dd>
        <dt>Cliente destino</dt><dd>{{ $lot->customer?->name ?? 'Sin identificar' }}</dd>
        <dt>Recepción</dt><dd>{{ $lot->received_at?->format('d/m/Y') ?? 'Pendiente' }}</dd>
        <dt>Ingreso a bodega</dt><dd>{{ $lot->stored_at?->format('d/m/Y') ?? '—' }} @if ($lot->storageDays() !== null) ({{ $lot->storageDays() }} días) @endif</dd>
        <dt>Ubicación</dt><dd>{{ $lot->location ?? '—' }}</dd>
        <dt>Presentación</dt><dd>{{ config('microlotes.presentations.'.$lot->presentation, '—') }}</dd>
        @if ($lot->notes) <dt>Observaciones</dt><dd style="white-space:pre-line">{{ $lot->notes }}</dd> @endif
    </dl></div>
    <div class="card">
        <div class="grid">
            <div><div class="muted">Pergamino</div><div class="kpi">{{ n($lot->parchment_kg) }} kg</div></div>
            <div><div class="muted">Factor</div><div class="kpi">{{ n($lot->factor(), 2) }}</div></div>
            <div><div class="muted">Exportable estimado</div><div class="kpi">{{ n($lot->exportableKg(), 1) }} kg</div></div>
            <div><div class="muted">Disponible</div><div class="kpi">{{ n($lot->availableKg(), 1) }} kg</div></div>
            <div><div class="muted">Puntaje SCA</div><div class="kpi">{{ n($lot->score(), 2) }}</div></div>
        </div>
        @if ($units = $lot->presentations())
            <table style="margin-top:10px">
                <tr><th>Presentación</th><th class="n">Equivalencia</th><th class="n">Unidades completas</th><th class="n">Saldo (kg)</th></tr>
                @foreach ($units as $key => $u)
                    <tr><td>{{ config("microlotes.presentations.$key") }} @if ($key === 'caja') <span class="muted">({{ n($u['unit'], 1) }} kg)</span> @endif</td><td class="n">{{ n($u['exact'], 2) }}</td><td class="n">{{ $u['full'] }}</td><td class="n">{{ n($u['rest'], 2) }}</td></tr>
                @endforeach
            </table>
        @endif
        @can('compras.ver')
            @if ($purchase) <p><strong>Compra {{ $purchase->status }}:</strong> <a href="{{ route('purchases.show', $purchase) }}">$ {{ n($purchase->total) }} COP</a> ({{ n($purchase->price_clb, 2) }} Cnt/lb)</p> @endif
        @endcan
        @can('admin')
            <div class="actions" style="margin:12px 0">
                @if ($lot->deliveryNotice) <a class="btn alt small" href="{{ route('deliveries.edit', $lot->deliveryNotice) }}">Editar ingreso</a> @endif
                @if ($lot->status !== 'anulado')
                    <details><summary>Anular ingreso</summary>
                        <form method="post" action="{{ route('lots.annul', $lot) }}" class="inline" onsubmit="return confirm('¿Anular este ingreso? También se anulan sus compras y ventas.')">@csrf @method('PUT')<input name="reason" placeholder="Motivo" aria-label="Motivo de la anulación" required maxlength="255"><button class="danger small">Anular</button></form>
                    </details>
                @endif
            </div>
        @endcan
        @can('inventory')
            <details><summary>Retener, rechazar o liberar el lote</summary>
                <form method="post" action="{{ route('lots.status', $lot) }}" class="inline" style="margin-top:8px">@csrf @method('PUT')
                    <select name="status" required><option value="retenido">Retener</option><option value="rechazado">Rechazar</option><option value="liberar">Liberar</option></select>
                    <input name="reason" placeholder="Motivo" required maxlength="500"><button class="alt">Aplicar</button>
                </form>
            </details>
        @endcan
    </div>
</div>

<div class="top anchor" id="ficha"><h2>Ficha técnica{!! $missing ? '<span class="tag warn">Incompleta</span>' : '<span class="tag ok">Completa</span>' !!}</h2>
    @can('editSheet', $lot) <a class="btn" href="{{ route('sheet.edit', $lot) }}">Diligenciar ficha</a> @else <span class="muted">La diligencia el caficultor.</span> @endcan
</div>
@if ($missing)
    <div class="flash warn"><strong>Falta para completar la ficha ({{ count($missing) }}):</strong>
        <div class="missing">@foreach ($missing as $item)<span class="tag warn">{{ $item }}</span>@endforeach</div>
    </div>
@endif
@if ($t = $lot->techSheet)
    <div class="card"><dl>
        @foreach (\App\Models\TechSheet::REQUIRED + ['comments' => 'Comentarios'] as $field => $label)
            <dt>{{ $label }}</dt><dd>{{ $t->{$field} instanceof \DateTimeInterface ? $t->{$field}->format('d/m/Y') : ($t->{$field} ?? '—') }}</dd>
        @endforeach
        @if ($t->cherry_kg && $t->output_kg) <dt>Relación entrada / salida</dt><dd>{{ n($t->cherry_kg / $t->output_kg, 2) }} kg de cereza por kg seco</dd> @endif
    </dl></div>
@endif
@include('partials.photos')

<div class="top anchor" id="fisico"><h2>Análisis físico</h2>@can('quality') <a class="btn" href="{{ route('physical.create', $lot) }}">+ Registrar análisis</a> @endcan</div>
<div class="tw"><table>
    <tr><th>Fecha</th><th>Analizado por</th><th class="n">Humedad</th><th class="n">Muestra (g)</th><th class="n">Almendra total (g)</th><th class="n">Almendra sana (g)</th><th class="n">Pasilla (g)</th><th class="n">Factor</th><th></th></tr>
    @forelse ($lot->physicals as $a)
        <tr><td>{{ $a->analyzed_at->format('d/m/Y') }}</td><td>{{ $a->analyst }}</td><td class="n">{{ n($a->humidity, 1) }} %</td><td class="n">{{ n($a->sample_g, 1) }}</td><td class="n">{{ n($a->almond_g, 1) }}</td><td class="n">{{ n($a->exportable_g, 2) }}</td><td class="n">{{ n($a->defects_g, 2) }}</td><td class="n"><strong>{{ n($a->factor, 2) }}</strong></td>
            <td class="actions"><a href="{{ route('physical.show', $a) }}">Ver formato</a> @can('quality') <form method="post" action="{{ route('physical.destroy', $a) }}" onsubmit="return confirm('¿Eliminar el análisis?')">@csrf @method('DELETE')<button class="danger small">Eliminar</button></form> @endcan</td></tr>
    @empty
        <tr><td colspan="9" class="muted">Sin análisis físico.</td></tr>
    @endforelse
</table></div>

<div class="top anchor" id="sensorial"><h2>Análisis sensorial</h2>@can('quality') <a class="btn" href="{{ route('sensory.create', $lot) }}">+ Registrar catación / certificado</a> @endcan</div>
@forelse ($lot->sensories as $a)
    <div class="card">
        <div class="actions"><span class="kpi">{{ n($a->score, 2) }}</span><span>{{ $a->source === 'a-catar' ? 'A-Catar' : ucfirst($a->source) }} @if ($a->sample_number) · muestra #{{ $a->sample_number }} @endif · {{ $a->cupped_at->format('d/m/Y H:i') }} · {{ $a->cupper }}</span>
            @if ($a->certificate_path) <a href="{{ route('sensory.certificate', $a) }}" target="_blank">Ver certificado</a> @endif
            @if ($a->certificate_url) <a href="{{ $a->certificate_url }}" target="_blank" rel="noopener">Certificado en A-Catar</a> @endif
            @can('quality') <form method="post" action="{{ route('sensory.destroy', $a) }}" onsubmit="return confirm('¿Eliminar la catación?')">@csrf @method('DELETE')<button class="danger small">Eliminar</button></form> @endcan
        </div>
        @if (collect($a->only(array_keys(\App\Models\SensoryAnalysis::ATTRIBUTES)))->filter()->isNotEmpty())
            <div class="grid" style="margin-top:8px">
                @foreach (\App\Models\SensoryAnalysis::ATTRIBUTES as $field => $label)
                    <div><div class="muted">{{ $label }}</div>{{ n($a->{$field}, 2) }}<div class="bar"><i style="width:{{ (float) $a->{$field} * 10 }}%"></i></div></div>
                @endforeach
                <div><div class="muted">Defectos</div>{{ n($a->defects, 2) }}</div>
            </div>
        @endif
        @if ($a->profile) <p><strong>Perfil de taza:</strong> {{ $a->profile }}</p> @endif
    </div>
@empty
    <div class="card muted">Sin resultados sensoriales.</div>
@endforelse

<h2 class="anchor" id="comercial">Asignación comercial</h2>
<div class="tw"><table>
    <tr><th>Cliente</th><th class="n">Kg</th><th>Estado</th><th>Presentación</th><th>Reserva</th><th>Venta</th><th>Despacho</th><th>Excepción</th></tr>
    @forelse ($lot->allocations as $a)
        <tr><td>@can('clientes.ver') <a href="{{ route('customers.show', $a->customer_id) }}">{{ $a->customer->name }}</a> @else {{ $a->customer->name }} @endcan</td><td class="n">{{ n($a->kg, 1) }}</td><td><span class="tag">{{ ucfirst($a->status) }}</span></td><td>{{ config('microlotes.presentations.'.$a->presentation, '—') }}</td><td>{{ $a->reserved_at->format('d/m/Y') }}</td><td>{{ $a->sold_at?->format('d/m/Y') ?? '—' }}</td><td>{{ $a->dispatched_at?->format('d/m/Y') ?? '—' }}</td><td>{{ $a->exception_reason }}</td></tr>
    @empty
        <tr><td colspan="8" class="muted">Sin reservas ni ventas.</td></tr>
    @endforelse
</table></div>
@can('sales')
    @if ($lot->availableKg() > 0)
        <form method="post" action="{{ route('allocations.store', $lot) }}" class="card filters">@csrf
            <div><label>Cliente</label><select name="customer_id" required><option value="">— Seleccione —</option>@foreach ($matches as $m)<option value="{{ $m['customer']->id }}" @selected(old('customer_id') == $m['customer']->id)>{{ $m['customer']->name }}{{ $m['ok'] === false ? ' (no cumple)' : ($m['ok'] ? ' (cumple)' : '') }}</option>@endforeach</select></div>
            <div><label>Kg excelso (máx. {{ n($lot->availableKg(), 2) }})</label><input type="number" step="0.01" name="kg" value="{{ old('kg', $lot->availableKg()) }}" required></div>
            <div><label>Precio venta Cnt/lb</label><input type="number" step="0.01" name="sale_clb" value="{{ old('sale_clb') }}"></div>
            <div><label>Presentación</label><select name="presentation"><option value="">—</option>@foreach (config('microlotes.presentations') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div><label>Justificación si no cumple</label><input name="exception_reason" value="{{ old('exception_reason') }}" maxlength="255"></div>
            <button>Reservar</button>
        </form>
    @endif
@endcan

@canany(['clientes.ver', 'sales'])
<h2>Comparación con requisitos de clientes</h2>
<div class="cols">
    @forelse ($matches as $m)
        <div class="card"><strong>{{ $m['customer']->name }}</strong>
            @if ($m['ok'] === null) <p class="muted">Sin requisitos definidos.</p>
            @else
                <span class="tag {{ $m['ok'] ? 'ok' : 'bad' }}">{{ $m['ok'] ? 'Cumple' : 'No cumple' }}</span>
                <table>@foreach ($m['rows'] as $r)<tr><td>{{ $r['ok'] ? '✅' : '❌' }} {{ $r['name'] }}</td><td>{{ $r['wanted'] }}</td><td>{{ $r['got'] }}</td></tr>@endforeach</table>
            @endif
        </div>
    @empty
        <div class="card muted">No hay clientes registrados.</div>
    @endforelse
</div>
@endcanany
@endsection
