<?php

namespace App\Http\Controllers;

use App\Models\MarketQuote;
use App\Models\PriceTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PricingController extends Controller
{
    public function index()
    {
        return view('pricing.index', ['quotes' => MarketQuote::orderByDesc('quoted_at')->orderByDesc('id')->take(30)->get(), 'tables' => PriceTable::latest('id')->get()]);
    }

    public function storeQuote(Request $request)
    {
        MarketQuote::create($request->validate([
            'quoted_at' => 'required|date|before_or_equal:today', 'ny' => 'required|numeric|between:1,2000',
            'differential' => 'required|numeric|between:-500,2000', 'trm' => 'required|numeric|between:500,20000',
        ], [], ['quoted_at' => 'fecha', 'differential' => 'diferencial']) + ['user_id' => $request->user()->id]);

        return back()->with('ok', 'Cotización registrada.');
    }

    public function edit(Request $request, ?PriceTable $table = null)
    {
        $table = $table?->exists ? $table : new PriceTable($request->modelo === 'mareterra'
            ? ['name' => 'Mare Terra 2026-2027', 'values' => PriceTable::mareTerraValues()]
            : ['name' => '', 'values' => $request->copy ? PriceTable::findOrFail($request->copy)->values : PriceTable::emptyValues()]);

        if ($table->byRecipe()) {
            $values = $table->values;
            foreach (\App\Models\Recipe::activeNames() as $name) {
                $values['recipes'][$name] ??= array_fill_keys(array_keys(config('microlotes.ny_ranges')), array_fill(0, count(config('microlotes.model_bands')), null));
            }
            $table->values = $values;
        }

        return view($table->byRecipe() ? 'pricing.edit-recipes' : 'pricing.edit', compact('table'));
    }

    public function save(Request $request, ?PriceTable $table = null)
    {
        $rules = ['name' => 'required|max:255', 'notes' => 'nullable|max:2000'];
        $byRecipe = $table?->exists ? $table->byRecipe() : $request->has('values.recipes');
        if ($byRecipe) {
            $recipes = array_values(array_unique(array_merge($table?->exists ? array_keys($table->values['recipes']) : array_keys(PriceTable::mareTerraValues()['recipes']), \App\Models\Recipe::activeNames())));
            foreach ($recipes as $recipe) {
                foreach (array_keys(config('microlotes.ny_ranges')) as $range) {
                    foreach (array_keys(config('microlotes.model_bands')) as $band) {
                        $rules["values.recipes.$recipe.$range.$band"] = 'nullable|numeric|between:0,10000';
                    }
                }
            }
            foreach (['genetics.V1', 'genetics.V2', 'genetics.V3', 'mtcp', 'delux'] as $key) {
                $rules["values.$key"] = 'required|numeric|between:0,10000';
            }
        } else {
            foreach (PriceTable::emptyValues() as $range => $groups) {
                foreach ($groups as $group => $items) {
                    foreach (array_keys($items) as $key) {
                        $rules["values.$range.$group.$key"] = 'required|numeric|between:-1000,5000';
                    }
                }
            }
        }
        $data = $request->validate($rules, [], ['name' => 'nombre']);
        // Una casilla vacía significa que esa receta no tiene precio en esa banda.
        array_walk_recursive($data['values'], fn (&$v) => $v = $v === null ? null : (float) $v);
        if ($byRecipe) {
            // Se conservan los precios de las recetas que no se mostraron (desactivadas).
            $data['values']['recipes'] = array_replace($table?->exists ? $table->values['recipes'] : [], $data['values']['recipes'] ?? []);
        }
        $data['official'] = $request->boolean('official');
        $table = $table?->exists ? $table : new PriceTable;

        DB::transaction(function () use ($request, $table, $data) {
            $table->fill($data + ['active' => $request->boolean('active')])->save();
            if ($table->active) {
                PriceTable::where('id', '!=', $table->id)->where('active', true)->get()->each->update(['active' => false]);
            }
        });

        return redirect()->route('pricing.index')->with('ok', 'Tabla de precios guardada.');
    }

    /** Simulador de venta del cliente Mare Terra (modelo de su dashboard 2026-2027). */
    public function clientSimulator()
    {
        $path = database_path('data/mare_terra.json');
        abort_unless(is_file($path), 404);

        return view('pricing.client', ['data' => json_decode(file_get_contents($path), true), 'quote' => MarketQuote::latestQuote()]);
    }
}
