<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Support\Form;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodController extends Controller
{
    private function fields(?Period $current = null): array
    {
        $fields = [
            Form::field('name', 'Nombre del periodo', 'text', ['required', 'max:80', 'unique:periods,name'.($current ? ','.$current->id : '')], ['help' => 'Ejemplo: Cosecha 2027-1']),
            Form::field('starts_at', 'Fecha inicial', 'date', 'required'),
            Form::field('ends_at', 'Fecha final', 'date', 'required|after_or_equal:starts_at'),
        ];
        if (! $current && Period::exists()) {
            $fields[] = Form::field('copy_from', 'Copiar compromisos de', 'select', 'nullable', [
                'options' => Period::orderByDesc('starts_at')->pluck('name', 'id')->all(),
                'help' => 'Opcional. Copia los compromisos no cancelados, sin fecha de entrega, para que solo ajuste las cantidades.',
            ]);
        }

        return $fields;
    }

    /** Dos periodos no se cruzan: así un lote sin compromiso no se cuenta dos veces. */
    private function data(Request $request, ?Period $current = null): array
    {
        $data = Form::validate($request, $this->fields($current));
        $other = Period::when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->whereDate('starts_at', '<=', $data['ends_at'])->whereDate('ends_at', '>=', $data['starts_at'])->first();
        if ($other) {
            throw ValidationException::withMessages(['starts_at' => "Las fechas se cruzan con «{$other->name}» ({$other->starts_at->format('d/m/Y')} a {$other->ends_at->format('d/m/Y')})."]);
        }

        return $data;
    }

    public function index()
    {
        return view('periods', ['periods' => Period::with('commitments')->orderByDesc('starts_at')->get(), 'current' => Period::current()]);
    }

    public function create()
    {
        return Form::view('Nuevo periodo', $this->fields(), null, route('periods.store'), 'POST', route('periods.index'));
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        $copied = DB::transaction(function () use ($data) {
            $from = $data['copy_from'] ?? null;
            unset($data['copy_from']);
            $period = Period::create($data);
            if (! $from) {
                return 0;
            }

            return Period::find($from)->commitments()->where('status', '!=', 'cancelado')->get()->each(function ($c) use ($period) {
                $c->replicate()->fill(['period_id' => $period->id, 'status' => 'vigente', 'due_date' => null])->save();
            })->count();
        });

        return redirect()->route('periods.index')->with('ok', 'Periodo creado.'.($copied ? " Se copiaron $copied compromisos." : ''));
    }

    public function edit(Period $period)
    {
        return Form::view('Editar periodo', $this->fields($period), $period, route('periods.update', $period), 'PUT', route('periods.index'));
    }

    public function update(Request $request, Period $period)
    {
        $period->update($this->data($request, $period));

        return redirect()->route('periods.index')->with('ok', 'Periodo actualizado.');
    }

    public function destroy(Period $period)
    {
        if ($period->commitments()->exists()) {
            return back()->withErrors('El periodo tiene compromisos; no se puede eliminar.');
        }
        $period->delete();

        return back()->with('ok', 'Periodo eliminado.');
    }
}
