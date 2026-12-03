<?php

namespace App\Http\Controllers;

use App\Models\Lot;
use App\Models\PhysicalAnalysis;
use App\Models\SensoryAnalysis;
use App\Support\Certificate;
use App\Support\Form;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QualityController extends Controller
{
    /** Valida el formato "Registro análisis especiales". Acepta coma decimal y guion como casilla vacía. */
    private function validatePhysical(Request $request): array
    {
        $clean = function ($v) {
            $v = str_replace(',', '.', trim((string) $v));

            return in_array($v, ['', '-', '—', '.']) ? null : (preg_match('/^\d*\.?\d*$/', $v) ? rtrim($v, '.') : $v);
        };
        $numeric = ['humidity', 'water_activity', 'sample_g', 'almond_g', 'peeled_g', 'unthreshed_g', 'foreign_g'];
        $input = [];
        foreach ($numeric as $name) {
            $input[$name] = $clean($request->input($name));
        }
        $input['grid'] = array_map(fn ($row) => array_map($clean, (array) $row), (array) $request->input('grid'));
        $request->merge($input);

        $columns = ['sana'];
        $rules = [
            'analyzed_at' => 'required|date|before_or_equal:today',
            'analyst' => 'required|max:255',
            'remission_number' => 'nullable|max:255',
            'huller' => 'nullable|max:255',
            'foreign_what' => 'nullable|max:255',
            'humidity' => 'required|numeric|between:0,100',
            'water_activity' => 'nullable|numeric|between:0,100',
            'sample_g' => 'required|numeric|gt:0|max:100000',
            'almond_g' => 'nullable|numeric|gt:0|lte:sample_g',
            'peeled_g' => 'nullable|numeric|min:0|lte:sample_g',
            'unthreshed_g' => 'nullable|numeric|min:0|lte:sample_g',
            'foreign_g' => 'nullable|numeric|min:0|lte:sample_g',
        ];
        $names = [
            'analyzed_at' => 'fecha', 'analyst' => 'analizado por', 'remission_number' => 'remisión', 'huller' => 'equipo de trilla',
            'foreign_what' => 'cuál', 'humidity' => 'humedad', 'water_activity' => 'AW', 'sample_g' => 'muestra', 'almond_g' => 'almendra total',
            'peeled_g' => 'granos pelados', 'unthreshed_g' => 'granos sin trillar', 'foreign_g' => 'materia extraña',
        ];
        foreach (PhysicalAnalysis::defectKeys() as $d) {
            array_push($columns, $d.'_g', $d.'_n');
        }
        $rules['grid'] = 'required|array:'.implode(',', PhysicalAnalysis::MESHES);
        $rules['grid.*'] = 'array:'.implode(',', $columns);
        foreach ($columns as $column) {
            $rules["grid.*.$column"] = str_ends_with($column, '_n') ? 'nullable|integer|min:0|max:100000' : 'nullable|numeric|min:0|max:100000';
            $names["grid.*.$column"] = 'tabla de mallas';
        }
        $data = $request->validate($rules, [], $names);

        $totals = PhysicalAnalysis::totals($data['grid']);
        if ($totals['sound'] <= 0) {
            throw ValidationException::withMessages(['grid' => 'Registre la almendra sana en las mallas '.implode(', ', PhysicalAnalysis::SOUND_MESHES).'.']);
        }
        $weighed = round($totals['all'] + $totals['pasilla'], 2);
        if ($weighed > ($data['almond_g'] ?? $data['sample_g']) + 0.5) {
            throw ValidationException::withMessages(['grid' => "La tabla suma $weighed g, más que la ".(isset($data['almond_g']) ? 'almendra total' : 'muestra').'. Revise los pesos.']);
        }

        return $data;
    }

    public static function sensoryFields(): array
    {
        $fields = [
            Form::field('source', 'Fuente', 'select', 'required', ['options' => ['a-catar' => 'A-Catar', 'interna' => 'Catación interna', 'cliente' => 'Cliente']]),
            Form::field('sample_number', 'Número de muestra', 'text', 'nullable|max:40|required_if:source,a-catar'),
            Form::field('cupped_at', 'Fecha y hora de catación', 'datetime-local', 'required'),
            Form::field('cupper', 'Catador', 'text', 'required'),
        ];
        foreach (SensoryAnalysis::ATTRIBUTES as $name => $label) {
            $fields[] = Form::field($name, $label, 'number', 'nullable|between:0,10');
        }

        return array_merge($fields, [
            Form::field('defects', 'Puntos por defectos', 'number', 'nullable|between:0,100'),
            Form::field('score', 'Puntaje SCA total', 'number', 'required|between:0,100', ['help' => 'Debe coincidir con la suma de los atributos menos defectos.']),
            Form::field('profile', 'Perfil de taza / notas', 'textarea'),
            Form::field('certificate_url', 'Enlace del certificado A-Catar', 'text', 'nullable|url:https,http|max:500'),
            Form::field('certificate', 'Certificado (PDF o imagen)', 'file', 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240'),
        ]);
    }

    /** Verifica que el puntaje total sea coherente con los atributos. */
    public static function checkScore(array $data): void
    {
        $values = array_map(fn ($a) => $data[$a] ?? null, array_keys(SensoryAnalysis::ATTRIBUTES));
        if (in_array(null, $values, true)) {
            return;
        }
        $sum = array_sum($values) - ($data['defects'] ?? 0);
        if (abs($sum - $data['score']) > 0.26) {
            throw ValidationException::withMessages(['score' => 'El puntaje ('.$data['score'].') no coincide con la suma de atributos menos defectos ('.round($sum, 2).').']);
        }
    }

    public function physicalCreate(Lot $lot)
    {
        $analysis = new PhysicalAnalysis(['analyzed_at' => today(), 'analyst' => auth()->user()->name, 'sample_g' => 250]);

        return view('physical', compact('lot', 'analysis'));
    }

    public function physicalShow(PhysicalAnalysis $analysis)
    {
        return view('physical', ['lot' => $analysis->lot, 'analysis' => $analysis]);
    }

    public function physicalStore(Request $request, Lot $lot)
    {
        $analysis = $lot->physicals()->create($this->validatePhysical($request));
        $lot->refreshStatus();

        return redirect()->route('lots.show', $lot)->with('ok', 'Análisis registrado. Factor de rendimiento: '.number_format($analysis->factor, 2, ',', '.'));
    }

    /** En pantalla solo se carga el certificado; el puntaje se pide únicamente si no se pudo leer. */
    private function certificateFields(bool $askScore): array
    {
        $fields = [Form::field('certificate', 'Certificado de catación (PDF o imagen)', 'file', 'required|file|mimes:pdf,jpg,jpeg,png|max:10240')];
        if ($askScore) {
            $fields[] = Form::field('score', 'Puntaje SCA total', 'number', 'nullable|between:0,100', ['help' => 'No se pudo leer del archivo: escríbalo y vuelva a seleccionar el certificado.']);
        }

        return $fields;
    }

    public function sensoryCreate(Lot $lot)
    {
        $askScore = session('errors')?->has('score') || old('score') !== null;

        return Form::view('Catación · '.$lot->code, $this->certificateFields($askScore), null, route('sensory.store', $lot), 'POST', route('lots.show', $lot), 'Cargue el certificado. El puntaje, la muestra, la fecha y el catador se leen del PDF de A-Catar.');
    }

    public function sensoryStore(Request $request, Lot $lot)
    {
        $input = Form::validate($request, $this->certificateFields(true));
        $file = $request->file('certificate');
        $read = [];
        if ($file->extension() === 'pdf') {
            // Un PDF dañado o con otro formato no debe detener el registro.
            $read = rescue(fn () => Certificate::read($file->getRealPath()), [], false);
        }
        $score = $read['score'] ?? $input['score'] ?? null;
        if ($score === null) {
            throw ValidationException::withMessages(['score' => 'No se pudo leer el puntaje del archivo. Escríbalo y vuelva a seleccionar el certificado.']);
        }
        $source = isset($read['sample_number']) ? 'a-catar' : 'interna';
        if (isset($read['sample_number']) && SensoryAnalysis::where('source', $source)->where('sample_number', $read['sample_number'])->exists()) {
            throw ValidationException::withMessages(['certificate' => 'La muestra #'.$read['sample_number'].' ya está registrada.']);
        }
        $lot->sensories()->create([
            'source' => $source, 'sample_number' => $read['sample_number'] ?? null, 'score' => $score, 'defects' => 0,
            'cupped_at' => $read['cupped_at'] ?? now(), 'cupper' => $read['cupper'] ?? 'Según certificado',
            'certificate_path' => $file->store("certificados/{$lot->id}"),
        ]);
        $lot->refreshStatus();
        $ok = 'Catación registrada. Puntaje SCA: '.number_format($score, 2, ',', '.').(isset($read['score']) ? ' (leído del certificado).' : ' (digitado).');

        return redirect()->route('lots.show', $lot)->with('ok', $ok);
    }

    public function destroyPhysical(PhysicalAnalysis $analysis)
    {
        return $this->destroy($analysis);
    }

    public function destroySensory(SensoryAnalysis $analysis)
    {
        return $this->destroy($analysis);
    }

    private function destroy(PhysicalAnalysis|SensoryAnalysis $analysis)
    {
        $lot = $analysis->lot;
        if (! auth()->user()->allows('admin') && $lot->purchases()->whereIn('status', ['aprobada', 'liquidada'])->exists()) {
            return back()->withErrors('El lote tiene una compra aprobada; no se pueden eliminar análisis. Registre uno nuevo si hay una corrección.');
        }
        $analysis->delete();
        $lot->refreshStatus();

        return back()->with('ok', 'Análisis eliminado.');
    }

    public function certificate(SensoryAnalysis $analysis)
    {
        abort_unless($analysis->certificate_path && Storage::exists($analysis->certificate_path), 404);
        if (auth()->user()->role === 'cliente') {
            abort_unless($analysis->lot->shipment_id, 403);
        }

        return Storage::response($analysis->certificate_path);
    }

    /** Consulta histórica de cataciones. */
    public function history(Request $request)
    {
        $rows = SensoryAnalysis::with(['lot.producer', 'lot.variety'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('sample_number', 'like', "%$s%")->orWhere('profile', 'like', "%$s%")->orWhereHas('lot', fn ($l) => $l->where('code', 'like', "%$s%")->orWhereHas('producer', fn ($p) => $p->where('name', 'like', "%$s%")))))
            ->when($request->filled('min_score'), fn ($q) => $q->where('score', '>=', (float) $request->min_score))
            ->orderByDesc('cupped_at')->paginate(40)->withQueryString();

        return view('cuppings', compact('rows'));
    }
}
