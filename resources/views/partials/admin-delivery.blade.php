{{-- Acciones del administrador sobre un ingreso, en cualquier estado --}}
<div class="actions">
    <a class="btn alt small" href="{{ route('deliveries.edit', $d) }}">Editar</a>
    @if ($d->status !== 'anulada')
        <details><summary>Anular</summary>
            <form method="post" action="{{ route('deliveries.annul', $d) }}" class="inline" onsubmit="return confirm('¿Anular este ingreso? También se anulan las compras y ventas de su lote.')">@csrf @method('PUT')<input name="reason" placeholder="Motivo" aria-label="Motivo de la anulación" required maxlength="255"><button class="danger small">Anular ingreso</button></form>
        </details>
    @endif
</div>