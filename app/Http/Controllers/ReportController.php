<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\Commitment;
use App\Models\Lot;
use App\Models\Producer;
use App\Models\Purchase;
use App\Support\Pricing;
use App\Support\Xlsx;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** clave => [título, permisos adicionales que exige] */
    public const REPORTS = [
        'proyeccion' => ['Proyección mensual de oferta', []],
        'disponibilidad' => ['Disponibilidad por proceso, variedad y puntaje', []],
        'cumplimiento' => ['Cumplimiento de productores', []],
        'inventario' => ['Inventario por lote', []],
        'productores' => ['Productores y fincas', []],
        'compras' => ['Compras', ['compras.ver']],
        'ventas' => ['Ventas y asignaciones', ['ventas.ver']],
        'rentabilidad' => ['Rentabilidad por venta', ['compras.ver', 'ventas.ver']],
    ];

    /** Reportes que también se descargan en Excel desde su propio módulo. */
    private const EXPORTS = ['inventario' => ['lotes.ver', 'inventario.ver'], 'productores' => ['productores.ver']];

    public static function allowed($user, string $report): bool
    {
        return $user->allows('reportes') && collect(self::REPORTS[$report][1])->every(fn ($a) => $user->allows($a));
    }

    public function show(Request $request, string $report = 'proyeccion')
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        $title = self::REPORTS[$report][0];
        $user = $request->user();
        $export = $request->boolean('excel') && collect(self::EXPORTS[$report] ?? [])->contains(fn ($a) => $user->allows($a));
        abort_unless($export || self::allowed($user, $report), 403);
        [$headers, $rows] = $this->{$report}();

        if ($request->boolean('excel')) {
            return Xlsx::download($report, $headers, $rows);
        }

        return view('reports', compact('report', 'title', 'headers', 'rows'));
    }

    private function lots()
    {
        return Lot::with([...Lot::WITH, 'farm'])->orderBy('code')->get();
    }

    private function proyeccion(): array
    {
        $rows = [];
        $key = function (?string $month, ?string $process) use (&$rows) {
            $k = ($month ?? '9999').'|'.$process;
            $rows[$k] ??= [$month ?? 'Sin fecha', config("microlotes.processes.$process", 'Sin definir'), 0.0, 0.0, 0.0, 0.0, 0.0];

            return $k;
        };
        foreach (Commitment::with('lots.physicals')->where('status', '!=', 'cancelado')->get() as $c) {
            $k = $key($c->due_date?->format('Y-m'), $c->process);
            $rows[$k][2] += (float) $c->kg;
            $rows[$k][3] += $c->receivedParchmentKg();
            $rows[$k][4] += $c->deliveredKg();
            // La oferta pendiente solo cuenta compromisos que siguen vigentes.
            if ($c->status === 'vigente') { $rows[$k][5] += max(0, $c->kg - $c->deliveredKg()); }
        }
        foreach ($this->lots()->whereNotNull('received_at')->whereNotIn('status', \App\Models\Lot::EXCLUDED)->whereNull('commitment_id') as $l) {
            $k = $key($l->received_at->format('Y-m'), $l->process);
            $rows[$k][6] += (float) ($l->exportableKg() ?? 0);
        }
        ksort($rows);

        return [['Mes', 'Proceso', 'Comprometido (kg excelso)', 'Pergamino recibido (kg)', 'Exportable recibido (kg)', 'Oferta pendiente (kg excelso)', 'Recibido sin compromiso (kg excelso)'], array_values($rows)];
    }

    private function disponibilidad(): array
    {
        $rows = $this->lots()->filter(fn ($l) => $l->availableKg() > 0 && $l->status !== 'retenido')
            ->groupBy(fn ($l) => implode('|', [$l->process, $l->variety?->name, $l->genetics(), $l->score() === null ? '' : (Pricing::scaBand($l->score()) ?? 'menor')]))
            ->sortKeys()->map(function ($g) {
                $l = $g->first();
                $band = $l->score() === null ? 'Sin catación' : config('microlotes.sca_bands.'.Pricing::scaBand($l->score()), 'Menor a 85');

                return [config('microlotes.processes.'.$l->process, 'Sin definir'), $l->variety?->name ?? 'Sin definir', $l->genetics() ?? '', $band, $g->count(), (float) $g->sum(fn ($x) => $x->availableKg())];
            })->values()->all();

        return [['Proceso', 'Variedad', 'Genética', 'Puntaje', 'Lotes', 'Disponible (kg excelso)'], $rows];
    }

    private function cumplimiento(): array
    {
        $today = today();
        $rows = Producer::with('commitments.lots.physicals')->orderBy('name')->get()->map(function ($p) use ($today) {
            $active = $p->commitments->where('status', '!=', 'cancelado');
            if ($active->isEmpty()) { return null; }
            $kg = (float) $active->sum('kg');
            $delivered = (float) $active->sum(fn ($c) => $c->deliveredKg());
            $due = $active->filter(fn ($c) => $c->due_date && $c->due_date->lte($today));
            $dueKg = (float) $due->sum('kg');
            $dueDone = (float) $due->sum(fn ($c) => min((float) $c->kg, $c->deliveredKg()));

            return [$p->name, $active->count(), $kg, $delivered, round($delivered / max($kg, 0.01) * 100, 1), $dueKg, $dueKg > 0 ? round($dueDone / $dueKg * 100, 1) : 'Sin vencimientos', $active->filter(fn ($c) => $c->isOverdue())->count()];
        })->filter()->values()->all();

        return [['Productor', 'Compromisos', 'Comprometido (kg)', 'Entregado exportable (kg)', 'Cumplimiento total (%)', 'Vencido a hoy (kg)', 'Cumplimiento de lo vencido (%)', 'Compromisos atrasados'], $rows];
    }

    private function inventario(): array
    {
        $rows = $this->lots()->map(fn ($l) => [
            $l->code, $l->producer->name, $l->farm?->name ?? '', config('microlotes.processes.'.$l->process, ''), $l->variety?->name ?? '', $l->genetics() ?? '',
            $l->score() ?? '', $l->factor() ?? '', (float) $l->parchment_kg, (float) ($l->exportableKg() ?? 0), $l->availableKg(),
            $l->committedKg('reservado'), $l->committedKg('vendido'), $l->committedKg('despachado'),
            config('microlotes.lot_statuses.'.$l->status), $l->semaphore()[0] ?? '', $l->customer?->name ?? '',
            $l->received_at?->format('Y-m-d') ?? '', $l->stored_at?->format('Y-m-d') ?? '', $l->allocations->max('dispatched_at')?->format('Y-m-d') ?? '', $l->location ?? '',
        ])->all();

        return [['Lote', 'Productor', 'Finca', 'Proceso', 'Variedad', 'Genética', 'Puntaje', 'Factor', 'Pergamino (kg)', 'Exportable (kg)', 'Disponible (kg)', 'Reservado (kg)', 'Vendido (kg)', 'Despachado (kg)', 'Estado', 'Semáforo', 'Cliente destino', 'Recibido', 'Almacenado', 'Despacho', 'Ubicación'], $rows];
    }

    private function productores(): array
    {
        $rows = [];
        foreach (Producer::with('farms')->orderBy('name')->get() as $p) {
            foreach ($p->farms->count() ? $p->farms : [null] as $f) {
                $rows[] = [$p->name, $p->document ?? '', $p->phone ?? '', $p->status, $p->joined_at?->format('Y-m-d') ?? '', $f?->name ?? '', $f?->municipality ?? $p->municipality ?? '', $f?->village ?? $p->village ?? '', $f?->altitude ?? '', $f?->varieties ?? ''];
            }
        }

        return [['Productor', 'Cédula', 'Teléfono', 'Estado', 'Vinculación', 'Finca', 'Municipio', 'Vereda', 'Altitud', 'Variedades'], $rows];
    }

    private function compras(): array
    {
        $rows = Purchase::with('lot.producer')->orderBy('id')->get()->map(fn ($p) => [
            $p->id, $p->created_at->format('Y-m-d'), $p->lot->code, $p->lot->producer->name, $p->status, (float) $p->detail['parchment_kg'], (float) $p->exportable_kg,
            (float) $p->detail['ny'], (float) $p->detail['differential'], (float) $p->detail['trm'], (float) $p->price_clb, (float) $p->price_kg, (float) $p->total,
            $p->approved_at?->format('Y-m-d') ?? '', $p->settled_at?->format('Y-m-d') ?? '', $p->payment_reference ?? '',
        ])->all();

        return [['Compra', 'Fecha', 'Lote', 'Productor', 'Estado', 'Pergamino (kg)', 'Exportable (kg)', 'NY', 'Diferencial', 'TRM', 'Precio Cnt/lb', 'COP por kg excelso', 'Total COP', 'Aprobada', 'Liquidada', 'Soporte de pago'], $rows];
    }

    private function ventas(): array
    {
        $rows = Allocation::with(['lot.producer', 'customer'])->orderBy('id')->get()->map(fn ($a) => [
            $a->customer->name, $a->lot->code, $a->lot->producer->name, $a->status, (float) $a->kg, $a->sale_clb ? (float) $a->sale_clb : '', $a->trm ? (float) $a->trm : '',
            $a->revenue() ? round($a->revenue()) : '', $a->reserved_at->format('Y-m-d'), $a->sold_at?->format('Y-m-d') ?? '', $a->dispatched_at?->format('Y-m-d') ?? '', $a->exception_reason ?? '',
        ])->all();

        return [['Cliente', 'Lote', 'Productor', 'Estado', 'Kg', 'Venta Cnt/lb', 'TRM', 'Ingreso COP', 'Reservado', 'Vendido', 'Despachado', 'Excepción'], $rows];
    }

    private function rentabilidad(): array
    {
        $rows = Allocation::with(['lot.producer', 'lot.purchases', 'customer'])->whereIn('status', ['vendido', 'despachado'])->get()->map(function ($a) {
            $rev = $a->revenue();
            $cost = $a->cost();
            $margin = $rev !== null && $cost !== null ? $rev - $cost : null;

            return [$a->lot->code, $a->lot->producer->name, $a->customer->name, (float) $a->kg, $rev !== null ? round($rev) : 'Sin precio', $cost !== null ? round($cost) : 'Sin compra aprobada', $margin !== null ? round($margin) : '', $margin !== null && $rev > 0 ? round($margin / $rev * 100, 1) : ''];
        })->all();

        return [['Lote', 'Productor', 'Cliente', 'Kg', 'Ingreso COP', 'Costo de compra COP', 'Margen bruto COP', 'Margen (%)'], $rows];
    }
}
