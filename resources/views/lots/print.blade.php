{{-- Informe del lote: página independiente pensada para imprimir o guardar como PDF en tamaño carta. --}}
@php
    use App\Models\PhysicalAnalysis as PA;
    $t = $lot->techSheet;
    $p = $lot->physical();
    $s = $lot->sensory();
    $staff = ! auth()->user()->isGrower();
    $client = auth()->user()->role === 'cliente';
    // Número sin ceros sobrantes, con coma decimal.
    $num = function ($v, string $unit = '') {
        if ($v === null || $v === '') { return '—'; }
        $text = number_format((float) $v, 2, ',', '.');

        return rtrim(rtrim($text, '0'), ',').($unit ? ' '.$unit : '');
    };
    $date = fn ($v) => $v?->format('d/m/Y') ?? '—';
    $val = fn ($v) => $v === null || $v === '' ? '—' : $v;
    $place = collect([$lot->farm?->village, $lot->farm?->municipality])->filter()->implode(', ');
    $process = trim(config('microlotes.processes.'.$lot->process).' '.$lot->recipe);
    $photos = $lot->files->groupBy('category');
    $section = 0;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Informe {{ $lot->code }} · {{ $lot->producer->name }}</title>
<style>
    @page{size:letter;margin:12mm}
    *{box-sizing:border-box;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    body{margin:0;background:#e9e5dc;color:#1c2723;font:12.5px/1.5 "Segoe UI",system-ui,Arial,sans-serif}
    .toolbar{display:flex;gap:10px;justify-content:center;padding:14px}
    .toolbar a,.toolbar button{font:600 13px "Segoe UI",Arial,sans-serif;padding:9px 18px;border-radius:8px;border:1px solid #17644d;background:#17644d;color:#fff;cursor:pointer;text-decoration:none}
    .toolbar a{background:#fff;color:#0f4a38}
    .report{max-width:216mm;margin:0 auto 30px;background:#fff;padding:12mm;box-shadow:0 8px 30px rgba(0,0,0,.14)}
    .cover{background:#12231d;color:#fff;border-radius:12px;padding:22px 24px;border-bottom:5px solid #c8872b;display:flex;justify-content:space-between;gap:20px;align-items:center}
    .cover small{display:block;color:#d9b077;text-transform:uppercase;letter-spacing:.16em;font-size:10px;font-weight:700}
    .cover h1{margin:6px 0 2px;font-size:24px;line-height:1.2}
    .cover p{margin:0;color:#b9d3c8}
    .code{text-align:right;white-space:nowrap}.code b{display:block;font-size:19px}.code span{color:#b9d3c8;font-size:11px}
    .kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:14px 0 4px}
    .kpis div{background:#f6f4ef;border:1px solid #e6e1d6;border-radius:10px;padding:10px 12px;text-align:center}
    .kpis span{display:block;color:#64736c;font-size:10px;text-transform:uppercase;letter-spacing:.07em;font-weight:700}
    .kpis b{font-size:21px;color:#17644d}
    h2{display:flex;align-items:center;gap:9px;font-size:14px;margin:20px 0 9px;padding-bottom:6px;border-bottom:2px solid #17644d;break-after:avoid}
    h2 i{width:22px;height:22px;border-radius:50%;background:#17644d;color:#fff;font-style:normal;font-size:11px;display:grid;place-items:center}
    h3{font-size:12px;margin:12px 0 6px;color:#6b4a35;text-transform:uppercase;letter-spacing:.06em;break-after:avoid}
    .data{display:grid;grid-template-columns:repeat(3,1fr);gap:1px;background:#e6e1d6;border:1px solid #e6e1d6;border-radius:8px;overflow:hidden}
    .data div{background:#fff;padding:7px 10px;break-inside:avoid;min-width:0;overflow-wrap:anywhere}
    .data .full{grid-column:1/-1}.data .rest2{grid-column:span 2}
    dt{color:#64736c;font-size:10px;text-transform:uppercase;letter-spacing:.05em}dd{margin:0;font-weight:600}
    table{width:100%;border-collapse:collapse;font-size:11px;break-inside:avoid}
    th,td{border:1px solid #d3ccbd;padding:4px 5px;text-align:center}
    th{background:#f1ede4;font-weight:700}
    tr.total td,tr.total th{background:#e6f1ec;font-weight:700}
    .cup{display:flex;gap:14px;align-items:stretch;break-inside:avoid}
    .score{background:#12231d;color:#fff;border-radius:12px;padding:14px 22px;text-align:center;display:flex;flex-direction:column;justify-content:center}
    .score b{font-size:36px;line-height:1.1;color:#e3ab5c}.score span{font-size:10px;text-transform:uppercase;letter-spacing:.12em}
    .cup .data{flex:1}
    .bars{display:grid;grid-template-columns:repeat(2,1fr);gap:5px 22px;margin-top:10px;break-inside:avoid}
    .bars div{display:grid;grid-template-columns:120px 1fr 34px;gap:8px;align-items:center;font-size:11px}
    .bars i{display:block;height:7px;background:#ece8de;border-radius:6px;overflow:hidden}.bars i u{display:block;height:100%;background:#c8872b}
    .quote{margin:10px 0 0;padding:10px 14px;background:#fdf6e8;border-left:4px solid #c8872b;border-radius:6px;break-inside:avoid}
    .gallery{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
    .gallery figure{margin:0;border:1px solid #e6e1d6;border-radius:10px;padding:6px;break-inside:avoid}
    .gallery img{display:block;width:100%;height:62mm;object-fit:contain;background:#f6f4ef;border-radius:6px}
    figcaption{text-align:center;color:#64736c;font-size:10.5px;padding-top:5px}
    .certificate{margin:12px 0 0;text-align:center;break-inside:avoid}
    .certificate img{display:block;width:auto;max-width:100%;max-height:175mm;margin:0 auto;border:1px solid #d3ccbd;border-radius:6px}
    .toolbar button:disabled{opacity:.6;cursor:progress}
    .empty{color:#64736c;background:#f6f4ef;border-radius:8px;padding:9px 12px;margin:0}
    .signatures{display:grid;grid-template-columns:repeat(3,1fr);gap:26px;margin-top:52px;break-inside:avoid}
    .signatures div{border-top:1px solid #333;padding-top:5px;text-align:center;font-size:11px}
    footer{margin-top:22px;border-top:1px solid #e6e1d6;padding-top:8px;color:#64736c;font-size:10px;display:flex;justify-content:space-between;gap:10px}
    @media screen and (max-width:700px){.report{padding:14px}.kpis,.data,.gallery,.bars{grid-template-columns:repeat(2,1fr)}.data div{grid-column:auto}.cover,.cup{flex-direction:column;align-items:stretch}.code{text-align:left}table{display:block;overflow-x:auto}}
    @media print{body{background:#fff}.toolbar{display:none}.report{max-width:none;margin:0;padding:0;box-shadow:none}}
</style>
</head>
<body>
<div class="toolbar"><button type="button" data-print onclick="window.print()">Imprimir / Guardar PDF</button><a href="{{ $client ? route('shipments.index') : route('lots.show', $lot) }}">{{ $client ? 'Volver al calendario' : 'Volver al lote' }}</a></div>
<main class="report">
    <header class="cover">
        <div>
            <small>Coocentral · Programa de Microlotes</small>
            <h1>{{ $lot->producer->name }}</h1>
            <p>{{ collect([$lot->farm ? 'Finca '.$lot->farm->name : null, $place])->filter()->implode(' · ') ?: 'Finca sin registrar' }}</p>
        </div>
        <div class="code"><span>Informe del lote</span><b>{{ $lot->code }}</b><span>{{ config('microlotes.lot_statuses.'.$lot->status) }}</span></div>
    </header>

    <div class="kpis">
        <div><span>Pergamino</span><b>{{ $num($lot->parchment_kg, 'kg') }}</b></div>
        <div><span>Factor</span><b>{{ $num($lot->factor()) }}</b></div>
        <div><span>Puntaje SCA</span><b>{{ $num($lot->score()) }}</b></div>
        <div><span>Humedad</span><b>{{ $num($p?->humidity ?? $t?->humidity, '%') }}</b></div>
    </div>

    <h2><i>{{ ++$section }}</i>Información del lote</h2>
    <dl class="data">
        <div><dt>Productor / responsable</dt><dd>{{ $lot->producer->name }}</dd></div>
        @unless ($client)<div><dt>Cédula</dt><dd>{{ $val($lot->producer->document) }}</dd></div>@endunless
        <div><dt>Finca</dt><dd>{{ $val($lot->farm?->name) }}</dd></div>
        <div><dt>Vereda / municipio</dt><dd>{{ $val($place) }}</dd></div>
        <div><dt>Variedad</dt><dd>{{ $val($lot->variety?->name) }}</dd></div>
        <div><dt>Proceso</dt><dd>{{ $val($process) }}</dd></div>
        <div><dt>Fecha de recepción</dt><dd>{{ $date($lot->received_at) }}</dd></div>
        <div><dt>Exportable estimado</dt><dd>{{ $num($lot->exportableKg(), 'kg') }}</dd></div>
        @unless ($client)<div><dt>Cliente destino</dt><dd>{{ $val($lot->customer?->name) }}</dd></div>@endunless
    </dl>

    <h2><i>{{ ++$section }}</i>Ficha técnica del proceso</h2>
    @if ($t)
        <h3>Cereza y fermentación</h3>
        <dl class="data">
            <div><dt>Nombre del proceso</dt><dd>{{ $val($t->process_name) }}</dd></div>
            <div><dt>Cereza utilizada</dt><dd>{{ $num($t->cherry_kg, 'kg') }}</dd></div>
            <div><dt>Brix de entrada</dt><dd>{{ $num($t->brix_in, '°Bx') }}</dd></div>
            <div><dt>Fecha de inicio</dt><dd>{{ $date($t->ferment_start) }}</dd></div>
            <div><dt>Lugar de fermentación</dt><dd>{{ $val($t->ferment_place) }}</dd></div>
            <div><dt>Duración</dt><dd>{{ $num($t->ferment_hours, 'horas') }}</dd></div>
            <div><dt>pH final</dt><dd>{{ $num($t->ph_final) }}</dd></div>
            <div class="rest2"><dt>Brix final</dt><dd>{{ $num($t->brix_post, '°Bx') }}</dd></div>
        </dl>
        <h3>Secado y resultado</h3>
        <dl class="data">
            <div><dt>Técnica de secado</dt><dd>{{ $val($t->drying_technique) }}</dd></div>
            <div><dt>Lugar de secado</dt><dd>{{ $val($t->drying_place) }}</dd></div>
            <div><dt>Duración del secado</dt><dd>{{ $num($t->drying_days, 'días') }}</dd></div>
            <div><dt>Fecha de finalización</dt><dd>{{ $date($t->finished_at) }}</dd></div>
            <div><dt>Cereza seca / pergamino</dt><dd>{{ $num($t->output_kg, 'kg') }}</dd></div>
            <div><dt>Humedad final</dt><dd>{{ $num($t->humidity, '%') }}</dd></div>
            @if ($t->comments) <div class="full"><dt>Comentarios</dt><dd style="white-space:pre-line">{{ $t->comments }}</dd></div> @endif
        </dl>
    @else
        <p class="empty">La ficha técnica aún no se ha diligenciado.</p>
    @endif

    <h2><i>{{ ++$section }}</i>Análisis físico</h2>
    @if ($p)
        <dl class="data">
            <div><dt>Fecha</dt><dd>{{ $date($p->analyzed_at) }}</dd></div>
            <div><dt>Analizado por</dt><dd>{{ $p->analyst }}</dd></div>
            <div><dt>Muestra</dt><dd>{{ $num($p->sample_g, 'g') }}</dd></div>
            <div><dt>Almendra total</dt><dd>{{ $num($p->almond_g, 'g') }}</dd></div>
            <div><dt>Almendra sana</dt><dd>{{ $num($p->exportable_g, 'g') }}@if ($p->pctOfAlmond((float) $p->exportable_g) !== null) · {{ $num($p->pctOfAlmond((float) $p->exportable_g), '%') }}@endif</dd></div>
            <div><dt>Pasilla</dt><dd>{{ $num($p->defects_g, 'g') }}@if ($p->defects_g !== null && $p->pctOfAlmond((float) $p->defects_g) !== null) · {{ $num($p->pctOfAlmond((float) $p->defects_g), '%') }}@endif</dd></div>
            <div><dt>Factor de rendimiento</dt><dd>{{ $num($p->factor) }}</dd></div>
            <div><dt>Humedad</dt><dd>{{ $num($p->humidity, '%') }}</dd></div>
            <div><dt>AW</dt><dd>{{ $num($p->water_activity, '%') }}</dd></div>
        </dl>
        @if ($p->grid)
            <h3>Granulometría y defectos</h3>
            <table>
                <tr><th rowspan="2">Malla</th><th rowspan="2">Alm. sana (g)</th>@foreach (PA::DEFECTS as $defects)@foreach ($defects as $label)<th colspan="2">{{ $label }}</th>@endforeach @endforeach<th rowspan="2">Pasilla (g)</th></tr>
                <tr>@foreach (PA::defectKeys() as $d)<th>g</th><th>granos</th>@endforeach</tr>
                @foreach (PA::MESHES as $mesh)
                    @php($row = $p->grid[$mesh] ?? [])
                    <tr><th>{{ $mesh }}</th><td>{{ $num($row['sana'] ?? null) }}</td>
                        @foreach (PA::defectKeys() as $d)<td>{{ $num($row[$d.'_g'] ?? null) }}</td><td>{{ $num($row[$d.'_n'] ?? null) }}</td>@endforeach
                        <td>{{ $num(PA::rowPasilla($row) ?: null) }}</td></tr>
                @endforeach
                <tr class="total"><th>Total</th><td>{{ $num($p->exportable_g) }}</td>
                    @foreach (PA::defectKeys() as $d)@foreach (['g', 'n'] as $unit)<td>{{ $num(collect($p->grid)->sum(fn ($r) => (float) ($r[$d.'_'.$unit] ?? 0)) ?: null) }}</td>@endforeach @endforeach
                    <td>{{ $num($p->defects_g) }}</td></tr>
            </table>
        @endif
    @else
        <p class="empty">Sin análisis físico registrado.</p>
    @endif

    <h2><i>{{ ++$section }}</i>Catación</h2>
    @if ($s)
        <div class="cup">
            <div class="score"><span>Puntaje SCA</span><b>{{ number_format((float) $s->score, 2, ',', '.') }}</b></div>
            <dl class="data">
                <div><dt>Muestra</dt><dd>{{ $s->sample_number ? '#'.$s->sample_number : '—' }}</dd></div>
                <div><dt>Fecha</dt><dd>{{ $date($s->cupped_at) }}</dd></div>
                <div><dt>Catador</dt><dd>{{ $s->cupper }}</dd></div>
                <div class="full"><dt>Certificado</dt><dd>
                    @if ($s->certificate_path && auth()->user()->allows('certificados'))
                        <a href="{{ route('sensory.certificate', $s) }}" target="_blank">Abrir certificado de catación</a>
                    @else
                        {{ $s->certificate_path ? 'Archivado en el sistema' : '—' }}
                    @endif
                </dd></div>
            </dl>
        </div>
        @if (collect($s->only(array_keys(\App\Models\SensoryAnalysis::ATTRIBUTES)))->filter()->isNotEmpty())
            <div class="bars">
                @foreach (\App\Models\SensoryAnalysis::ATTRIBUTES as $field => $label)
                    <div><span>{{ $label }}</span><i><u style="width:{{ min(100, (float) $s->{$field} * 10) }}%"></u></i><b>{{ $num($s->{$field}) }}</b></div>
                @endforeach
            </div>
        @endif
        @if ($s->profile) <p class="quote"><strong>Perfil de taza:</strong> {{ $s->profile }}</p> @endif
        @if ($s->certificate_path && auth()->user()->allows('certificados'))
            @php($isImage = preg_match('/\.(jpe?g|png)$/i', $s->certificate_path))
            <figure class="certificate" @unless ($isImage) data-certificate="{{ route('sensory.certificate', $s) }}" @endunless>
                <a href="{{ route('sensory.certificate', $s) }}" target="_blank">@if ($isImage) <img src="{{ route('sensory.certificate', $s) }}" alt="Certificado de catación"> @else Cargando certificado… @endif</a>
                <figcaption>Certificado de catación</figcaption>
            </figure>
        @endif
    @else
        <p class="empty">Sin catación registrada.</p>
    @endif

    <h2><i>{{ ++$section }}</i>Registro fotográfico</h2>
    @if ($lot->files->isEmpty())
        <p class="empty">Sin fotografías.</p>
    @else
        <div class="gallery">
            @foreach (config('microlotes.file_categories') as $category => $label)
                @foreach ($photos->get($category, []) as $file)
                    <figure><img src="{{ route('files.show', $file) }}" alt="{{ $label }}"><figcaption>{{ $label }}</figcaption></figure>
                @endforeach
            @endforeach
        </div>
    @endif

    <div class="signatures"><div>Productor / responsable</div><div>Quien recibe</div><div>Verificó calidad</div></div>
    <footer><span>Coocentral · Programa de Microlotes · {{ $lot->code }}</span><span>Generado el {{ now()->format('d/m/Y H:i') }} por {{ auth()->user()->name }}</span></footer>
</main>
<script type="module" src="{{ asset('report.js') }}?v={{ filemtime(public_path('report.js')) }}"></script>
</body>
</html>
