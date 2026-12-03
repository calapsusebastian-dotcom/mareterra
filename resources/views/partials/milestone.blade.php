@php
    [$text, $class] = $m->state();
    $d = today()->diffInDays($m->planned_date, false);
    $chip = str_contains($m->responsible, '+') ? 'b' : ($m->responsible === 'MTC' ? 'm' : 'c');
@endphp
<li class="ms {{ $class ?: 'pending' }}">
    <span class="ms-dot" aria-hidden="true">{{ $m->done_at ? '✓' : $m->number }}</span>
    <div class="ms-main"><strong>{{ $m->name }}</strong><span class="resp {{ $chip }}">{{ $m->responsible }}</span></div>
    <div class="ms-dates"><span>{{ $m->planned_date->format('d/m/Y') }}</span>
        <small>{{ $m->done_at ? 'Cumplido el '.$m->done_at->format('d/m/Y') : ($d < 0 ? 'hace '.abs($d).' días' : ($d === 0 ? 'es hoy' : 'en '.$d.' días')) }}</small></div>
    <span class="tag {{ $class }}">{{ $text }}</span>
    @can('sales')
        <div class="ms-actions">
            <form method="post" action="{{ route('shipments.milestone', $m) }}">@csrf @method('PUT')
                <input type="hidden" name="planned_date" value="{{ $m->planned_date->format('Y-m-d') }}">
                @if ($who)<input type="hidden" name="responsable" value="{{ $who }}">@endif
                @if ($m->done_at) <button class="alt small">Deshacer</button>
                @else <input type="hidden" name="done_at" value="{{ today()->format('Y-m-d') }}"><button class="small">Cumplido hoy</button> @endif
            </form>
            <details class="ms-edit"><summary>Fechas</summary>
                <form method="post" action="{{ route('shipments.milestone', $m) }}" class="ms-form">@csrf @method('PUT')@if ($who)<input type="hidden" name="responsable" value="{{ $who }}">@endif
                    <label>Estimada<input type="date" name="planned_date" value="{{ $m->planned_date->format('Y-m-d') }}" required></label>
                    <label>Cumplido el<input type="date" name="done_at" value="{{ $m->done_at?->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}"></label>
                    <button class="small">Guardar</button>
                </form>
            </details>
        </div>
    @endcan
</li>
