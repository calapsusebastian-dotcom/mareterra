<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\Commitment;
use App\Models\Lot;
use App\Models\MarketQuote;
use App\Models\Producer;
use App\Models\Purchase;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();
        if (! $user->allows('tablero')) {
            foreach (config('microlotes.modules') as $module) {
                if ($module['view'] !== 'tablero' && $user->allows($module['view'])) {
                    return redirect()->route($module['route']);
                }
            }
            abort(403, 'Su rol todavía no tiene módulos asignados. Comuníquese con el administrador.');
        }
        $lots = Lot::with(Lot::WITH)->get();
        $received = $lots->whereNotNull('received_at')->whereNotIn('status', \App\Models\Lot::EXCLUDED);
        $commitments = Commitment::with(['producer', 'lots.physicals'])->where('status', '!=', 'cancelado')->get();
        $alloc = Allocation::all();

        $alerts = $lots->map(fn (Lot $l) => ['lot' => $l, 'sem' => $l->semaphore()])
            ->filter(fn ($a) => $a['sem'] && $a['sem'][0] !== 'verde')
            ->sortBy(fn ($a) => [$a['sem'][0] === 'rojo' ? 0 : 1, -$a['lot']->storageDays()]);

        $months = $commitments->groupBy(fn ($c) => $c->due_date?->format('Y-m') ?? 'zz')->sortKeys()->map(fn ($g) => [
            'committed' => $g->sum('kg'),
            'delivered' => $g->sum(fn ($c) => $c->deliveredKg()),
        ]);

        // Próximo embarque por salir y su siguiente hito pendiente.
        $nextShipment = $nextMilestone = null;
        if ($user->allows('embarques.ver')) {
            $nextShipment = \App\Models\Shipment::with('milestones')->orderBy('number')->get()->first(fn ($s) => $s->sailsAt() && $s->sailsAt()->gte(today()));
            $nextMilestone = $nextShipment?->milestones->first(fn ($m) => ! $m->done_at);
        }

        return view('dashboard', [
            'nextShipment' => $nextShipment, 'nextMilestone' => $nextMilestone,
            'producers' => Producer::where('status', 'vinculado')->count(),
            'applicants' => Producer::where('status', 'postulado')->count(),
            'committed' => $commitments->sum('kg'),
            'delivered' => $commitments->sum(fn ($c) => $c->deliveredKg()),
            'overdue' => $commitments->filter->isOverdue(),
            'lotsReceived' => $received->count(),
            'lotsPending' => $lots->where('status', 'registrado')->count(),
            'exportable' => $received->sum(fn ($l) => $l->exportableKg() ?? 0),
            'withoutAnalysis' => $received->filter(fn ($l) => ! $l->factor())->count(),
            'available' => $received->where('status', '!=', 'retenido')->sum(fn ($l) => $l->availableKg()),
            'reserved' => $alloc->where('status', 'reservado')->sum('kg'),
            'sold' => $alloc->whereIn('status', ['vendido', 'despachado'])->sum('kg'),
            'alerts' => $alerts,
            'months' => $months,
            'quote' => MarketQuote::latestQuote(),
            'notices' => \App\Models\DeliveryNotice::where('status', 'anunciada')->orderBy('expected_date')->get(),
            'toApprove' => Purchase::with('lot.producer')->where('status', 'simulada')->latest()->take(10)->get(),
            'byProcess' => $received->where('status', '!=', 'retenido')->groupBy(fn ($l) => $l->process ?? 'sin definir')->map(fn ($g) => $g->sum(fn ($l) => $l->availableKg())),
        ]);
    }
}
