<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\Commitment;
use App\Models\Customer;
use App\Models\Farm;
use App\Models\Lot;
use App\Models\LotFile;
use App\Models\Producer;
use App\Models\TechSheet;
use App\Models\Variety;
use App\Support\Form;
use App\Support\Matching;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LotController extends Controller
{
    private function fields(?Lot $lot = null): array
    {
        $fields = [
            Form::field('producer_id', 'Productor', 'select', 'required', ['options' => Producer::orderBy('name')->pluck('name', 'id')->all()]),
            Form::field('farm_id', 'Finca', 'select', 'nullable', ['options' => Farm::with('producer')->get()->mapWithKeys(fn ($f) => [$f->id => $f->producer->name.' · '.$f->name])->sort()->all()]),
            Form::field('commitment_id', 'Compromiso que cumple', 'select', 'nullable', ['options' => Commitment::with(['producer', 'period'])->where('status', '!=', 'cancelado')->get()->mapWithKeys(fn ($c) => [$c->id => $c->producer->name.' · '.($c->period ? $c->period->name.' · ' : '').($c->due_date?->format('m/Y') ?? 'sin fecha').' · '.$c->process.' '.($c->recipe ?? '').' · '.(float) $c->kg.' kg (#'.$c->id.')'])->sort()->all()]),
            Form::field('variety_id', 'Variedad', 'select', 'nullable', ['options' => Variety::orderBy('name')->pluck('name', 'id')->all()]),
            Form::field('process', 'Proceso', 'select', 'nullable', ['options' => config('microlotes.processes')]),
            Form::field('recipe', 'Receta / protocolo', 'select', 'nullable', ['options' => \App\Models\Recipe::options($lot?->recipe)]),
            Form::field('customer_id', 'Cliente destino', 'select', 'nullable', ['options' => Customer::orderBy('name')->pluck('name', 'id')->all()]),
            Form::field('received_at', 'Fecha de recepción', 'date', 'nullable|before_or_equal:today|required_with:parchment_kg', ['help' => 'Déjela vacía si el lote aún no ha llegado.']),
            Form::field('parchment_kg', 'Peso recibido en pergamino (kg)', 'number', 'nullable|gt:0|required_with:received_at'),
            Form::field('stored_at', 'Fecha de ingreso a almacenamiento', 'date', 'nullable|after_or_equal:received_at'),
            Form::field('purchase_point_id', 'Ubicación de compra', 'select', 'nullable', ['options' => \App\Models\PurchasePoint::options($lot?->purchase_point_id)]),
            Form::field('shipment_id', 'Embarque', 'select', 'nullable', ['options' => \App\Models\Shipment::with('milestones')->orderBy('number')->get()->mapWithKeys(fn ($s) => [$s->id => 'Embarque '.$s->number.($s->sailsAt() ? ' · salida '.$s->sailsAt()->format('d/m/Y') : '')])->all(), 'help' => 'Embarque en el que irá este café; cuenta como acopio del embarque.']),
            Form::field('location', 'Ubicación en bodega'),
            Form::field('presentation', 'Presentación comercial', 'select', 'nullable', ['options' => config('microlotes.presentations')]),
            Form::field('notes', 'Observaciones', 'textarea'),
        ];
        if (auth()->user()->allows('receive')) {
            return $fields;
        }
        $fields = array_values(array_filter($fields, fn ($f) => ! in_array($f['name'], ['received_at', 'parchment_kg'])));
        foreach ($fields as &$f) {
            if ($f['name'] === 'stored_at') { $f['rules'] = ['nullable']; }
        }

        return $fields;
    }

    private function sheetFields(?Lot $lot = null): array
    {
        $list = fn (string $key) => array_combine(config("microlotes.$key"), config("microlotes.$key"));
        $names = \App\Models\PriceTable::recipeNames();
        $recipes = array_combine($names, $names);
        // Un nombre escrito antes de existir la lista se conserva como opción.
        if ($saved = $lot?->techSheet?->process_name) {
            $recipes += [$saved => $saved];
        }

        return [
            Form::field('process_name', 'Nombre del proceso', 'select', 'nullable', ['options' => $recipes]),
            Form::field('cherry_kg', 'Cereza roja utilizada (kg)', 'number', 'nullable|gt:0'),
            Form::field('brix_in', 'Maduración: Brix de entrada (°Bx)', 'number', 'nullable|between:0,40'),
            Form::field('ferment_start', 'Fecha de inicio del proceso', 'date'),
            Form::field('ferment_place', 'Lugar de fermentación', 'select', 'nullable', ['options' => $list('ferment_places')]),
            Form::field('ferment_hours', 'Duración de la fermentación (horas)', 'number', 'nullable|between:0,2000'),
            Form::field('ph_final', 'pH al final de la fermentación', 'number', 'nullable|between:0,14', ['help' => 'Rango típico de calidad: 3,5 – 4,5']),
            Form::field('brix_post', 'Brix post-fermentación (°Bx)', 'number', 'nullable|between:0,40'),
            Form::field('drying_technique', 'Técnica de secado', 'select', 'nullable', ['options' => $list('drying_techniques')]),
            Form::field('drying_place', 'Lugar de secado', 'select', 'nullable', ['options' => $list('drying_places')]),
            Form::field('drying_days', 'Duración del secado (días)', 'number', 'nullable|integer|between:0,365'),
            Form::field('finished_at', 'Fecha de finalización', 'date', 'nullable|after_or_equal:ferment_start'),
            Form::field('output_kg', 'Cereza deshidratada / pergamino (kg)', 'number', 'nullable|gt:0'),
            Form::field('humidity', 'Humedad final (%)', 'number', 'nullable|between:0,100', ['help' => 'Óptimo: 10,5 % – 11,5 %']),
            Form::field('comments', 'Comentarios y observaciones', 'textarea'),
        ];
    }

    public function index(Request $request)
    {
        $lots = Lot::with(Lot::WITH)
            ->when($request->producer_id, fn ($q, $v) => $q->where('producer_id', $v))
            ->when($request->process, fn ($q, $v) => $q->where('process', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->genetics, fn ($q, $v) => $q->whereHas('variety', fn ($w) => $w->where('genetics', $v)))
            ->when($request->customer_id, fn ($q, $v) => $q->where(fn ($w) => $w->where('customer_id', $v)->orWhereHas('allocations', fn ($a) => $a->where('customer_id', $v)->where('status', '!=', 'anulado'))))
            ->when($request->q, fn ($q, $v) => $q->where('code', 'like', "%$v%"))
            ->orderByDesc('code')->get();
        if ($request->filled('min_score')) {
            $lots = $lots->filter(fn ($l) => $l->score() >= (float) $request->min_score);
        }
        if ($request->filled('min_kg')) {
            $lots = $lots->filter(fn ($l) => $l->availableKg() >= (float) $request->min_kg);
        }

        return view('lots.index', [
            'lots' => $lots,
            'producers' => Producer::orderBy('name')->pluck('name', 'id'),
            'customers' => Customer::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    private function save(Request $request, ?Lot $lot = null): Lot
    {
        $data = Form::validate($request, $this->fields($lot));
        foreach (['farm_id' => Farm::class, 'commitment_id' => Commitment::class] as $key => $class) {
            if (! empty($data[$key]) && $class::find($data[$key])->producer_id != $data['producer_id']) {
                throw ValidationException::withMessages([$key => 'La finca y el compromiso deben pertenecer al productor del lote.']);
            }
        }
        if ($lot && $lot->allocations()->whereIn('status', Allocation::ACTIVE)->exists() && array_key_exists('received_at', $data) && empty($data['received_at'])) {
            throw ValidationException::withMessages(['received_at' => 'El lote tiene asignaciones; no puede quedar sin recibir.']);
        }
        if ($lot) {
            $lot->update($data);
        } else {
            // Reintenta si dos usuarios generan el mismo código al tiempo.
            $lot = retry(5, fn () => Lot::create($data + ['code' => Lot::nextCode()]), 100);
        }
        $lot->refreshStatus();

        return $lot;
    }

    public function create(Request $request)
    {
        return Form::view('Registrar lote', $this->fields(), new Lot($request->only('producer_id', 'commitment_id')), route('lots.store'), 'POST', route('lots.index'), 'El código único del lote se genera automáticamente.');
    }

    public function store(Request $request)
    {
        $lot = $this->save($request);

        return redirect()->route('lots.show', $lot)->with('ok', "Lote {$lot->code} creado.");
    }

    public function show(Lot $lot)
    {
        $lot->load([...Lot::WITH, 'farm', 'commitment']);
        $matches = Customer::orderBy('name')->get()->map(fn ($c) => ['customer' => $c, 'rows' => Matching::check($lot, $c), 'ok' => Matching::passes($lot, $c)]);

        return view('lots.show', compact('lot', 'matches'));
    }

    public function edit(Lot $lot)
    {
        return Form::view('Editar lote '.$lot->code, $this->fields($lot), $lot, route('lots.update', $lot), 'PUT', route('lots.show', $lot));
    }

    public function update(Request $request, Lot $lot)
    {
        $this->save($request, $lot);

        return redirect()->route('lots.show', $lot)->with('ok', 'Lote actualizado.');
    }

    public function status(Request $request, Lot $lot)
    {
        $data = $request->validate(['status' => 'required|in:retenido,rechazado,liberar', 'reason' => 'required|max:500'], [], ['reason' => 'motivo']);
        abort_if($lot->status === 'anulado' && ! $request->user()->allows('admin'), 403);
        if ($data['status'] === 'rechazado' && $lot->allocations()->whereIn('status', Allocation::ACTIVE)->exists()) {
            return back()->withErrors('Anule primero las asignaciones activas del lote.');
        }
        $note = trim($lot->notes."\n".now()->format('d/m/Y H:i').' '.$request->user()->name.' → '.$data['status'].': '.$data['reason']);
        $lot->update(['status' => $data['status'] === 'liberar' ? 'recibido' : $data['status'], 'notes' => $note]);
        $lot->refreshStatus();

        return back()->with('ok', 'Estado del lote actualizado.');
    }

    public function annul(Request $request, Lot $lot)
    {
        $data = $request->validate(['reason' => 'required|max:255'], [], ['reason' => 'motivo']);
        if ($lot->status === 'anulado') {
            return back()->withErrors('El lote ya está anulado.');
        }
        $lot->annul($data['reason'], $request->user());

        return back()->with('ok', "Ingreso del lote {$lot->code} anulado.");
    }

    /** Datos del lote que el caficultor completa si no se registraron al recibir el café. */
    private function growerLotFields(Lot $lot): array
    {
        if (! auth()->user()->isGrower()) {
            return [];
        }
        $fields = [
            'farm_id' => Form::field('farm_id', 'Finca', 'select', 'required', ['options' => Farm::where('producer_id', $lot->producer_id)->orderBy('name')->pluck('name', 'id')->all()]),
            'variety_id' => Form::field('variety_id', 'Variedad', 'select', 'required', ['options' => Variety::orderBy('name')->pluck('name', 'id')->all()]),
            'process' => Form::field('process', 'Proceso', 'select', 'required', ['options' => config('microlotes.processes')]),
        ];

        // Sin fincas registradas no se exige: Coocentral debe crearla primero.
        return array_values(array_filter($fields, fn ($f) => ! $lot->{$f['name']} && $f['options']));
    }

    private function backToLot(Lot $lot): string
    {
        return route(auth()->user()->isGrower() ? 'mylots.show' : 'lots.show', $lot);
    }

    public function sheet(Lot $lot)
    {
        $sheet = $lot->techSheet ?? new TechSheet;
        // Se propone la receta del lote o la del compromiso que cumple.
        $sheet->process_name ??= $lot->recipe ?: $lot->commitment?->recipe;

        return Form::view('Ficha técnica · '.$lot->code, [...$this->growerLotFields($lot), ...$this->sheetFields($lot)], $sheet, route('sheet.save', $lot), 'PUT', $this->backToLot($lot), 'Puede guardar avances. La ficha queda completa cuando todas las variables y fotografías estén registradas; sin eso no se puede aprobar la compra.');
    }

    public function saveSheet(Request $request, Lot $lot)
    {
        $extra = $this->growerLotFields($lot);
        $data = Form::validate($request, [...$extra, ...$this->sheetFields($lot)]);
        if ($names = array_column($extra, 'name')) {
            $lot->update(array_intersect_key($data, array_flip($names)));
            $data = array_diff_key($data, array_flip($names));
        }
        $sheet = $lot->techSheet ?? new TechSheet(['lot_id' => $lot->id]);
        $sheet->fill($data)->save();
        $missing = count(Lot::with(Lot::WITH)->find($lot->id)->missingSheet());

        return redirect($this->backToLot($lot))->with('ok', $missing ? "Ficha guardada. Faltan $missing datos para completarla." : 'Ficha técnica completa.');
    }

    public function printSheet(Lot $lot)
    {
        $lot->load([...Lot::WITH, 'farm']);

        return view('lots.print', ['lot' => $lot]);
    }

    public function upload(Request $request, Lot $lot)
    {
        $request->validate([
            'category' => 'required|in:'.implode(',', array_keys(config('microlotes.file_categories'))),
            'photos' => 'required|array|max:10',
            'photos.*' => 'file|mimes:jpg,jpeg,png,webp|max:10240',
        ], [], ['photos' => 'fotografías', 'photos.*' => 'fotografía']);
        foreach ($request->file('photos') as $file) {
            $lot->files()->create([
                'category' => $request->category, 'path' => $file->store("lotes/{$lot->id}"),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 200), 'user_id' => $request->user()->id,
            ]);
        }

        return back()->with('ok', 'Fotografías adjuntadas.');
    }

    public function file(LotFile $file)
    {
        Gate::authorize('viewLot', $file->lot);
        abort_unless(Storage::exists($file->path), 404);

        return Storage::response($file->path);
    }

    public function deleteFile(LotFile $file)
    {
        Gate::authorize('editSheet', $file->lot);
        Storage::delete($file->path);
        $file->delete();

        return back()->with('ok', 'Fotografía eliminada.');
    }
}
