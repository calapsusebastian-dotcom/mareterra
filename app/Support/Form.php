<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Definición única de un campo: sirve para pintar el formulario y para validar. */
class Form
{
    public static function field(string $name, string $label, string $type = 'text', array|string $rules = 'nullable', array $extra = []): array
    {
        $rules = is_array($rules) ? $rules : explode('|', $rules);

        return ['name' => $name, 'label' => $label, 'type' => $type, 'rules' => $rules, 'required' => in_array('required', $rules)] + $extra;
    }

    public static function validate(Request $request, array $fields): array
    {
        $rules = $names = [];
        foreach ($fields as $f) {
            $r = $f['rules'];
            if ($f['type'] === 'select') { $r[] = 'in:'.implode(',', array_keys($f['options'])); }
            if ($f['type'] === 'number') { $r[] = 'numeric'; }
            if (in_array($f['type'], ['date', 'datetime-local'])) { $r[] = 'date'; }
            if ($f['type'] === 'checks') {
                $rules[$f['name'].'.*'] = ['in:'.implode(',', array_keys($f['options']))];
                $r[] = 'array';
            }
            if ($f['type'] === 'checkbox') { $r = ['boolean']; }
            if (in_array($f['type'], ['text', 'textarea', 'email']) && ! preg_grep('/^max:/', $r)) {
                $r[] = $f['type'] === 'textarea' ? 'max:5000' : 'max:255';
            }
            $rules[$f['name']] = $r;
            $names[$f['name']] = mb_strtolower($f['label']);
        }
        $data = $request->validate($rules, [], $names);
        foreach ($fields as $f) {
            if ($f['type'] === 'checkbox') { $data[$f['name']] = $request->boolean($f['name']); }
            if ($f['type'] === 'checks') { $data[$f['name']] = $data[$f['name']] ?? null; }
        }

        return $data;
    }

    public static function view(string $title, array $fields, $model, string $action, string $method = 'POST', string $back = '', ?string $intro = null)
    {
        return view('form', compact('title', 'fields', 'model', 'action', 'method', 'back', 'intro'));
    }
}
