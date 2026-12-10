@extends('layouts.auth')

@section('title', 'Iniciar sesión - ' . \App\Support\Brand::appName())

@section('content')
<div class="auth-card">
    <div class="auth-header">
        <img src="{{ asset('images/logo.webp') }}" alt="{{ \App\Support\Brand::appName() }}" class="auth-logo">
        <h1 class="visually-hidden">{{ \App\Support\Brand::appName() }}</h1>
        <p>{{ \App\Support\Brand::tagline() }}</p>
    </div>

    @if($lock)
        {{-- Bloqueo por intentos fallidos: el botón queda desactivado hasta que termine. --}}
        <div class="alert alert-warning" id="loginLock" role="alert"
             data-seconds="{{ $lock['seconds'] }}" data-reason="{{ $lock['reason'] }}" data-email="{{ $lock['email'] }}">
            <i class="bi bi-shield-lock"></i>
            {{ $lock['reason'] === 'ip' ? 'Hubo demasiados intentos fallidos desde esta conexión.' : 'Por seguridad, esta cuenta quedó bloqueada por demasiados intentos fallidos.' }}
            <div class="mt-1">Podrás volver a intentar en <strong id="loginLockTime">{{ \App\Support\LoginGuard::wait($lock['seconds']) }}</strong>.</div>
            @if($lock['reason'] === 'account')
                <div class="small mt-1">Si fuiste tú y no recuerdas la contraseña, pide al administrador de la clínica que te la cambie y desbloquee tu cuenta.</div>
            @endif
        </div>
    @elseif($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle"></i>
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('login.store') }}" method="POST">
        @csrf

        <div class="form-group">
            <label for="email" class="form-label">Email</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror"
                       placeholder="correo@ejemplo.com" value="{{ old('email') }}" required>
            </div>
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Contraseña</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror"
                       placeholder="••••••••" required>
            </div>
        </div>

        <div class="remember-me">
            <input type="checkbox" id="remember" name="remember" value="1">
            <label for="remember" style="margin: 0; cursor: pointer;">Recuerda mi información</label>
        </div>

        <button type="submit" class="btn btn-login" id="loginButton" @disabled($lock)>
            <i class="bi bi-box-arrow-in-right"></i> Iniciar Sesión
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    // Cuenta regresiva del bloqueo. Con la cuenta bloqueada (no la conexión),
    // escribir otro correo vuelve a habilitar el botón: el servidor igual lo revisa.
    (() => {
        const box = document.getElementById('loginLock');
        if (!box) return;
        const button = document.getElementById('loginButton');
        const label = document.getElementById('loginLockTime');
        const email = document.getElementById('email');
        const reason = box.dataset.reason;
        const lockedEmail = (box.dataset.email || '').toLowerCase();
        const until = Date.now() + Number(box.dataset.seconds) * 1000;

        const format = (s) => s < 60 ? `${s} s` : `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')} min`;
        const applies = () => reason === 'ip' || email.value.trim().toLowerCase() === lockedEmail;

        const tick = () => {
            const left = Math.ceil((until - Date.now()) / 1000);
            if (left <= 0) {
                box.classList.replace('alert-warning', 'alert-success');
                box.innerHTML = '<i class="bi bi-unlock"></i> Ya puedes volver a intentar.';
                button.disabled = false;
                return;
            }
            label.textContent = format(left);
            button.disabled = applies();
            setTimeout(tick, 1000);
        };
        email.addEventListener('input', () => { button.disabled = applies() && Date.now() < until; });
        tick();
    })();
</script>
@endpush
