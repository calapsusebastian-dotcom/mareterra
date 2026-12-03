<?php

namespace App\Http\Controllers;

use App\Models\Lot;
use App\Models\MarketQuote;
use App\Models\PriceTable;
use App\Models\Purchase;
use App\Support\Pricing;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $purchases = Purchase::with(['lot.producer', 'approver'])->when($request->status, fn ($q, $v) => $q->where('status', $v))->latest('id')->paginate(40)->withQueryString();

        return view('purchases.index', compact('purchases'));
    }

    public function simulator(Request $request)
    {
        $quote = MarketQuote::latestQuote();
        $table = PriceTable::where('active', true)->first();
        $lot = $request->lot_id ? Lot::with(Lot::WITH)->find($request->lot_id) : null;
        $input = [
            'ny' => $quote ? (float) $quote->ny : null, 'differential' => $quote ? (float) $quote->differential : null, 'trm' => $quote ? (float) $quote->trm : null,
            'score' => null, 'process' => null, 'genetics' => null, 'factor' => null, 'parchment_kg' => null, 'recipe' => null, 'mtcp' => false,
        ];
        $result = $error = null;
        try {
            if ($lot) {
                $input = array_merge($input, Pricing::inputsFromLot($lot));
            }
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }
        $byRecipe = (bool) $table?->byRecipe();
        if ($byRecipe) {
            $input['differential'] = 0;
        }
        // Los datos de un lote no se pueden sobrescribir; solo las condiciones de mercado.
        $editable = $lot ? ['ny', 'differential', 'trm'] : array_keys($input);
        foreach ($editable as $k) {
            if ($request->filled($k)) {
                $input[$k] = $request->input($k);
            }
        }
        if ($request->boolean('calc') && ! $error) {
            $v = validator($input, [
                'ny' => 'required|numeric|gt:0', 'differential' => 'required|numeric', 'trm' => 'required|numeric|gt:0',
                'recipe' => $byRecipe && ! $lot ? 'required|string' : 'nullable|string', 'mtcp' => 'nullable|boolean',
                'score' => 'required|numeric|between:0,100', 'process' => 'required|in:lavado,honey,natural', 'genetics' => 'required|in:V1,V2,V3',
                'factor' => 'required|numeric|between:60,200', 'parchment_kg' => 'required|numeric|gt:0',
            ], [], ['ny' => 'precio NY', 'differential' => 'diferencial', 'trm' => 'TRM', 'score' => 'puntaje', 'process' => 'proceso', 'genetics' => 'genética', 'factor' => 'factor', 'parchment_kg' => 'kg de pergamino', 'recipe' => 'receta']);
            if ($v->fails()) {
                $error = implode(' ', $v->errors()->all());
            } elseif (! $table) {
                $error = 'No hay una tabla de precios activa.';
            } else {
                try {
                    $typed = $input;
                    foreach (['ny', 'differential', 'trm', 'score', 'factor', 'parchment_kg'] as $k) { $typed[$k] = (float) $typed[$k]; }
                    $result = Pricing::calculate($table, $typed);
                } catch (DomainException $e) {
                    $error = $e->getMessage();
                }
            }
        }
        $lots = Lot::with('producer')->whereNotNull('received_at')->whereNotIn('status', Lot::EXCLUDED)
            ->whereDoesntHave('purchases', fn ($q) => $q->whereIn('status', ['aprobada', 'liquidada']))->orderByDesc('code')->get();

        return view('purchases.simulator', compact('lots', 'lot', 'input', 'result', 'error', 'table', 'quote'));
    }

    /** Guarda la simulación de un lote para enviarla a aprobación. El cálculo se rehace en el servidor. */
    public function store(Request $request)
    {
        $table = PriceTable::where('active', true)->first();
        // El modelo por receta no usa diferencial.
        $market = $request->validate(['lot_id' => 'required|exists:lots,id', 'ny' => 'required|numeric|gt:0', 'differential' => ($table?->byRecipe() ? 'nullable' : 'required').'|numeric', 'trm' => 'required|numeric|gt:0']);
        $lot = Lot::with(Lot::WITH)->findOrFail($market['lot_id']);
        if (! $table) {
            return back()->withErrors('No hay una tabla de precios activa.');
        }
        if ($lot->purchase()) {
            return back()->withErrors('El lote ya tiene una compra aprobada.');
        }
        try {
            $r = Pricing::calculate($table, [
                'ny' => (float) $market['ny'], 'differential' => (float) ($market['differential'] ?? 0), 'trm' => (float) $market['trm'],
            ] + Pricing::inputsFromLot($lot));
        } catch (DomainException $e) {
            return back()->withErrors($e->getMessage());
        }
        $purchase = Purchase::create([
            'lot_id' => $lot->id, 'price_table_id' => $table->id, 'exportable_kg' => $r['exportable_kg'], 'price_clb' => $r['price_clb'],
            'price_kg' => $r['price_kg'], 'total' => $r['total'], 'detail' => $r + ['table_values' => $table->values], 'created_by' => $request->user()->id,
        ]);

        return redirect()->route('purchases.show', $purchase)->with('ok', 'Simulación guardada. Queda pendiente de aprobación.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['lot.producer', 'lot.variety', 'priceTable', 'approver', 'creator']);

        return view('purchases.show', ['p' => $purchase, 'blockers' => $purchase->status === 'simulada' ? $this->blockers($purchase) : []]);
    }

    /** Condiciones que impiden aprobar una simulación. */
    private function blockers(Purchase $p): array
    {
        $lot = Lot::with(Lot::WITH)->find($p->lot_id);
        $out = [];
        if (! $p->priceTable->official) {
            $out[] = 'La tabla de precios "'.$p->priceTable->name.'" no está marcada como oficial.';
        } elseif ($p->priceTable->values != $p->detail['table_values']) {
            $out[] = 'La tabla de precios cambió después de la simulación. Genere una nueva.';
        }
        if ($missing = $lot->missingSheet()) { $out[] = 'Ficha técnica incompleta: '.implode(', ', $missing).'.'; }
        if (in_array($lot->status, ['retenido', ...Lot::EXCLUDED])) { $out[] = 'El lote está '.$lot->status.'.'; }
        if ($lot->purchase()) { $out[] = 'El lote ya tiene una compra aprobada.'; }
        try {
            foreach (Pricing::inputsFromLot($lot) as $k => $v) {
                // Receta y MTCP solo influyen en el precio del modelo por receta.
                if (in_array($k, ['recipe', 'mtcp']) && empty($p->detail['recipe_model'])) { continue; }
                if (array_key_exists($k, $p->detail) && $v != $p->detail[$k] && ! ($k === 'recipe' && mb_strtolower((string) $v) === mb_strtolower((string) $p->detail[$k]))) { $out[] = 'Los datos del lote cambiaron después de la simulación. Genere una nueva.'; break; }
            }
        } catch (DomainException $e) {
            $out[] = $e->getMessage();
        }

        return $out;
    }

    public function approve(Request $request, Purchase $purchase)
    {
        return DB::transaction(function () use ($request, $purchase) {
            Lot::whereKey($purchase->lot_id)->lockForUpdate()->first();
            $purchase->refresh();
            if ($purchase->status !== 'simulada') {
                return back()->withErrors('Esta compra ya fue procesada.');
            }
            if ($blockers = $this->blockers($purchase)) {
                return back()->withErrors($blockers);
            }
            $purchase->update(['status' => 'aprobada', 'approved_by' => $request->user()->id, 'approved_at' => now()]);

            return back()->with('ok', 'Compra aprobada.');
        });
    }

    public function settle(Request $request, Purchase $purchase)
    {
        $data = $request->validate(['payment_reference' => 'required|max:100'], [], ['payment_reference' => 'soporte de pago']);
        if ($purchase->status !== 'aprobada') {
            return back()->withErrors('Solo se liquidan compras aprobadas.');
        }
        $purchase->update($data + ['status' => 'liquidada', 'settled_at' => now()]);

        return back()->with('ok', 'Compra liquidada.');
    }

    public function annul(Request $request, Purchase $purchase)
    {
        $admin = $request->user()->allows('admin');
        if ($purchase->status === 'anulada' || (! $admin && $purchase->status === 'liquidada')) {
            return back()->withErrors('Una compra liquidada o anulada no se puede anular.');
        }
        abort_if($purchase->status === 'aprobada' && ! $request->user()->allows('approve'), 403);
        $purchase->update(['status' => 'anulada']);

        return back()->with('ok', 'Compra anulada.');
    }
}
