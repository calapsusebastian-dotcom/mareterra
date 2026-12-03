<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lot;
use App\Support\Form;
use App\Support\Matching;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    private function fields(?Customer $c = null): array
    {
        return [
            Form::field('name', 'Nombre del cliente', 'text', ['required', 'max:255', 'unique:customers,name,'.($c?->id ?? 'NULL')]),
            Form::field('type', 'Tipo', 'select', 'required', ['options' => ['nacional' => 'Nacional', 'internacional' => 'Internacional']]),
            Form::field('country', 'País'),
            Form::field('contact', 'Contacto'),
            Form::field('email', 'Correo', 'email', 'nullable|email'),
            Form::field('phone', 'Teléfono', 'text', 'nullable|max:40'),
            Form::field('min_score', 'Puntaje SCA mínimo', 'number', 'nullable|between:0,100'),
            Form::field('processes', 'Procesos que compra', 'checks', 'nullable', ['options' => config('microlotes.processes')]),
            Form::field('genetics', 'Genéticas que compra', 'checks', 'nullable', ['options' => config('microlotes.genetics')]),
            Form::field('max_factor', 'Factor de rendimiento máximo', 'number', 'nullable|between:60,200'),
            Form::field('min_humidity', 'Humedad mínima (%)', 'number', 'nullable|between:0,100'),
            Form::field('max_humidity', 'Humedad máxima (%)', 'number', 'nullable|between:0,100'),
            Form::field('min_lot_kg', 'Volumen mínimo por lote (kg excelso)', 'number', 'nullable|min:0'),
            Form::field('presentation', 'Presentación requerida', 'select', 'nullable', ['options' => config('microlotes.presentations')]),
            Form::field('profile_keywords', 'Notas de taza buscadas (separadas por coma)'),
            Form::field('specifications', 'Otras especificaciones', 'textarea'),
        ];
    }

    public function index()
    {
        $customers = Customer::with(['allocations', 'commitments'])->orderBy('name')->get();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return Form::view('Nuevo cliente', $this->fields(), new Customer(['type' => 'nacional']), route('customers.store'), 'POST', route('customers.index'));
    }

    public function store(Request $request)
    {
        $c = Customer::create(Form::validate($request, $this->fields()));

        return redirect()->route('customers.show', $c)->with('ok', 'Cliente registrado.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['allocations.lot.producer', 'commitments.lots.physicals', 'commitments.producer']);
        $candidates = Lot::with(Lot::WITH)->whereNotNull('received_at')->where('status', '!=', 'retenido')->get()->filter(fn ($l) => $l->availableKg() > 0)
            ->map(function ($l) use ($customer) {
                $rows = Matching::check($l, $customer);

                return ['lot' => $l, 'rows' => $rows, 'met' => count(array_filter($rows, fn ($r) => $r['ok']))];
            })->sortByDesc('met');

        return view('customers.show', compact('customer', 'candidates'));
    }

    public function edit(Customer $customer)
    {
        return Form::view('Editar cliente', $this->fields($customer), $customer, route('customers.update', $customer), 'PUT', route('customers.show', $customer));
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update(Form::validate($request, $this->fields($customer)));

        return redirect()->route('customers.show', $customer)->with('ok', 'Cliente actualizado.');
    }
}
