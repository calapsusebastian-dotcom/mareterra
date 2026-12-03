<?php

namespace App\Http\Controllers;

use App\Models\Lot;
use App\Models\Shipment;
use App\Models\ShipmentMilestone;
use App\Support\Form;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $shipments = Shipment::with(['milestones', 'assigned' => fn ($q) => $q->with(Lot::WITH)])->orderBy('number')->get();
        // Por defecto, el embarque más próximo a salir.
        $selected = $shipments->firstWhere('id', (int) $request->query('embarque'))
            ?? $shipments->first(fn ($s) => $s->sailsAt() && $s->sailsAt()->gte(today()))
            ?? $shipments->last();
        $who = $request->query('responsable');
        $milestones = $selected?->milestones->when($who, fn ($c) => $c->where('responsible', $who));

        // Café recibido y analizado que todavía no está asignado a ningún embarque.
        $unassigned = Lot::with(Lot::WITH)->whereNull('shipment_id')->whereNotNull('received_at')->whereNotIn('status', Lot::EXCLUDED)->orderBy('code')->get()
            ->filter(fn ($l) => $l->exportableKg() !== null)->values();

        return view('shipments', [
            'unassigned' => $unassigned,
            'shipments' => $shipments, 'selected' => $selected, 'milestones' => $milestones ?? collect(), 'who' => $who,
            'responsibles' => ShipmentMilestone::distinct()->orderBy('responsible')->pluck('responsible'),
        ]);
    }

    private function fields(bool $creating): array
    {
        $fields = [];
        if ($creating) {
            $fields[] = Form::field('sails_at', 'Fecha de salida del barco', 'date', 'required', ['help' => 'Las fechas de los 20 hitos se calculan hacia atrás y hacia adelante a partir de esta, como en el plan. Después puede ajustar cada una.']);
        }

        return [...$fields,
            Form::field('kg', 'Volumen del embarque (kg de excelso)', 'number', 'nullable|gt:0|max:10000000'),
            Form::field('lots', 'Número de lotes', 'number', 'nullable|integer|min:0|max:100000'),
            Form::field('notes', 'Observaciones', 'textarea'),
        ];
    }

    /** Días de cada hito respecto a la salida del barco (hito 15), según el primer embarque del plan. */
    private function offsets(): array
    {
        $template = Shipment::with('milestones')->orderBy('number')->first();
        if ($template && $template->milestones->count() === 20) {
            $sail = $template->milestones->firstWhere('number', 15)->planned_date;

            return $template->milestones->map(fn ($m) => ['number' => $m->number, 'name' => $m->name, 'responsible' => $m->responsible, 'days' => $sail->diffInDays($m->planned_date, false)])->all();
        }
        // Sin embarques, se parte del plan original.
        $data = json_decode(file_get_contents(database_path('data/mare_terra.json')), true);
        $sail = Carbon::parse($data['ships'][0]['dates'][14]);

        return collect($data['hitos'])->map(fn ($h, $i) => ['number' => (int) $h['n'], 'name' => $h['name'], 'responsible' => $h['who'], 'days' => $sail->diffInDays(Carbon::parse($data['ships'][0]['dates'][$i]), false)])->all();
    }

    public function create()
    {
        $next = (Shipment::max('number') ?? 0) + 1;

        return Form::view('Nuevo embarque '.$next, $this->fields(true), null, route('shipments.store'), 'POST', route('shipments.index'), 'Se crea con los 20 hitos del plan (recibir cafés, muestras, precios, contrato, salida del barco, pago…).');
    }

    public function store(Request $request)
    {
        $data = Form::validate($request, $this->fields(true));
        $sail = Carbon::parse($data['sails_at']);
        $shipment = DB::transaction(function () use ($data, $sail) {
            $shipment = Shipment::create(['number' => (Shipment::max('number') ?? 0) + 1] + Arr::except($data, 'sails_at'));
            foreach ($this->offsets() as $h) {
                $shipment->milestones()->create(['number' => $h['number'], 'name' => $h['name'], 'responsible' => $h['responsible'], 'planned_date' => $sail->copy()->addDays($h['days'])]);
            }

            return $shipment;
        });

        return redirect()->route('shipments.index', ['embarque' => $shipment->id])->with('ok', "Embarque {$shipment->number} creado con sus 20 hitos.");
    }

    public function edit(Shipment $shipment)
    {
        return Form::view('Editar embarque '.$shipment->number, $this->fields(false), $shipment, route('shipments.update', $shipment), 'PUT', route('shipments.index', ['embarque' => $shipment->id]));
    }

    public function updateShipment(Request $request, Shipment $shipment)
    {
        $shipment->update(Form::validate($request, $this->fields(false)));

        return redirect()->route('shipments.index', ['embarque' => $shipment->id])->with('ok', 'Embarque actualizado.');
    }

    public function destroy(Shipment $shipment)
    {
        if ($shipment->milestones()->whereNotNull('done_at')->exists()) {
            return back()->withErrors('El embarque tiene hitos cumplidos; no se puede eliminar.');
        }
        $shipment->delete();

        return redirect()->route('shipments.index')->with('ok', "Embarque {$shipment->number} eliminado.");
    }

    public function addLot(Request $request, Shipment $shipment)
    {
        $lot = Lot::findOrFail($request->validate(['lot_id' => 'required|exists:lots,id'], [], ['lot_id' => 'lote'])['lot_id']);
        abort_if(in_array($lot->status, Lot::EXCLUDED), 422, 'El lote está anulado o rechazado.');
        $lot->update(['shipment_id' => $shipment->id]);

        return redirect()->route('shipments.index', ['embarque' => $shipment->id])->with('ok', "Lote {$lot->code} asignado al embarque {$shipment->number}.");
    }

    public function removeLot(Shipment $shipment, Lot $lot)
    {
        abort_unless($lot->shipment_id === $shipment->id, 404);
        $lot->update(['shipment_id' => null]);

        return redirect()->route('shipments.index', ['embarque' => $shipment->id])->with('ok', "Lote {$lot->code} quitado del embarque {$shipment->number}.");
    }

    public function update(Request $request, ShipmentMilestone $milestone)
    {
        $data = $request->validate(
            ['planned_date' => 'required|date', 'done_at' => 'nullable|date|before_or_equal:today'],
            [], ['planned_date' => 'fecha estimada', 'done_at' => 'fecha de cumplimiento'],
        );
        $milestone->update($data);

        return redirect()->route('shipments.index', ['embarque' => $milestone->shipment_id] + $request->only('responsable'))->with('ok', 'Hito actualizado.');
    }
}
