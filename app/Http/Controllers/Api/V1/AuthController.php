<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Support\ApiError;
use App\Support\LoginGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Sesión de clientes API (app móvil, SPA) con tokens de Sanctum, y `GET /me`
 * (ARQUITECTURA §11): con él el cliente arma su menú; el servidor igual
 * revalida cada petición.
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'required|string|max:100',
        ], [], ['device_name' => 'dispositivo']);

        $ip = (string) $request->ip();

        // Bloqueado: se rechaza sin revisar la contraseña, ni aunque sea la correcta.
        if ($lock = LoginGuard::lockFor($data['email'], $ip)) {
            return $this->locked($lock);
        }

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $result = LoginGuard::failed($data['email'], $ip);
            if ($result['lock']) {
                return $this->locked($result['lock']);
            }
            $left = $result['attempts_left'];

            throw ValidationException::withMessages(['email' => 'El correo o la contraseña no son correctos.'
                .($left > 0 && $left <= 2 ? ' Te '.($left === 1 ? 'queda 1 intento' : "quedan {$left} intentos").' antes de que la cuenta se bloquee por seguridad.' : '')]);
        }

        LoginGuard::succeeded($data['email']);

        if (! $user->active) {
            throw ValidationException::withMessages(['email' => 'Tu usuario está desactivado. Habla con el administrador de tu clínica.']);
        }

        \App\Support\Activity::login($user, $ip, 'app');

        $token = $user->createToken($data['device_name'])->plainTextToken;

        return response()->json(['token' => $token, 'token_type' => 'Bearer'] + $this->profile($user, null));
    }

    /** 429 con lo que la app necesita para desactivar el botón: cuántos segundos faltan. */
    private function locked(array $lock): JsonResponse
    {
        return ApiError::make(429, 'login_locked', LoginGuard::message($lock), [
            'retry_after' => $lock['seconds'],
            'reason' => $lock['reason'],
        ])->header('Retry-After', (string) $lock['seconds']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    /** Cambiar la contraseña: pide la actual y cierra las demás sesiones (este teléfono sigue dentro). */
    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed', 'different:current_password'],
        ], [
            'password.confirmed' => 'La confirmación no coincide con la contraseña nueva.',
            'password.different' => 'La contraseña nueva tiene que ser distinta de la actual.',
        ], ['current_password' => 'contraseña actual', 'password' => 'contraseña nueva']);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'La contraseña actual no es correcta.']);
        }

        $user->update(['password' => $data['password']]);   // el cast «hashed» del modelo la cifra
        $current = $user->currentAccessToken()?->id;
        $user->tokens()->when($current, fn ($q) => $q->where('id', '!=', $current))->delete();

        return response()->json(['message' => 'Contraseña cambiada. Se cerraron las sesiones en otros dispositivos.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->profile($request->user(), $request->attributes->get('tenant_company')));
    }

    /** @return array<string, mixed> */
    protected function profile(User $user, ?Company $company): array
    {
        $companies = $user->is_super_admin
            ? Company::where('active', true)->orderBy('name')->get()
            : $user->activeCompanies()->orderBy('name')->get();

        $subscription = $company?->subscription;

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'is_super_admin' => (bool) $user->is_super_admin,
            'company' => $company ? [
                'id' => $company->id,
                'name' => $company->displayName(),
                'currency' => settings()->get('regional.currency', null, $company->id),
                'currency_symbol' => settings()->get('regional.currency_symbol', null, $company->id),
                'timezone' => settings()->get('regional.timezone', null, $company->id),
                // Desfase de la clínica respecto de UTC, en minutos: la app muestra la hora de la clínica, no la del teléfono.
                'utc_offset' => (int) round(now(settings()->get('regional.timezone', 'America/La_Paz', $company->id) ?: 'America/La_Paz')->utcOffset()),
                'phone' => $company->phone,
                'address' => $company->address,
                'logo_url' => $company->logoUrl(),
            ] : null,
            'companies' => $companies->map(fn (Company $c) => ['id' => $c->id, 'name' => $c->name])->values(),
            'permissions' => $company ? array_values($company->getPermissionsForUser($user)) : [],
            'plan' => $company ? [
                'name' => $subscription?->plan?->name,
                'features' => array_values($company->effectiveFeatures()),
            ] : null,
            'subscription' => $subscription ? [
                'status' => match (true) {
                    $subscription->isBlocked() => 'blocked',
                    $subscription->onTrial() => 'trial',
                    $subscription->isCurrent() => 'active',
                    $subscription->inGrace() => 'grace',
                    default => 'inactive',
                },
                'label' => $subscription->statusLabel(),
                'ends_at' => $subscription->periodEnd()?->toIso8601String(),
                'allows_write' => $subscription->allowsWrite(),
            ] : null,
        ];
    }
}
