<?php

namespace App\Http\Controllers;

use App\Models\Commitment;
use App\Models\Lot;
use App\Models\Period;
use App\Models\PurchasePoint;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class InventoryController extends Controller
{
    public function __invoke(Request $request)
    {
        $all = Lot::with(Lot::WITH)->whereNotNull('received_at')->whereNotIn('status', ['despachado', ...Lot::EXCLUDED])->get()
            ->map(fn ($l) => ['lot' => $l, 'sem' => $l->semaphore()]);
        $locations = $this->byLocation($all);
        // Filtro por ubicación ("sin" = lotes sin ubicación de compra).
        $place = $request->query('ubicacion');
        if ($place) {
            $all = $all->filter(fn ($r) => (string) ($r['lot']->purchase_point_id ?? 'sin') === $place)->values();
        }
        $counts = $all->countBy(fn ($r) => $r['sem'][0]);
        $rows = $request->color ? $all->filter(fn ($r) => $r['sem'][0] === $request->color) : $all;
        $rows = $rows->sortBy(fn ($r) => [['rojo' => 0, 'amarillo' => 1, 'verde' => 2][$r['sem'][0]], -$r['lot']->storageDays()]);

        $period = Period::selected($request->query('periodo'));

        return view('inventory', [
            'rows' => $rows, 'counts' => $counts, 'settings' => Settings::all(), 'recipes' => $this->byRecipe($period),
            'period' => $period, 'periods' => Period::orderByDesc('starts_at')->pluck('name', 'id'),
            'locations' => $locations, 'place' => $place,
        ]);
    }

    /** Café físico en bodega (sin despachar) por ubicación de compra, y su reparto por receta. */
    private function byLocation(Collection $rows): array
    {
        $names = PurchasePoint::pluck('name', 'id')->all();
        $summary = [];
        $matrix = [];
        foreach ($rows as $r) {
            $l = $r['lot'];
            $id = $l->purchase_point_id ?? 'sin';
            $summary[$id] ??= ['name' => $names[$id] ?? 'Sin ubicación', 'lots' => 0, 'exportable' => 0.0, 'stock' => 0.0, 'available' => 0.0, 'reserved' => 0.0, 'sold' => 0.0, 'unanalyzed' => 0.0, 'rojo' => 0, 'amarillo' => 0, 'verde' => 0];
            $summary[$id]['lots']++;
            $summary[$id][$r['sem'][0]]++;
            if ($l->exportableKg() === null) {
                $summary[$id]['unanalyzed'] += (float) $l->parchment_kg;

                continue;
            }
            $stock = max(0, $l->exportableKg() - $l->committedKg('despachado'));
            $summary[$id]['exportable'] += $l->exportableKg();
            $summary[$id]['stock'] += $stock;
            $summary[$id]['available'] += $l->availableKg();
            $summary[$id]['reserved'] += $l->committedKg('reservado');
            $summary[$id]['sold'] += $l->committedKg('vendido');
            $recipe = $this->recipeName($l->recipeName());
            $matrix[mb_strtolower($recipe)]['name'] = $recipe;
            $matrix[mb_strtolower($recipe)]['places'][$id] = ($matrix[mb_strtolower($recipe)]['places'][$id] ?? 0) + $stock;
        }
        // Primero las ubicaciones con nombre, "Sin ubicación" al final.
        uksort($summary, fn ($a, $b) => [$a === 'sin', $summary[$a]['name']] <=> [$b === 'sin', $summary[$b]['name']]);
        $order = \App\Models\Recipe::order();
        uksort($matrix, fn ($a, $b) => ($order[$a] ?? count($order)) <=> ($order[$b] ?? count($order)));

        return ['summary' => $summary, 'matrix' => $matrix];
    }

    private function recipeName(?string $recipe): string
    {
        return trim((string) $recipe) ?: 'Sin receta';
    }

    /** Detalle de una receta: quién debe entregarla, cuánto ha llegado y en qué lotes está. */
    public function recipe(Request $request)
    {
        $wanted = mb_strtolower($this->recipeName($request->query('receta')));
        $is = fn (?string $recipe) => mb_strtolower($this->recipeName($recipe)) === $wanted;

        $period = Period::selected($request->query('periodo'));
        $commitments = Commitment::with('producer')->where('status', '!=', 'cancelado')->when($period, fn ($q) => $q->where('period_id', $period->id))->orderByRaw('due_date is null')->orderBy('due_date')->get()
            ->filter(fn ($c) => $is($c->recipe));
        $lots = Lot::with([...Lot::WITH, 'commitment'])->whereNotIn('status', Lot::EXCLUDED)->orderByDesc('code')->get()
            ->filter(fn ($l) => $is($l->recipeName()) && (! $period || $period->includes($l)))->values();
        abort_if($commitments->isEmpty() && $lots->isEmpty() && ! $this->byRecipe(null)->contains(fn ($r) => $is($r['recipe'])), 404);

        $producers = $commitments->pluck('producer')->concat($lots->pluck('producer'))->unique('id')->map(function ($p) use ($commitments, $lots) {
            $own = $commitments->where('producer_id', $p->id);
            // Cuenta como recibido el café ingresado que ya tiene análisis físico.
            $received = $lots->where('producer_id', $p->id)->filter(fn ($l) => $l->received_at && $l->exportableKg() !== null);

            return [
                'producer' => $p,
                'dates' => $own->pluck('due_date')->filter()->map->format('d/m/Y')->unique()->implode(', '),
                'required' => (float) $own->sum('kg'),
                'received' => (float) $received->sum(fn ($l) => $l->exportableKg()),
                'stock' => (float) $received->sum(fn ($l) => max(0, $l->exportableKg() - $l->committedKg('despachado'))),
                'available' => (float) $received->sum(fn ($l) => $l->availableKg()),
            ];
        })->sortBy(fn ($r) => $r['producer']->name)->values();

        $first = $commitments->first()?->recipe ?? ($lots->isNotEmpty() ? $lots->first()->recipeName() : $request->query('receta'));

        return view('inventory-recipe', ['recipe' => $this->recipeName($first), 'producers' => $producers, 'lots' => $lots, 'period' => $period]);
    }

    /** Café requerido por los compromisos frente al recibido y en bodega, receta por receta (kg de excelso). */
    private function byRecipe(?Period $period): Collection
    {
        $rows = [];
        $key = function (?string $recipe) use (&$rows) {
            $name = $this->recipeName($recipe);
            $k = mb_strtolower($name);
            $rows[$k] ??= ['recipe' => $name, 'producers' => [], 'required' => 0.0, 'received' => 0.0, 'stock' => 0.0, 'available' => 0.0, 'unanalyzed' => 0.0];

            return $k;
        };
        foreach (Commitment::where('status', '!=', 'cancelado')->when($period, fn ($q) => $q->where('period_id', $period->id))->get() as $c) {
            $k = $key($c->recipe);
            $rows[$k]['required'] += (float) $c->kg;
            $rows[$k]['producers'][$c->producer_id] = true;
        }
        foreach (Lot::with([...Lot::WITH, 'commitment'])->whereNotNull('received_at')->whereNotIn('status', Lot::EXCLUDED)->get() as $l) {
            if ($period && ! $period->includes($l)) {
                continue;
            }
            $k = $key($l->recipeName());
            if ($l->exportableKg() === null) {
                $rows[$k]['unanalyzed'] += (float) $l->parchment_kg;

                continue;
            }
            $rows[$k]['received'] += $l->exportableKg();
            $rows[$k]['stock'] += max(0, $l->exportableKg() - $l->committedKg('despachado'));
            $rows[$k]['available'] += $l->availableKg();
        }
        // Mismo orden de la lista de recetas; las demás, al final.
        $order = \App\Models\Recipe::order();

        return collect($rows)->sortBy(fn ($r, $k) => $order[$k] ?? count($order))->values()->map(fn ($r) => array_merge($r, [
            'producers' => count($r['producers']),
            'missing' => max(0, $r['required'] - $r['received']),
        ]));
    }
}
