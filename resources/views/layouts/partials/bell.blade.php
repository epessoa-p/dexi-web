{{--
    Campana de la barra superior: pendientes de la clínica + novedades de Dexi.
    El globo se pinta con el servidor; el contenido se pide al abrirla y el
    número se refresca cada 90 s (solo si la pestaña está a la vista).
--}}
@php $bellBadge = \App\Http\Controllers\NotificationController::summary()['badge']; @endphp
<div class="dropdown bell" id="bell"
     data-panel-url="{{ route('notifications.panel') }}" data-seen-url="{{ route('notifications.seen') }}" data-token="{{ csrf_token() }}">
    <button class="btn-icon position-relative" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside"
            aria-expanded="false" title="Notificaciones"
            aria-label="Notificaciones{{ $bellBadge ? ": {$bellBadge} ".($bellBadge === 1 ? 'pendiente' : 'pendientes') : '' }}">
        <i class="bi bi-bell fs-5"></i>
        <span class="bell-badge {{ $bellBadge ? '' : 'd-none' }}" data-bell-badge>{{ $bellBadge > 99 ? '99+' : $bellBadge }}</span>
    </button>
    <div class="dropdown-menu dropdown-menu-end shadow border-0 p-0 bell-menu" data-bell-panel>
        <div class="bell-loading"><span class="spinner-border spinner-border-sm"></span> Cargando…</div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bell = document.getElementById('bell');
    if (!bell) return;
    const panel = bell.querySelector('[data-bell-panel]');
    const badge = bell.querySelector('[data-bell-badge]');
    const button = bell.querySelector('[data-bs-toggle]');
    const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    const token = bell.dataset.token;

    const paint = (count) => {
        badge.textContent = count > 99 ? '99+' : count;
        badge.classList.toggle('d-none', !count);
        button.setAttribute('aria-label', 'Notificaciones' + (count ? `: ${count} ${count === 1 ? 'pendiente' : 'pendientes'}` : ''));
    };

    const load = (countOnly) => fetch(bell.dataset.panelUrl + (countOnly ? '?count_only=1' : ''), { headers })
        .then((r) => r.ok ? r.json() : Promise.reject(r))
        .then((data) => { paint(data.badge); if (data.html !== null) panel.innerHTML = data.html; return data; });

    // Al abrirla: se pinta lo que hay (las nuevas resaltadas) y luego se marcan como vistas.
    bell.addEventListener('show.bs.dropdown', () => {
        load(false)
            .then(() => fetch(bell.dataset.seenUrl, { method: 'POST', headers: { ...headers, 'X-CSRF-TOKEN': token } }))
            .then((r) => r.ok ? r.json() : null)
            .then((data) => { if (data) paint(data.badge); })
            .catch(() => { panel.innerHTML = '<div class="bell-empty">No se pudieron cargar las notificaciones. Intenta de nuevo.</div>'; });
    });
    setInterval(() => { if (!document.hidden && !panel.classList.contains('show')) load(true).catch(() => {}); }, 90000);
});
</script>
@endpush
