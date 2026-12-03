@extends('layout')
@section('title', $title)
@section('content')
<div class="top"><h1>{{ $title }}</h1>@if ($back) <a class="btn alt small" href="{{ $back }}">← Volver</a> @endif</div>
@if ($intro) <p class="lead">{{ $intro }}</p> @endif
<form method="post" action="{{ $action }}" class="card form-card" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    <div class="fields">
        @foreach ($fields as $f)
            @php
                $name = $f['name'];
                $type = $f['type'];
                $raw = $type === 'password' ? null : $model?->{$name};
                if ($raw instanceof \DateTimeInterface) { $raw = $raw->format($type === 'datetime-local' ? 'Y-m-d\TH:i' : 'Y-m-d'); }
                $value = $type === 'password' ? null : old($name, $raw);
            @endphp
            <div @class(['wide' => in_array($type, ['textarea', 'checks']), 'invalid' => $errors->has($name)])>
                @if ($type !== 'checkbox') <label for="{{ $name }}" @class(['req' => $f['required']])>{{ $f['label'] }}</label> @endif
                @if ($type === 'select')
                    <select name="{{ $name }}" id="{{ $name }}" @required($f['required']) @isset ($f['follows']) data-follows="{{ $f['follows'] }}" @endisset>
                        <option value="">— Seleccione —</option>
                        @foreach ($f['options'] as $k => $label)
                            <option value="{{ $k }}" @isset ($f['owners']) data-owner="{{ $f['owners'][$k] }}" @endisset @selected((string) $value === (string) $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                @elseif ($type === 'textarea')
                    <textarea name="{{ $name }}" id="{{ $name }}" rows="3">{{ $value }}</textarea>
                @elseif ($type === 'checkbox')
                    <label><input type="checkbox" name="{{ $name }}" value="1" @checked(old('_token') ? old($name) : $value)> {{ $f['label'] }}</label>
                @elseif ($type === 'checks')
                    <div class="actions checks">
                        @foreach ($f['options'] as $k => $label)
                            <label><input type="checkbox" name="{{ $name }}[]" value="{{ $k }}" @checked(in_array($k, (array) $value))> {{ $label }}</label>
                        @endforeach
                    </div>
                @elseif ($type === 'file')
                    <input type="file" name="{{ $name }}" id="{{ $name }}" accept=".pdf,image/*">
                @else
                    <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" value="{{ $value }}" @if ($type === 'number') step="any" inputmode="decimal" @endif @required($f['required'])>
                @endif
                @isset ($f['help']) <div class="help">{{ $f['help'] }}</div> @endisset
                @error($name) <div class="err">{{ $message }}</div> @enderror
            </div>
        @endforeach
    </div>
    <div class="form-actions">
        <button>Guardar</button> @if ($back) <a class="btn alt" href="{{ $back }}">Cancelar</a> @endif
        @if (collect($fields)->contains('required', true)) <span class="muted">* Campos obligatorios</span> @endif
    </div>
</form>
@endsection
