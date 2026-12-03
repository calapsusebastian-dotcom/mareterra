@extends('layout')
@section('title', 'Simulador cliente')
@section('content')
<div class="top"><h1>Simulador de venta · Mare Terra 2026-2027</h1></div>
<div class="flash warn">Reproduce el modelo del dashboard entregado por el cliente (precio de <strong>venta</strong>). Es ilustrativo, no es un precio acordado y no interviene en la liquidación al productor.</div>
<div class="card fields">
    <div><label>Receta</label><select id="r"></select></div>
    <div><label>Rango NY</label><select id="ny"><option value="u">Inferior a 200</option><option value="m">200 – 400</option><option value="o">Superior a 400</option></select></div>
    <div><label>Banda de puntaje</label><select id="b"></select></div>
    <div><label>Genética</label><select id="g"><option value="0">V1</option><option value="1">V2</option><option value="2">V3</option></select></div>
    <div><label>Miembro MTCP</label><select id="m"><option value="0">No</option><option value="1">Sí</option></select></div>
    <div><label>TRM</label><input id="trm" type="number" step="0.01" value="{{ $quote?->trm }}"></div>
</div>
<div class="card"><div class="muted">Precio final de venta</div><div class="kpi" id="out">—</div><div class="muted" id="det"></div></div>
<script>
const D = @json($data), $ = id => document.getElementById(id), nf = v => v.toLocaleString('es-CO', {maximumFractionDigits: 0});
const bands = ['LOW 86 – 86,75', 'MIN 87 – 87,75', 'ESTIMADO 88 – 88,75', 'TOP 89 – 90'];
D.procs.forEach((p, i) => $('r').add(new Option(p.name, i)));
function fillBands() {
    const p = D.procs[$('r').value], previous = $('b').value;
    $('b').innerHTML = '';
    bands.forEach((b, i) => { if (i || p.has_low) $('b').add(new Option(b, i)); });
    $('b').add(new Option('DELUX 90+ (precio fijo)', 4));
    $('b').value = [...$('b').options].some(o => o.value === previous) ? previous : '1';
}
function calc() {
    const p = D.procs[$('r').value], band = +$('b').value;
    let price, detail;
    if (band === 4) { price = p.delux; detail = 'Gama Delux: precio fijo, sin sumar NY, genética ni MTCP.'; }
    else {
        const base = p.tiers[$('ny').value][band], gen = p.var[$('g').value], member = $('m').value * p.mtcp;
        if (base === null) { $('out').textContent = 'No aplica'; $('det').textContent = ''; return; }
        price = base + gen + member; detail = `Base ${nf(base)} + genética ${nf(gen)} + MTCP ${nf(member)}`;
    }
    const trm = +$('trm').value;
    $('out').textContent = nf(price) + ' Cnt/lb';
    $('det').textContent = detail + (trm > 0 ? ` · ≈ $ ${nf(price / 100 * 2.2046226 * trm)} COP por kg excelso` : '');
}
$('ny').value = 'm';
$('r').onchange = () => { fillBands(); calc(); };
['ny', 'b', 'g', 'm', 'trm'].forEach(id => $(id).oninput = calc);
fillBands(); calc();
</script>
@endsection
