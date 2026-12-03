<?php

namespace App\Http\Controllers;

use App\Models\Commitment;
use App\Models\DeliveryNotice;
use App\Models\Farm;
use App\Models\Lot;
use App\Models\Producer;
use App\Models\PurchasePoint;
use App\Models\Variety;
use App\Support\Form;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryController extends Controller
{
    /** Productor del usuario si es caficultor; null para el personal de Coocentral. */
    private function ownProducer(): ?Producer
    {
        $user = auth()->user();
        if (! $user->isGrower()) {
            return null;
        }
        abort_unless($user->producer, 403, 'Su usuario no está ligado a un productor. Comuníquese con Coocentral.');

        return $user->producer;
    }

    /** Listas de finca y compromiso, limitadas al productor cuando se conoce. */
    private function options(?int $producerId, bool $onlyActive = true): array
    {
        $label = fn ($row, string $text) => $producerId ? $text : $row->producer->name.' · '.$text;
        $farms = Farm::with('producer')->when($producerId, fn ($q) => $q->where('producer_id', $producerId))->get()
            ->mapWithKeys(fn ($f) => [$f->id => $label($f, $f->name)])->sort()->all();
        $commitments = Commitment::with(['producer', 'period'])->when($onlyActive, fn ($q) => $q->where('status', 'vigente'))->when($producerId, fn ($q) => $q->where('producer_id', $producerId))->orderByRaw('due_date is null')->orderBy('due_date')->get()
            ->mapWithKeys(fn ($c) => [$c->id => $label($c, ($c->period ? $c->period->name.' · ' : '').($c->due_date?->format('d/m/Y') ?? 'sin fecha').' · '.config("microlotes.processes.$c->process").' '.$c->recipe.' · '.(float) $c->kg.' kg excelso (#'.$c->id.')')])->all();

        return [$farms, $commitments];
    }

    private function coffeeFields(?int $producerId, bool $onlyActive = true): array
    {
        [$farms, $commitments] = $this->options($producerId, $onlyActive);

        return [
            // 'owners' permite mostrar solo las fincas del productor elegido y preseleccionar una.
            Form::field('farm_id', 'Finca', 'select', 'nullable', ['options' => $farms, 'follows' => 'producer_id', 'owners' => Farm::pluck('producer_id', 'id')->all()]),
            Form::field('commitment_id', 'Compromiso que va a cumplir', 'select', 'nullable', ['options' => $commitments]),
            Form::field('process', 'Proceso', 'select', 'required', ['options' => config('microlotes.processes')]),
            Form::field('variety_id', 'Variedad', 'select', 'nullable', ['options' => Variety::orderBy('name')->pluck('name', 'id')->all()]),
        ];
    }

    private function noticeFields(?Producer $own): array
    {
        $fields = [
            Form::field('expected_date', '¿Qué día va a entregar?', 'date', 'required|after_or_equal:today'),
            Form::field('expected_kg', '¿Cuántos kilos de pergamino? (aproximado)', 'number', 'required|gt:0|max:100000'),
            ...$this->coffeeFields($own?->id),
            Form::field('notes', 'Observaciones', 'textarea'),
        ];
        $points = PurchasePoint::options();
        array_splice($fields, 2, 0, [Form::field('purchase_point_id', '¿En qué ubicación va a entregar?', 'select', 'required', [
            'options' => $points,
            'help' => $points ? 'Es el punto de compra donde el fiel recibirá su café.' : 'Aún no hay ubicaciones disponibles. Comuníquese con Coocentral.',
        ])]);
        if (! $own) {
            array_unshift($fields, Form::field('producer_id', 'Productor (vinculado)', 'select', 'required', ['options' => Producer::where('status', 'vinculado')->orderBy('name')->pluck('name', 'id')->all()]));
        }

        return $fields;
    }

    private function checkOwnership(array $data, int $producerId): void
    {
        foreach (['farm_id' => Farm::class, 'commitment_id' => Commitment::class] as $key => $class) {
            if (! empty($data[$key]) && $class::find($data[$key])->producer_id != $producerId) {
                throw ValidationException::withMessages([$key => 'La finca y el compromiso deben pertenecer al productor.']);
            }
        }
    }

    public function index(Request $request)
    {
        $own = $this->ownProducer();
        $base = DeliveryNotice::with(['producer', 'farm', 'variety', 'lot', 'resolver', 'purchasePoint'])->atPointOf(auth()->user())->when($own, fn ($q) => $q->where('producer_id', $own->id));

        return view('deliveries', [
            'own' => $own,
            'point' => $own || auth()->user()->role === 'admin' ? null : auth()->user()->purchasePoint,
            'pending' => (clone $base)->where('status', 'anunciada')->orderBy('expected_date')->get(),
            'history' => (clone $base)->where('status', '!=', 'anunciada')->orderByDesc('resolved_at')->orderByDesc('id')->paginate(20),
            'commitments' => $own ? $own->commitments()->with('lots.physicals')->where('status', 'vigente')->orderByRaw('due_date is null')->orderBy('due_date')->get() : collect(),
        ]);
    }

    public function create()
    {
        $own = $this->ownProducer();
        abort_if($own && $own->status !== 'vinculado', 403, 'Solo los productores vinculados pueden anunciar entregas.');

        $fields = $this->noticeFields($own);
        // El caficultor encuentra su finca ya elegida; para el personal la elige app.js al escoger el productor.
        $farm = $own ? array_key_first(collect($fields)->firstWhere('name', 'farm_id')['options']) : null;

        $points = collect($fields)->firstWhere('name', 'purchase_point_id')['options'];
        $intro = 'Avise cuándo va a llevar el café y en qué ubicación. El fiel de esa ubicación confirmará el ingreso cuando lo reciba.';
        if (! $points) {
            $intro .= auth()->user()->allows('admin')
                ? ' Todavía no hay ubicaciones: créelas en Administración → Ubicaciones de compra.'
                : ' Todavía no hay ubicaciones de entrega: comuníquese con Coocentral.';
        }

        return Form::view('Anunciar entrega de café', $fields, new DeliveryNotice(['farm_id' => $farm, 'purchase_point_id' => count($points) === 1 ? array_key_first($points) : null]), route('deliveries.store'), 'POST', route('deliveries.index'), $intro);
    }

    public function store(Request $request)
    {
        $own = $this->ownProducer();
        abort_if($own && $own->status !== 'vinculado', 403);
        $data = Form::validate($request, $this->noticeFields($own));
        $data['producer_id'] = $own?->id ?? $data['producer_id'];
        $this->checkOwnership($data, (int) $data['producer_id']);
        // El lote nace con el anuncio para que el caficultor diligencie la ficha técnica desde ese momento.
        $lot = retry(5, fn () => DB::transaction(function () use ($data, $request) {
            $lot = Lot::create(array_intersect_key($data, array_flip(['producer_id', 'farm_id', 'commitment_id', 'variety_id', 'process', 'purchase_point_id'])) + ['code' => Lot::nextCode()]);
            DeliveryNotice::create($data + ['lot_id' => $lot->id, 'created_by' => $request->user()->id]);

            return $lot;
        }), 100);
        $ok = 'Entrega anunciada para el '.date('d/m/Y', strtotime($data['expected_date'])).'.';

        if ($own) {
            return redirect()->route('sheet.edit', $lot)->with('ok', $ok.' Ahora diligencie la ficha técnica del lote '.$lot->code.'. Puede guardar avances.');
        }

        return redirect()->route('deliveries.index')->with('ok', $ok.' Lote '.$lot->code.': el caficultor ya puede diligenciar la ficha técnica.');
    }

    public function cancel(DeliveryNotice $notice)
    {
        $own = $this->ownProducer();
        abort_if($own && $notice->producer_id !== $own->id, 403);
        $this->checkPoint($notice);
        if ($notice->status !== 'anunciada') {
            return back()->withErrors('Esta entrega ya fue procesada.');
        }
        DB::transaction(function () use ($notice) {
            $notice->update(['status' => 'cancelada', 'resolved_by' => auth()->id(), 'resolved_at' => now()]);
            $notice->releaseLot('Aviso de entrega cancelado.');
        });

        return back()->with('ok', 'Aviso cancelado.');
    }

    private function checkPoint(DeliveryNotice $notice): void
    {
        abort_unless($notice->isAtPointOf(auth()->user()), 403, 'Esta entrega corresponde a otra ubicación de compra.');
    }

    private function receptionFields(DeliveryNotice $notice): array
    {
        return [
            Form::field('received_at', 'Fecha de ingreso', 'date', 'required|before_or_equal:today'),
            Form::field('parchment_kg', 'Peso real recibido en pergamino (kg)', 'number', 'required|gt:0|max:100000'),
            Form::field('location', 'Ubicación en bodega'),
            ...$this->coffeeFields($notice->producer_id),
            Form::field('notes', 'Observaciones del ingreso', 'textarea'),
        ];
    }

    public function reception(DeliveryNotice $notice)
    {
        $this->checkPoint($notice);
        if ($notice->status !== 'anunciada') {
            return redirect()->route('deliveries.index')->withErrors('Esta entrega ya fue procesada.');
        }
        // El peso se deja vacío a propósito: el fiel debe escribir el de la báscula.
        $model = (object) [
            // La finca, variedad y proceso que el caficultor haya completado en la ficha tienen prioridad.
            'received_at' => today(), 'parchment_kg' => null, 'location' => $notice->purchasePoint?->name, 'farm_id' => $notice->lot?->farm_id ?? $notice->farm_id,
            'commitment_id' => $notice->commitment_id, 'process' => $notice->lot?->process ?? $notice->process, 'variety_id' => $notice->lot?->variety_id ?? $notice->variety_id, 'notes' => null,
        ];
        $intro = ($notice->purchasePoint ? 'Ubicación: '.$notice->purchasePoint->label().'. ' : '').$notice->producer->name.' (cédula '.($notice->producer->document ?? 'sin registrar').') anunció '.n($notice->expected_kg).' kg para el '.$notice->expected_date->format('d/m/Y').'. '.$notice->notes;

        return Form::view('Confirmar ingreso de café', $this->receptionFields($notice), $model, route('deliveries.confirm', $notice), 'POST', route('deliveries.index'), $intro);
    }

    public function confirm(Request $request, DeliveryNotice $notice)
    {
        $this->checkPoint($notice);
        $data = Form::validate($request, $this->receptionFields($notice));
        $this->checkOwnership($data, $notice->producer_id);

        $lot = DB::transaction(function () use ($data, $notice, $request) {
            // Bloqueo para que el mismo ingreso no se confirme dos veces.
            $locked = DeliveryNotice::whereKey($notice->id)->lockForUpdate()->first();
            if ($locked->status !== 'anunciada') {
                return null;
            }
            $notes = trim('Ingreso confirmado por '.$request->user()->name.'. '.($data['notes'] ?? ''));
            $attributes = array_merge($data, ['purchase_point_id' => $locked->purchase_point_id ?? $request->user()->purchase_point_id, 'producer_id' => $locked->producer_id, 'stored_at' => $data['received_at'], 'notes' => $notes]);
            if ($lot = $locked->lot) {
                // Una casilla vacía en el ingreso no borra lo que ya tenía el lote.
                $lot->update(array_filter($attributes, fn ($v) => $v !== null));
            } else {
                $lot = Lot::create($attributes + ['code' => Lot::nextCode()]);
            }
            $lot->refreshStatus();
            $locked->update(['status' => 'recibida', 'lot_id' => $lot->id, 'resolved_by' => $request->user()->id, 'resolved_at' => now()]);

            return $lot;
        }, 3);

        if (! $lot) {
            return redirect()->route('deliveries.index')->withErrors('Esta entrega ya fue procesada.');
        }

        return redirect()->route('deliveries.index')->with('ok', "Ingreso confirmado en el lote {$lot->code}.");
    }

    /** Edición por el administrador: sin límites de estado ni de fechas del aviso. */
    private function editFields(DeliveryNotice $notice): array
    {
        $fields = [
            Form::field('producer_id', 'Productor', 'select', 'required', ['options' => Producer::orderBy('name')->pluck('name', 'id')->all()]),
            Form::field('expected_date', 'Fecha anunciada', 'date', 'required'),
            Form::field('expected_kg', 'Kilos anunciados (pergamino)', 'number', 'required|gt:0|max:100000'),
            ...$this->coffeeFields(null, false),
        ];
        if ($notice->lot?->received_at) {
            array_push($fields,
                Form::field('received_at', 'Fecha de ingreso', 'date', 'required|before_or_equal:today'),
                Form::field('parchment_kg', 'Peso real recibido en pergamino (kg)', 'number', 'required|gt:0|max:100000'),
                Form::field('location', 'Ubicación en bodega'),
            );
        }
        if ($points = PurchasePoint::options($notice->purchase_point_id)) {
            $fields[] = Form::field('purchase_point_id', 'Ubicación de compra', 'select', 'nullable', ['options' => $points]);
        }
        $fields[] = Form::field('notes', 'Observaciones del aviso', 'textarea');

        return $fields;
    }

    public function edit(DeliveryNotice $notice)
    {
        $lot = $notice->lot;
        $model = new DeliveryNotice($notice->only('producer_id', 'expected_date', 'expected_kg', 'notes', 'purchase_point_id'));
        foreach (['farm_id', 'commitment_id', 'process', 'variety_id'] as $name) {
            $model->{$name} = $lot?->{$name} ?? $notice->{$name};
        }
        foreach (['received_at', 'parchment_kg', 'location'] as $name) {
            $model->{$name} = $lot?->{$name};
        }
        $intro = 'Estado: '.DeliveryNotice::STATUSES[$notice->status].($lot ? ' · Lote '.$lot->code : '').'. Los cambios se aplican al aviso y al lote. Las compras ya registradas conservan sus valores: anúlelas y vuelva a calcularlas si cambia el peso.';

        return Form::view('Editar ingreso', $this->editFields($notice), $model, route('deliveries.update', $notice), 'PUT', route('deliveries.index'), $intro);
    }

    public function update(Request $request, DeliveryNotice $notice)
    {
        $data = Form::validate($request, $this->editFields($notice));
        $this->checkOwnership($data, (int) $data['producer_id']);

        DB::transaction(function () use ($data, $notice) {
            $onlyLot = array_flip(['received_at', 'parchment_kg', 'location']);
            $notice->update(array_diff_key($data, $onlyLot));
            if ($lot = $notice->lot) {
                $lot->update(array_diff_key($data, array_flip(['expected_date', 'expected_kg', 'notes'])));
                $lot->refreshStatus();
            }
        });

        return redirect()->route('deliveries.index')->with('ok', 'Ingreso actualizado.');
    }

    public function annul(Request $request, DeliveryNotice $notice)
    {
        $data = $request->validate(['reason' => 'required|max:255'], [], ['reason' => 'motivo']);
        if ($notice->status === 'anulada') {
            return back()->withErrors('Este ingreso ya está anulado.');
        }
        if ($notice->lot) {
            $notice->lot->annul($data['reason'], $request->user());
        } else {
            $notice->update(['status' => 'anulada', 'rejection_reason' => $data['reason'], 'resolved_by' => $request->user()->id, 'resolved_at' => now()]);
        }

        return back()->with('ok', 'Ingreso anulado.');
    }

    public function reject(Request $request, DeliveryNotice $notice)
    {
        $this->checkPoint($notice);
        $data = $request->validate(['rejection_reason' => 'required|max:255'], [], ['rejection_reason' => 'motivo']);
        if ($notice->status !== 'anunciada') {
            return back()->withErrors('Esta entrega ya fue procesada.');
        }
        DB::transaction(function () use ($notice, $data, $request) {
            $notice->update($data + ['status' => 'rechazada', 'resolved_by' => $request->user()->id, 'resolved_at' => now()]);
            $notice->releaseLot('Café no recibido: '.$data['rejection_reason']);
        });

        return back()->with('ok', 'Quedó registrado que el café no se recibió.');
    }
}
