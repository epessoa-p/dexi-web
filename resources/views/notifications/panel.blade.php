{{-- Contenido del desplegable de la campana (NotificationController@panel). --}}
<div class="bell-head">
    <strong>Notificaciones</strong>
    @if($unread > 0)<span class="badge rounded-pill text-bg-primary">{{ $unread }} {{ $unread === 1 ? 'novedad' : 'novedades' }}</span>@endif
</div>

<div class="bell-body">
    @if(app(\App\Support\Tenancy::class)->company())
        <div class="bell-section">Requiere atención</div>
        @forelse($alerts as $alert)
            <a href="{{ $alert['url'] }}" class="bell-item">
                <span class="bell-icon text-bg-{{ $alert['tone'] }}"><i class="bi {{ $alert['icon'] }}"></i></span>
                <span class="bell-text">
                    <span class="bell-title">{{ $alert['title'] }}</span>
                    @if($alert['hint'])<span class="bell-hint">{{ $alert['hint'] }}</span>@endif
                </span>
                <span class="badge rounded-pill text-bg-{{ $alert['tone'] }}">{{ $alert['count'] }}</span>
            </a>
        @empty
            <div class="bell-ok"><i class="bi bi-check2-circle"></i> Nada pendiente por atender.</div>
        @endforelse
    @endif

    <div class="bell-section">Novedades de Dexi</div>
    @forelse($updates as $update)
        @php $isNew = $update->published_at->gt($seenSince); @endphp
        <a href="{{ route('notifications.index') }}#novedad-{{ $update->id }}" class="bell-item {{ $isNew ? 'is-unread' : '' }}">
            <span class="bell-icon bell-icon-brand"><i class="bi {{ $update->icon }}"></i></span>
            <span class="bell-text">
                <span class="bell-title">{{ $update->title }}</span>
                @if($update->body)<span class="bell-hint bell-clamp">{{ $update->body }}</span>@endif
                <span class="bell-time">{{ $update->published_at->diffForHumans() }}</span>
            </span>
            @if($isNew)<span class="bell-dot" title="Nueva"></span>@endif
        </a>
    @empty
        <div class="bell-empty"><i class="bi bi-stars"></i> Aquí verás lo nuevo que llegue a Dexi.</div>
    @endforelse
</div>

<a href="{{ route('notifications.index') }}" class="bell-foot">Ver todas las notificaciones</a>
