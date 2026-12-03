<?php

namespace App\Http\Controllers;

use App\Models\Commitment;
use App\Models\Lot;
use App\Models\PriceTable;
use App\Models\Recipe;
use App\Support\Form;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RecipeController extends Controller
{
    private function fields(?Recipe $current = null): array
    {
        $fields = [];
        if (! $current) {
            // El nombre no se cambia después: las tablas de precios, compromisos y fichas lo usan como referencia.
            $fields[] = Form::field('name', 'Nombre de la receta', 'text', [
                'required', 'max:100', 'regex:/^[\pL\pN][\pL\pN \-\/()&+]*$/u',
            ], ['help' => 'Solo letras, números, espacios y - / ( ) & +. No se puede cambiar después.']);
        }

        return [...$fields,
            Form::field('process', 'Proceso', 'select', 'required', ['options' => config('microlotes.processes')]),
            Form::field('ferment_hours', 'Fermentación (horas)', 'text', 'nullable|max:40', ['help' => 'Ejemplo: 96-120']),
            Form::field('ph', 'pH esperado', 'text', 'nullable|max:40', ['help' => 'Ejemplo: 3,5-4,0']),
            Form::field('notes', 'Descripción o protocolo', 'textarea'),
            Form::field('active', 'Disponible para usar', 'checkbox', 'nullable', ['help' => 'Si la desactiva, deja de ofrecerse en fichas, compromisos y tablas de precios; lo ya registrado se conserva.']),
        ];
    }

    private function usage(Recipe $r): array
    {
        return [
            'commitments' => Commitment::where('recipe', $r->name)->count(),
            'lots' => Lot::where('recipe', $r->name)->orWhereHas('techSheet', fn ($q) => $q->where('process_name', $r->name))->count(),
        ];
    }

    public function index()
    {
        $recipes = Recipe::orderBy('id')->get();
        $priced = collect(PriceTable::where('active', true)->first()?->values['recipes'] ?? [])->keys()->map(fn ($n) => mb_strtolower($n))->all();

        return view('recipes', ['recipes' => $recipes, 'usage' => $recipes->mapWithKeys(fn ($r) => [$r->id => $this->usage($r)]), 'priced' => $priced]);
    }

    public function create()
    {
        return Form::view('Nueva receta', $this->fields(), new Recipe(['active' => true]), route('recipes.store'), 'POST', route('recipes.index'), 'Cree aquí la receta; sus precios se llenan después en «Tablas y mercado».');
    }

    public function store(Request $request)
    {
        $data = Form::validate($request, $this->fields());
        $data['name'] = trim($data['name']);
        // Sin distinguir mayúsculas: «df washed» es la misma receta que «DF Washed».
        if (Recipe::whereRaw('lower(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            throw ValidationException::withMessages(['name' => 'Ya existe una receta con ese nombre.']);
        }
        Recipe::create($data);

        return redirect()->route('recipes.index')->with('ok', "Receta «{$data['name']}» creada. Ahora escriba sus precios en Tablas y mercado.");
    }

    public function edit(Recipe $recipe)
    {
        return Form::view('Editar receta · '.$recipe->name, $this->fields($recipe), $recipe, route('recipes.update', $recipe), 'PUT', route('recipes.index'));
    }

    public function update(Request $request, Recipe $recipe)
    {
        $recipe->update(Form::validate($request, $this->fields($recipe)));

        return redirect()->route('recipes.index')->with('ok', 'Receta actualizada.');
    }

    public function destroy(Recipe $recipe)
    {
        $use = $this->usage($recipe);
        if ($use['commitments'] || $use['lots']) {
            return back()->withErrors('La receta está en uso ('.$use['commitments'].' compromisos, '.$use['lots'].' lotes o fichas). Desactívela en lugar de eliminarla.');
        }
        // También se quita de las tablas de precios.
        foreach (PriceTable::all()->filter->byRecipe() as $table) {
            $values = $table->values;
            unset($values['recipes'][$recipe->name]);
            $table->update(['values' => $values]);
        }
        $recipe->delete();

        return back()->with('ok', 'Receta eliminada.');
    }
}
