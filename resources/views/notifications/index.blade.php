@extends('layouts.app')

@section('title', 'Notificaciones')

@section('page')
<div class="container-fluid" style="max-width: 900px;">
    <div class="page-header"><div>
        <h1><i class="bi bi-bell"></i> Notificaciones</h1>
        <p class="page-subtitle">Lo pendiente en la clínica se actualiza solo y desaparece al resolverlo. Abajo, lo nuevo en Dexi.</p>
    </div></div>

    @if(app(\App\Support\Tenancy::class)->company())
        <h2 class="h6 text-uppercase text-muted fw-bold mb-2">Requiere atención</h2>
        <div class="card mb-4">
            <div class="list-group list-group-flush">
                @forelse($alerts as $alert)
                    <a href="{{ $alert['url'] }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
                        <span class="bell-icon text-bg-{{ $alert['tone'] }}"><i class="bi {{ $alert['icon'] }}"></i></span>
                        <span class="flex-grow-1">
                            <span class="fw-semibold d-block">{{ $alert['title'] }}</span>
                            @if($alert['hint'])<small class="text-muted">{{ $alert['hint'] }}</small>@endif
                        </span>
                        <span class="badge rounded-pill text-bg-{{ $alert['tone'] }}">{{ $alert['count'] }}</span>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>
                @empty
                    <div class="list-group-item py-3 text-muted"><i class="bi bi-check2-circle text-success"></i> Nada pendiente por atender.</div>
                @endforelse
            </div>
        </div>
    @endif

    <h2 class="h6 text-uppercase text-muted fw-bold mb-2">Novedades de Dexi</h2>
    @forelse($updates as $update)
        <div class="card mb-3 {{ $update->published_at->gt($seenSince) ? 'border-primary' : '' }}" id="novedad-{{ $update->id }}">
            <div class="card-body d-flex gap-3">
                <span class="bell-icon bell-icon-brand flex-shrink-0"><i class="bi {{ $update->icon }}"></i></span>
                <div class="min-w-0">
                    <h3 class="h6 mb-1">
                        {{ $update->title }}
                        @if($update->published_at->gt($seenSince))<span class="badge text-bg-primary ms-1">Nueva</span>@endif
                    </h3>
                    @if($update->body)<div class="text-body-secondary" style="white-space: pre-line">{{ $update->body }}</div>@endif
                    <small class="text-muted d-block mt-2">{{ $update->published_at->format('d/m/Y') }} · {{ $update->published_at->diffForHumans() }}</small>
                </div>
            </div>
        </div>
    @empty
        <div class="card"><div class="card-body text-muted"><i class="bi bi-stars"></i> Todavía no hay novedades.</div></div>
    @endforelse

    {{ $updates->links() }}
</div>
@endsection
