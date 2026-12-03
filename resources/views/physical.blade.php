@extends('layout')
@section('title', 'Análisis físico · '.$lot->code)
@section('content')
@php
    use App\Models\PhysicalAnalysis as PA;
    $read = $analysis->exists;
    $grid = $read ? ($analysis->grid ?? []) : old('grid', []);
    $show = fn ($v) => $v === null || $v === '' ? '' : (is_numeric($v) ? str_replace('.', ',', (string) (float) $v) : $v);
    // Casilla del formato: texto al consultar, campo al diligenciar.
    $cell = function (string $name, $value, string $extra = 'inputmode="decimal"') use ($read) {
        if ($read) {
            return '<span class="val">'.e($value).'</span>';
        }
        $id = trim(str_replace(['[', ']'], ['_', ''], $name), '_');

        return '<input type="text" name="'.e($name).'" id="'.e($id).'" value="'.e($value).'" '.$extra.' autocomplete="off">';
    };
    $field = fn (string $name, string $extra = 'inputmode="decimal"') => $cell($name, $read ? $show($analysis->{$name}) : old($name, $show($analysis->{$name})), $extra);
    $text = fn (string $name) => $cell($name, $read ? $analysis->{$name} : old($name, $analysis->{$name}), '');
    $totals = PA::totals($grid && ! $read ? array_map(fn ($r) => array_map(fn ($v) => str_replace(',', '.', (string) $v), (array) $r), $grid) : $grid);
    $sound = $read ? (float) $analysis->exportable_g : $totals['sound'];
    $pasilla = $read ? $analysis->defects_g : $totals['pasilla'];
    $num = fn ($v, int $d = 2) => $v === null || ! (float) $v ? '' : str_replace('.', ',', (string) round((float) $v, $d));
    $product = $lot->techSheet?->process_name ?: trim(config('microlotes.processes.'.$lot->process).' '.$lot->recipe);
@endphp
<div class="top"><h1>Análisis físico · {{ $lot->code }}</h1>
    <div class="actions">@if ($read) <button type="button" onclick="print()">Imprimir / PDF</button> @endif <a class="btn alt small" href="{{ route('lots.show', $lot) }}#fisico">← Volver</a></div>
</div>

<form method="post" action="{{ route('physical.store', $lot) }}" class="card sheet" data-physical>
    @unless ($read) @csrf @endunless

    <div class="sheet-scroll">
    <table class="box head">
        <tr><td rowspan="2" class="brandcell">@include('partials.logo') <b>coocentral</b></td><th>CALIDADES</th><th>VIGENCIA</th><td class="c">mar-23</td></tr>
        <tr><th>REGISTRO ANALISIS ESPECIALES</th><th>VERSIÓN</th><td class="c">1</td></tr>
    </table>

    <table class="box">
        <tr><td colspan="2"><b>Producto</b> <span class="val">{{ $product ?: '—' }}</span></td><td colspan="4"><b>Productor</b> <span class="val">{{ $lot->producer->name }}</span></td></tr>
        <tr><td colspan="2"><label><b>Remisión</b> {!! $text('remission_number') !!}</label></td>
            <td colspan="2"><label><b>Fecha</b> @if ($read) <span class="val">{{ $analysis->analyzed_at->format('d-m-Y') }}</span> @else <input type="date" name="analyzed_at" value="{{ old('analyzed_at', $analysis->analyzed_at->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required> @endif</label></td>
            <td colspan="2"><b>Peso Lote Kg</b> <span class="val">{{ $show($lot->parchment_kg) ?: '—' }}</span></td></tr>
    </table>

    <table class="box">
        <tr><td><label><b>Humedad %</b> {!! $field('humidity') !!}</label></td><td><label><b>AW %</b> {!! $field('water_activity') !!}</label></td><td><label><b>Muestra gr</b> {!! $field('sample_g') !!}</label></td></tr>
    </table>

    <table class="box">
        <tr><td><label><b>Granos Pelados gr</b> {!! $field('peeled_g') !!}</label></td><td><label><b>Almendra Total gr</b> {!! $field('almond_g') !!}</label></td><td><label><b>Equipo de Trilla</b> {!! $text('huller') !!}</label></td></tr>
        <tr><td><label><b>Granos sin trillar gr</b> {!! $field('unthreshed_g') !!}</label></td><td><label><b>Materia extraña gr</b> {!! $field('foreign_g') !!}</label></td><td><label><b>Cual:</b> {!! $text('foreign_what') !!}</label></td></tr>
    </table>

    <table class="box grid-table">
        <tr><th rowspan="2" colspan="2" class="l">Norma</th>@foreach (PA::DEFECTS as $group => $defects)<th colspan="{{ $group === '2do Grupo' ? 5 : 4 }}">{{ $group }}</th>@endforeach</tr>
        <tr>@foreach (PA::DEFECTS as $defects)@foreach ($defects as $label)<th colspan="2">{{ $label }}</th>@endforeach @endforeach<th>Pasilla</th></tr>
        <tr><th>Mallas</th><th>Alm Sana</th>@foreach (PA::defectKeys() as $d)<th>Gr</th><th>Granos</th>@endforeach<th>Gr</th></tr>
        @foreach (PA::MESHES as $mesh)
            <tr data-mesh="{{ $mesh }}" @if (in_array($mesh, PA::SOUND_MESHES)) data-sound @endif>
                <th>{{ $mesh }}</th>
                <td>{!! $cell("grid[$mesh][sana]", $show($grid[$mesh]['sana'] ?? null), 'inputmode="decimal" data-col="sana" aria-label="Almendra sana malla '.$mesh.'"') !!}</td>
                @foreach (PA::DEFECTS as $defects)
                    @foreach ($defects as $d => $label)
                        <td>{!! $cell("grid[$mesh][{$d}_g]", $show($grid[$mesh][$d.'_g'] ?? null), 'inputmode="decimal" data-col="'.$d.'_g" aria-label="'.$label.' gramos malla '.$mesh.'"') !!}</td>
                        <td>{!! $cell("grid[$mesh][{$d}_n]", $show($grid[$mesh][$d.'_n'] ?? null), 'inputmode="numeric" data-col="'.$d.'_n" aria-label="'.$label.' granos malla '.$mesh.'"') !!}</td>
                    @endforeach
                @endforeach
                <td class="c" data-pasilla>{{ $num(PA::rowPasilla(array_map(fn ($v) => str_replace(',', '.', (string) $v), $grid[$mesh] ?? []))) }}</td>
            </tr>
        @endforeach
        <tr class="total"><th>Total</th><td class="c" data-total="sana">{{ $num($sound) }}</td>
            @foreach (PA::defectKeys() as $d)
                @foreach (['g', 'n'] as $unit)
                    <td class="c" data-total="{{ $d }}_{{ $unit }}">{{ $num(array_sum(array_map(fn ($r) => (float) str_replace(',', '.', (string) ($r[$d.'_'.$unit] ?? 0)), $grid))) }}</td>
                @endforeach
            @endforeach
            <td class="c" data-total="pasilla">{{ $num($pasilla) }}</td></tr>
    </table>

    <table class="box summary">
        <tr><td class="blank"></td><th>gr</th><th>%</th><th>FR</th></tr>
        <tr><th class="l">Almendra sana</th><td class="c" data-sum="sound">{{ $num($sound) }}</td>
            <td class="c" data-sum="sound-pct">{{ $num($read ? $analysis->pctOfAlmond($sound) : null) }}</td>
            <td class="c" data-sum="factor">{{ $read ? $num($analysis->factor) : '' }}</td></tr>
        <tr><th class="l">Pasilla</th><td class="c" data-sum="pasilla">{{ $num($pasilla) }}</td>
            <td class="c" data-sum="pasilla-pct">{{ $num($read ? $analysis->pctOfAlmond($pasilla === null ? null : (float) $pasilla) : null) }}</td><td class="blank"></td></tr>
    </table>

    <label class="signature"><b>Analizado por:</b> {!! $text('analyst') !!}</label>
    </div>

    @unless ($read)
        <div class="form-actions">
            <button>Guardar</button> <a class="btn alt" href="{{ route('lots.show', $lot) }}">Cancelar</a>
            <span class="muted">Obligatorios: fecha, humedad, muestra, almendra sana y analista. Totales, pasilla, % y factor se calculan solos.</span>
        </div>
    @endunless
</form>
@endsection
