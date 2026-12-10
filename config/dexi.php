<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seguridad del inicio de sesión (App\Support\LoginGuard)
    |--------------------------------------------------------------------------
    |
    | account: fallos seguidos con un mismo correo antes de bloquear esa cuenta.
    | ip: fallos desde una misma conexión (con cualquier correo) antes de
    | bloquearla. Los fallos más viejos que window_minutes no suman; cada
    | bloqueo repetido en 24 h dura el doble, hasta max_lock_minutes.
    |
    */
    'login' => [
        'account' => ['max_attempts' => (int) env('DEXI_LOGIN_ACCOUNT_ATTEMPTS', 5), 'lock_minutes' => 15],
        'ip' => ['max_attempts' => (int) env('DEXI_LOGIN_IP_ATTEMPTS', 20), 'lock_minutes' => 15],
        'window_minutes' => 15,
        'max_lock_minutes' => 24 * 60,
    ],

];
