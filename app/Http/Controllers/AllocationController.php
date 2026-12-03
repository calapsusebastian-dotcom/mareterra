<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\Customer;
use App\Models\Lot;
use App\Models\MarketQuote;
use App\Support\Matching;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AllocationController extends Controller
{
    public function index(Request $request)
    {
        $allocations = Allocation::with(['lot.producer', 'lot.purchases', 'lot.physicals', 'lot.allocations', 'customer'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))->latest('id')->paginate(40)->withQueryString();

        return view('allocations', ['allocations' => $allocations, 'trm' => MarketQuote::latestQuote()?->trm]);
    }

    public function store(Request $request, Lot $lot)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id', 'kg' => 'required|numeric|gt:0', 'sale_clb' => 'nullable|numeric|gt:0',
            'presentation' => 'nullable|in:'.implode(',', array_keys(config('microlotes.presentations'))), 'exception_reason' => 'nullable|max:255',
        ], [], ['kg' => 'kilos', 'customer_id' => 'cliente', 'sale_clb' => 'precio de venta']);

        DB::transaction(function () use ($lot, $data) {
            // Bloqueo para que dos usuarios no reserven los mismos kilos.
            Lot::whereKey($lot->id)->lockForUpdate()->first();
            $lot->refresh()->load(Lot::WITH);
            if (in_array($lot->status, config('microlotes.manual_statuses'))) {
                throw ValidationException::withMessages(['kg' => "El lote está {$lot->status}."]);
            }
            if ($data['kg'] > $lot->availableKg() + 0.001) {
                throw ValidationException::withMessages(['kg' => 'Solo hay '.number_format($lot->availableKg(), 2, ',', '.').' kg exportables disponibles.']);
            }
            if (Matching::passes($lot, Customer::find($data['customer_id'])) === false && empty($data['exception_reason'])) {
                throw ValidationException::withMessages(['exception_reason' => 'El lote no cumple los requisitos del cliente. Escriba la justificación de la excepción.']);
            }
            $lot->allocations()->create($data + ['status' => 'reservado', 'reserved_at' => today(), 'trm' => MarketQuote::latestQuote()?->trm]);
            $lot->update(['customer_id' => $data['customer_id']]);
            $lot->refreshStatus();
        });

        return back()->with('ok', 'Café reservado.');
    }

    public function update(Request $request, Allocation $allocation)
    {
        $next = $request->validate(['status' => 'required|in:vendido,despachado,anulado'])['status'];
        $allowed = ['reservado' => ['vendido', 'anulado'], 'vendido' => ['despachado', 'anulado']];
        if ($request->user()->allows('admin')) {
            $allowed['despachado'] = ['anulado'];
        }
        if (! in_array($next, $allowed[$allocation->status] ?? [])) {
            return back()->withErrors('Cambio de estado no permitido.');
        }
        $changes = ['status' => $next];
        if ($next === 'vendido') {
            $changes += $request->validate(['sale_clb' => 'required|numeric|gt:0', 'trm' => 'required|numeric|gt:0'], [], ['sale_clb' => 'precio de venta', 'trm' => 'TRM']) + ['sold_at' => today()];
        }
        if ($next === 'despachado') {
            $changes['dispatched_at'] = $request->validate(['dispatched_at' => 'required|date|before_or_equal:today'], [], ['dispatched_at' => 'fecha de despacho'])['dispatched_at'];
        }
        $allocation->update($changes);
        $lot = $allocation->lot;
        $ok = 'Asignación actualizada.';
        if ($next === 'anulado') {
            // El café vuelve a quedar libre: el cliente anulado deja de ser el destino del lote.
            if ($lot->customer_id === $allocation->customer_id && ! $lot->allocations()->whereIn('status', Allocation::ACTIVE)->where('customer_id', $allocation->customer_id)->exists()) {
                $lot->update(['customer_id' => null]);
            }
        }
        $lot->refreshStatus();
        if ($next === 'anulado' && $lot->availableKg() > 0) {
            $ok = 'Asignación anulada. El lote '.$lot->code.' tiene '.number_format($lot->availableKg(), 2, ',', '.').' kg disponibles para asignar.';
        }

        return back()->with('ok', $ok);
    }
}
