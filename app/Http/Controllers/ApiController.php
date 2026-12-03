<?php

namespace App\Http\Controllers;

use App\Models\Lot;
use App\Models\SensoryAnalysis;
use App\Support\Form;
use Illuminate\Http\Request;

/** Integración con A-Catar y otros sistemas de Coocentral. */
class ApiController extends Controller
{
    private function present(Lot $l): array
    {
        return [
            'codigo' => $l->code, 'estado' => $l->status,
            'productor' => ['nombre' => $l->producer->name, 'documento' => $l->producer->document],
            'variedad' => $l->variety?->name, 'genetica' => $l->genetics(), 'proceso' => $l->process,
            'recibido' => $l->received_at?->toDateString(), 'pergamino_kg' => (float) $l->parchment_kg,
            'factor' => $l->factor(), 'exportable_kg' => $l->exportableKg(), 'disponible_kg' => $l->availableKg(),
            'puntaje_sca' => $l->score(), 'perfil' => $l->sensory()?->profile, 'semaforo' => $l->semaphore()[0] ?? null,
        ];
    }

    public function lots()
    {
        return ['lotes' => Lot::with(Lot::WITH)->orderBy('code')->get()->map(fn ($l) => $this->present($l))];
    }

    public function lot(string $code)
    {
        return $this->present(Lot::with(Lot::WITH)->where('code', $code)->firstOrFail());
    }

    /** Recibe (o actualiza) un resultado de catación identificado por el número de muestra. */
    public function cupping(Request $request)
    {
        $request->merge(['source' => 'a-catar']);
        $request->validate(['lot_code' => 'required|exists:lots,code', 'sample_number' => 'required|max:40']);
        $fields = array_filter(QualityController::sensoryFields(), fn ($f) => $f['type'] !== 'file');
        $data = Form::validate($request, $fields);
        QualityController::checkScore($data);
        $data['defects'] ??= 0;
        $lot = Lot::where('code', $request->lot_code)->first();

        $existing = SensoryAnalysis::where('source', 'a-catar')->where('sample_number', $data['sample_number'])->first();
        if ($existing && $existing->lot_id !== $lot->id) {
            return response()->json(['message' => 'La muestra ya está asociada a otro lote.'], 409);
        }
        if ($existing && $lot->purchases()->whereIn('status', ['aprobada', 'liquidada'])->exists()) {
            return response()->json(['message' => 'El lote tiene una compra aprobada; el resultado no se puede modificar.'], 409);
        }
        $analysis = $existing ?? new SensoryAnalysis(['lot_id' => $lot->id]);
        $analysis->fill($data)->save();
        $lot->refreshStatus();

        return response()->json(['id' => $analysis->id, 'lote' => $lot->code, 'puntaje' => (float) $analysis->score], $existing ? 200 : 201);
    }
}
