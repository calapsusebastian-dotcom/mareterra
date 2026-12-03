<?php

namespace App\Http\Controllers;

use App\Models\Commitment;
use App\Models\Customer;
use App\Models\Period;
use App\Models\Producer;
use App\Models\Variety;
use App\Support\Form;
use Illuminate\Http\Request;

class CommitmentController extends Controller
{
    private function fields(?Commitment $current = null): array
    {
        $producers = Producer::where('status', 'vinculado')->orderBy('name')->pluck('name', 'id')->all();
        // El productor ya asignado sigue siendo válido aunque no esté vinculado.
        if ($current) {
            $producers += [$current->producer_id => $current->producer->name];
        }

        return [
            Form::field('period_id', 'Periodo', 'select', 'required', ['options' => Period::orderByDesc('starts_at')->pluck('name', 'id')->all()]),
            Form::field('producer_id', 'Productor (vinculado)', 'select', 'required', ['options' => $producers]),
            Form::field('due_date', 'Fecha comprometida de entrega', 'date', 'nullable', ['help' => 'Si aún no está programada, déjela vacía.']),
            Form::field('kg', 'Volumen (kg de café excelso)', 'number', 'required|gt:0'),
            Form::field('process', 'Proceso', 'select', 'required', ['options' => config('microlotes.processes')]),
            Form::field('recipe', 'Receta / protocolo', 'select', 'nullable', ['options' => \App\Models\Recipe::options($current?->recipe), 'help' => 'Las recetas se crean en el menú «Recetas».']),
            Form::field('variety_id', 'Variedad', 'select', 'nullable', ['options' => Variety::orderBy('name')->pluck('name', 'id')->all()]),
            Form::field('genetics', 'Genética', 'select', 'nullable', ['options' => config('microlotes.genetics'), 'help' => 'Se completa sola si elige variedad.']),
            Form::field('customer_id', 'Cliente destino', 'select', 'nullable', ['options' => Customer::orderBy('name')->pluck('name', 'id')->all()]),
            Form::field('status', 'Estado', 'select', 'required', ['options' => ['vigente' => 'Vigente', 'cumplido' => 'Cumplido', 'cancelado' => 'Cancelado']]),
            Form::field('notes', 'Observaciones', 'textarea'),
        ];
    }

    public function index(Request $request)
    {
        $period = Period::selected($request->query('periodo'));
        $commitments = Commitment::with(['producer', 'customer', 'variety', 'period', 'lots.physicals'])
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->when($request->process, fn ($q, $v) => $q->where('process', $v))
            ->when($request->producer_id, fn ($q, $v) => $q->where('producer_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->month, fn ($q, $v) => $q->where('due_date', 'like', "$v%"))
            ->orderByRaw('due_date is null')->orderBy('due_date')->get();
        $producers = Producer::orderBy('name')->pluck('name', 'id');

        $periods = Period::orderByDesc('starts_at')->pluck('name', 'id');

        return view('commitments', compact('commitments', 'producers', 'periods', 'period'));
    }

    public function create(Request $request)
    {
        return Form::view('Nuevo compromiso de entrega', $this->fields(), new Commitment(['status' => 'vigente', 'producer_id' => $request->producer_id, 'period_id' => Period::current()?->id]), route('commitments.store'), 'POST', route('commitments.index'));
    }

    private function data(Request $request, ?Commitment $current = null): array
    {
        $data = Form::validate($request, $this->fields($current));
        if (! empty($data['variety_id'])) {
            $data['genetics'] = Variety::find($data['variety_id'])->genetics;
        }

        return $data;
    }

    public function store(Request $request)
    {
        Commitment::create($this->data($request));

        return redirect()->route('commitments.index')->with('ok', 'Compromiso registrado.');
    }

    public function edit(Commitment $commitment)
    {
        return Form::view('Editar compromiso', $this->fields($commitment), $commitment, route('commitments.update', $commitment), 'PUT', route('commitments.index'));
    }

    public function update(Request $request, Commitment $commitment)
    {
        $commitment->update($this->data($request, $commitment));

        return redirect()->route('commitments.index')->with('ok', 'Compromiso actualizado.');
    }
}
