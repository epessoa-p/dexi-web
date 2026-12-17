@extends('layouts.app')

@section('title', $company->name)

@section('page')
<div class="page-header">
    <h1 class="mb-0"><i class="bi bi-hospital"></i> {{ $company->name }}</h1>
    <div class="d-flex gap-2">
        @if($company->active)
            <form action="{{ route('set-company', $company->id) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Entrar a esta clínica</button>
            </form>
        @endif
        <a href="{{ route('data-generator.index', ['company' => $company->id]) }}" class="btn btn-outline-primary"><i class="bi bi-database-add"></i> Generar datos</a>
        <a href="{{ route('companies.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

@php
    $ago = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d) : null;
    $seenAt = $ago($lastSeen?->pivot->last_seen_at);
    $loginAt = $lastLogin ? \App\Support\Activity::loginTime($lastLogin) : null;
    $latest = $records['latest'];
    $idle = $seenAt ? (int) $seenAt->diffInDays(now(), true) : null;
@endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="activity-tile">
            <span class="activity-icon" style="--tone:#0e9f9a"><i class="bi bi-person-check"></i></span>
            <div class="min-w-0">
                <div class="activity-label">Última sesión</div>
                @if($seenAt)
                    <div class="activity-value">{{ $seenAt->diffForHumans() }}</div>
                    <div class="activity-hint text-truncate">{{ $lastSeen->name }} · {{ $seenAt->format('d/m/Y H:i') }}</div>
                @else
                    <div class="activity-value text-muted">Sin registro</div>
                    <div class="activity-hint">Nadie la usó desde que se mide</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="activity-tile">
            <span class="activity-icon" style="--tone:#2563eb"><i class="bi bi-box-arrow-in-right"></i></span>
            <div class="min-w-0">
                <div class="activity-label">Último inicio de sesión</div>
                @if($loginAt)
                    <div class="activity-value">{{ $loginAt->diffForHumans() }}</div>
                    <div class="activity-hint text-truncate">{{ $lastLogin->name }} · {{ $lastLogin->last_login_via === 'app' ? 'app móvil' : 'web' }}@if($lastLogin->last_login_ip) · {{ $lastLogin->last_login_ip }}@endif</div>
                @else
                    <div class="activity-value text-muted">Sin registro</div>
                    <div class="activity-hint">Se mide desde esta versión</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="activity-tile">
            <span class="activity-icon" style="--tone:#ea580c"><i class="bi {{ $latest['icon'] ?? 'bi-journal-plus' }}"></i></span>
            <div class="min-w-0">
                <div class="activity-label">Último registro</div>
                @if($latest)
                    <div class="activity-value">{{ $latest['last']->diffForHumans() }}</div>
                    <div class="activity-hint text-truncate">{{ $latest['label'] }} · {{ $latest['last']->format('d/m/Y H:i') }}</div>
                @else
                    <div class="activity-value text-muted">Ninguno</div>
                    <div class="activity-hint">Todavía no registró nada</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="activity-tile">
            <span class="activity-icon" style="--tone:#7c3aed"><i class="bi bi-people"></i></span>
            <div class="min-w-0">
                <div class="activity-label">Usuarios</div>
                <div class="activity-value">{{ $seenThisWeek }} de {{ $activeMembers }} activos</div>
                <div class="activity-hint">entraron en los últimos 7 días</div>
            </div>
        </div>
    </div>
</div>

@if($company->active && $idle !== null && $idle >= 14)
    <div class="app-banner alert-warning" role="status">
        <i class="bi bi-moon"></i>
        <div>Nadie usa esta clínica hace <strong>{{ $idle }} días</strong>. Puede ser buen momento para llamarlos.</div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Información</h6>
                <p class="mb-1"><strong>RUC / NIT:</strong> {{ $company->ruc ?? '-' }}</p>
                <p class="mb-1"><strong>Email:</strong> {{ $company->email ?? '-' }}</p>
                <p class="mb-1"><strong>Teléfono:</strong> {{ $company->phone ?? '-' }}</p>
                <p class="mb-1"><strong>Dirección:</strong> {{ $company->address ?? '-' }}</p>
                <p class="mb-1"><strong>Cliente desde:</strong> {{ $company->created_at?->format('d/m/Y') ?? '-' }}@if($company->created_at) <span class="text-muted">({{ $company->created_at->diffForHumans(null, true) }})</span>@endif</p>
                <p class="mb-1"><strong>Zona horaria:</strong> {{ $timezone }}</p>
                <p class="mb-0">
                    <strong>Estado:</strong>
                    <span class="badge {{ $company->active ? 'bg-success' : 'bg-danger' }}">{{ $company->active ? 'Activa' : 'Inactiva' }}</span>
                </p>

                <hr>
                <div class="d-flex gap-2">
                    <a href="{{ route('companies.edit', $company) }}" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i> Editar</a>
                    <form action="{{ route('companies.destroy', $company) }}" method="POST" onsubmit="return confirm('¿Eliminar esta clínica?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h6 class="fw-bold mb-0">Suscripción</h6>
                    @if($subscription)
                        <span class="badge bg-{{ $subscription->statusColor() }}">{{ $subscription->statusLabel() }}</span>
                    @endif
                </div>

                @if($subscription)
                    @php $daysLeft = $subscription->daysRemaining(); @endphp
                    <p class="mb-1"><strong>Plan:</strong> {{ $subscription->plan?->name }}</p>
                    <p class="mb-1"><strong>Precio:</strong> {{ $subscription->currency }} {{ number_format($subscription->price, 2) }} / {{ $subscription->plan?->periodLabel() }}</p>
                    <p class="mb-1">
                        <strong>{{ $subscription->status === 'trial' ? 'Prueba hasta' : 'Vence' }}:</strong> {{ $subscription->periodEnd()?->format('d/m/Y') ?? 'Sin vencimiento' }}
                        @if($daysLeft !== null)<span class="text-muted">({{ $daysLeft }} {{ Str::plural('día', $daysLeft) }})</span>@endif
                    </p>
                    <p class="mb-1"><strong>Gracia (solo lectura):</strong> {{ $subscription->grace_days }} {{ Str::plural('día', $subscription->grace_days) }}</p>
                    <p class="mb-1">
                        <strong>Módulos:</strong>
                        @forelse($company->effectiveFeatures() as $feature)
                            <span class="badge bg-light text-dark border">{{ \App\Models\Plan::moduleLabel($feature) }}</span>
                        @empty
                            <span class="text-muted">ninguno</span>
                        @endforelse
                        @if($subscription->features_override !== null)<span class="badge bg-warning text-dark">personalizados</span>@endif
                    </p>

                    <hr>
                    <div class="mb-3">
                        @foreach($usage as $item)
                            <div class="d-flex justify-content-between small text-muted">
                                <span>{{ $item['label'] }} @if($item['overridden'])<span class="badge bg-warning text-dark">personalizado</span>@endif</span>
                                <span>{{ $item['used'] }} / {{ $item['limit'] ?? '∞' }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex gap-2">
                        <a href="{{ route('subscriptions.show', $subscription) }}" class="btn btn-sm btn-outline-primary">Gestionar suscripción</a>
                        <a href="{{ route('subscriptions.edit', $subscription) }}" class="btn btn-sm btn-outline-secondary" title="Plan, fechas, cupos y módulos de esta clínica"><i class="bi bi-sliders"></i> Plan y cupos</a>
                        <form action="{{ route('subscriptions.renew', $subscription) }}" method="POST">
                            @csrf
                            <button class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-clockwise"></i> Renovar</button>
                        </form>
                    </div>
                @else
                    <p class="text-muted">Esta clínica no tiene ninguna suscripción asignada.</p>
                    <a href="{{ route('subscriptions.create', ['company_id' => $company->id]) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg"></i> Asignar suscripción
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Uso por módulo</h6>
                    <small class="text-muted">Lo que la clínica registró, del más reciente al más antiguo</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 table-stack">
                        <thead class="table-light">
                            <tr><th class="ps-3">Registro</th><th class="text-end">Total</th><th class="text-end">Últimos 30 días</th><th class="pe-3">Último</th></tr>
                        </thead>
                        <tbody>
                            @foreach(collect($records['modules'])->sortByDesc(fn ($m) => $m['last']?->timestamp ?? 0) as $module)
                                <tr class="{{ $module['total'] ? '' : 'text-muted' }}">
                                    <td class="ps-3 stack-full"><i class="bi {{ $module['icon'] }} me-1"></i> {{ $module['label'] }}</td>
                                    <td class="text-end tabular" data-label="Total">{{ number_format($module['total']) }}</td>
                                    <td class="text-end tabular" data-label="Últimos 30 días">{{ number_format($module['recent']) }}</td>
                                    <td class="pe-3 small" data-label="Último">
                                        @if($module['last'])
                                            {{ $module['last']->format('d/m/Y H:i') }} <span class="text-muted">· {{ $module['last']->diffForHumans() }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="p-3 border-bottom"><h6 class="fw-bold mb-0">Usuarios de la clínica</h6></div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Nombre</th>
                                <th>Email</th>
                                <th>Rol</th>
                                <th>Último acceso a la clínica</th>
                                <th>Último inicio de sesión</th>
                                <th class="pe-3">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                                <tr>
                                    <td class="ps-3">{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>{{ $roles[$user->pivot->role_id] ?? '-' }}</td>
                                    <td class="small">
                                        @if($user->pivot->last_seen_at)
                                            @php $seen = \Illuminate\Support\Carbon::parse($user->pivot->last_seen_at); @endphp
                                            {{ $seen->diffForHumans() }} <div class="text-muted">{{ $seen->format('d/m/Y H:i') }}</div>
                                        @else
                                            <span class="text-muted">Nunca</span>
                                        @endif
                                    </td>
                                    <td class="small">
                                        @if($login = \App\Support\Activity::loginTime($user))
                                            {{ $login->diffForHumans() }}
                                            <div class="text-muted">{{ $user->last_login_via === 'app' ? 'App móvil' : 'Web' }}@if($user->last_login_ip) · {{ $user->last_login_ip }}@endif</div>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="pe-3">
                                        @if($user->pivot->active && $user->active)
                                            <span class="badge bg-success-subtle text-success-emphasis">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No hay usuarios en esta clínica.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">{{ $users->links() }}</div>
        </div>
    </div>
</div>
@endsection
