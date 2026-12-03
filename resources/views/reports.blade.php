@extends('layout')
@section('title', $title)
@section('content')
<div class="top"><h1>{{ $title }}</h1><div class="actions"><a class="btn" href="{{ route('reports', ['report' => $report, 'excel' => 1]) }}">Exportar a Excel</a><button class="alt" onclick="print()">Imprimir</button></div></div>
<div class="actions" style="margin-bottom:12px">
    @foreach (\App\Http\Controllers\ReportController::REPORTS as $key => [$name])
        @if (\App\Http\Controllers\ReportController::allowed(auth()->user(), $key))
            <a class="btn small {{ $key === $report ? '' : 'alt' }}" href="{{ route('reports', $key) }}">{{ $name }}</a>
        @endif
    @endforeach
</div>
<div class="tw"><table>
    <tr>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr>
    @forelse ($rows as $row)
        <tr>@foreach ($row as $v)<td @class(['n' => is_int($v) || is_float($v)])>{{ is_float($v) ? n($v, floor($v) == $v ? 0 : 2) : $v }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($headers) }}" class="muted">Sin datos.</td></tr>
    @endforelse
</table></div>
@endsection
