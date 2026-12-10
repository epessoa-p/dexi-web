@extends('layouts.app')

@section('title', 'Bloqueos de acceso')

@section('page')
<div class="container-fluid" style="max-width: 1100px;">
    <div class="page-header"><div>
        <h1><i class="bi bi-shield-lock"></i> Bloqueos de acceso</h1>
        <p class="page-subtitle">
            Tras {{ config('dexi.login.account.max_attempts') }} intentos fallidos se bloquea la cuenta, y tras
            {{ config('dexi.login.ip.max_attempts') }} desde una misma conexión, la conexión. Cada bloqueo repetido dura el doble.
        </p>
    </div></div>

    <h2 class="h6 text-uppercase text-muted fw-bold mb-2">Bloqueados ahora</h2>
    <div class="card border-0 shadow-sm mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Qué</th>
                        <th>Hasta</th>
                        <th class="text-center">Veces bloqueado (24 h)</th>
                        <th>Última IP</th>
                        <th class="text-end pe-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($active as $lock)
                        <tr>
                            <td class="ps-3">
                                <span class="badge {{ $lock->type === 'ip' ? 'bg-dark' : 'bg-danger' }}">{{ $lock->type === 'ip' ? 'Conexión' : 'Cuenta' }}</span>
                                <span class="fw-semibold ms-1">{{ $lock->key }}</span>
                            </td>
                            <td>
                                {{ $lock->locked_until->format('d/m/Y H:i') }}
                                <small class="text-muted d-block">faltan {{ \App\Support\LoginGuard::wait((int) now()->diffInSeconds($lock->locked_until, true)) }}</small>
                            </td>
                            <td class="text-center">{{ $lock->lockouts }}</td>
                            <td><small class="text-muted">{{ $lock->last_ip ?? '-' }}</small></td>
                            <td class="text-end pe-3">
                                <form action="{{ route('login-locks.destroy', $lock) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-warning"><i class="bi bi-unlock"></i> Desbloquear</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted"><i class="bi bi-check2-circle text-success"></i> No hay nada bloqueado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <h2 class="h6 text-uppercase text-muted fw-bold mb-2">Intentos fallidos en las últimas 24 h</h2>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Qué</th>
                        <th class="text-center">Fallos seguidos</th>
                        <th>Último intento</th>
                        <th>Última IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recent as $lock)
                        <tr>
                            <td class="ps-3">
                                <span class="badge text-bg-light border">{{ $lock->type === 'ip' ? 'Conexión' : 'Cuenta' }}</span>
                                <span class="ms-1">{{ $lock->key }}</span>
                            </td>
                            <td class="text-center">{{ $lock->failures }}</td>
                            <td>{{ $lock->last_failed_at?->diffForHumans() }}</td>
                            <td><small class="text-muted">{{ $lock->last_ip ?? '-' }}</small></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-4 text-muted">Sin intentos fallidos recientes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
