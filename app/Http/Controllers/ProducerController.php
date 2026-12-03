<?php

namespace App\Http\Controllers;

use App\Models\Farm;
use App\Models\Producer;
use App\Support\Form;
use Illuminate\Http\Request;

class ProducerController extends Controller
{
    private function fields(?Producer $p = null): array
    {
        return [
            Form::field('name', 'Nombre completo', 'text', 'required'),
            Form::field('document', 'Cédula / NIT', 'text', ['nullable', 'max:30', 'unique:producers,document,'.($p?->id ?? 'NULL')]),
            Form::field('phone', 'Teléfono', 'text', 'nullable|max:40'),
            Form::field('email', 'Correo', 'email', 'nullable|email'),
            Form::field('municipality', 'Municipio'),
            Form::field('village', 'Vereda'),
            Form::field('status', 'Estado en el programa', 'select', 'required', ['options' => ['postulado' => 'Postulado', 'vinculado' => 'Vinculado', 'retirado' => 'Retirado']]),
            Form::field('joined_at', 'Fecha de vinculación', 'date', 'nullable|required_if:status,vinculado'),
            Form::field('is_associate', 'Asociado a Coocentral', 'checkbox'),
            Form::field('is_mtcp', 'Miembro MTCP', 'checkbox'),
            Form::field('notes', 'Observaciones', 'textarea'),
        ];
    }

    private function farmFields(): array
    {
        return [
            Form::field('name', 'Nombre de la finca', 'text', 'required'),
            Form::field('municipality', 'Municipio'),
            Form::field('village', 'Vereda'),
            Form::field('altitude', 'Altitud (msnm)', 'number', 'nullable|integer|min:0|max:3500'),
            Form::field('coffee_area', 'Área en café (ha)', 'number', 'nullable|min:0'),
            Form::field('trees', 'Número de árboles', 'number', 'nullable|integer|min:0'),
            Form::field('varieties', 'Variedades sembradas'),
            Form::field('annual_production_kg', 'Producción anual estimada (kg pergamino)', 'number', 'nullable|min:0'),
            Form::field('infrastructure', 'Infraestructura de beneficio, fermentación y secado', 'textarea'),
        ];
    }

    public function index(Request $request)
    {
        $producers = Producer::withCount(['farms', 'lots', 'commitments'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('document', 'like', "%$s%")->orWhere('municipality', 'like', "%$s%")))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('producers.index', compact('producers'));
    }

    public function create()
    {
        return Form::view('Nuevo productor', $this->fields(), new Producer(['status' => 'postulado', 'is_associate' => true]), route('producers.store'), 'POST', route('producers.index'));
    }

    public function store(Request $request)
    {
        $p = Producer::create(Form::validate($request, $this->fields()));

        return redirect()->route('producers.show', $p)->with('ok', 'Productor registrado. Agregue sus fincas.');
    }

    public function show(Producer $producer)
    {
        $producer->load(['farms', 'commitments.lots.physicals', 'commitments.variety', 'lots.variety', 'lots.physicals', 'lots.sensories']);

        return view('producers.show', compact('producer'));
    }

    public function edit(Producer $producer)
    {
        return Form::view('Editar productor', $this->fields($producer), $producer, route('producers.update', $producer), 'PUT', route('producers.show', $producer));
    }

    public function update(Request $request, Producer $producer)
    {
        $producer->update(Form::validate($request, $this->fields($producer)));

        return redirect()->route('producers.show', $producer)->with('ok', 'Productor actualizado.');
    }

    public function farmCreate(Producer $producer)
    {
        return Form::view('Nueva finca de '.$producer->name, $this->farmFields(), null, route('farms.store', $producer), 'POST', route('producers.show', $producer));
    }

    public function farmStore(Request $request, Producer $producer)
    {
        $producer->farms()->create(Form::validate($request, $this->farmFields()));

        return redirect()->route('producers.show', $producer)->with('ok', 'Finca registrada.');
    }

    public function farmEdit(Farm $farm)
    {
        return Form::view('Editar finca', $this->farmFields(), $farm, route('farms.update', $farm), 'PUT', route('producers.show', $farm->producer_id));
    }

    public function farmUpdate(Request $request, Farm $farm)
    {
        $farm->update(Form::validate($request, $this->farmFields()));

        return redirect()->route('producers.show', $farm->producer_id)->with('ok', 'Finca actualizada.');
    }
}
