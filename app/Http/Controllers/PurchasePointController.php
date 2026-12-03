<?php

namespace App\Http\Controllers;

use App\Models\PurchasePoint;
use App\Support\Form;
use Illuminate\Http\Request;

class PurchasePointController extends Controller
{
    private function fields(?PurchasePoint $current = null): array
    {
        return [
            Form::field('name', 'Nombre de la ubicación', 'text', ['required', 'max:100', 'unique:purchase_points,name'.($current ? ','.$current->id : '')]),
            Form::field('municipality', 'Municipio', 'text', 'nullable|max:100'),
            Form::field('address', 'Dirección o referencia'),
            Form::field('active', 'Disponible para recibir café', 'checkbox'),
        ];
    }

    public function index()
    {
        return view('admin.points', ['points' => PurchasePoint::with('users')->withCount('notices')->orderBy('name')->get()]);
    }

    public function create()
    {
        return Form::view('Nueva ubicación de compra', $this->fields(), new PurchasePoint(['active' => true]), route('points.store'), 'POST', route('points.index'));
    }

    public function store(Request $request)
    {
        PurchasePoint::create(Form::validate($request, $this->fields()));

        return redirect()->route('points.index')->with('ok', 'Ubicación creada. Asígnela a su fiel en Usuarios y perfiles.');
    }

    public function edit(PurchasePoint $point)
    {
        return Form::view('Editar ubicación', $this->fields($point), $point, route('points.update', $point), 'PUT', route('points.index'));
    }

    public function update(Request $request, PurchasePoint $point)
    {
        $point->update(Form::validate($request, $this->fields($point)));

        return redirect()->route('points.index')->with('ok', 'Ubicación actualizada.');
    }

    public function destroy(PurchasePoint $point)
    {
        if ($point->users()->exists() || $point->notices()->exists()) {
            return back()->withErrors('La ubicación tiene usuarios o entregas. Desactívela en lugar de eliminarla.');
        }
        $point->delete();

        return back()->with('ok', 'Ubicación eliminada.');
    }
}
