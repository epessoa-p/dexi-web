<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Intentos fallidos y bloqueos del inicio de sesión, por cuenta (correo) y por
 * conexión (IP). Es de toda la plataforma: no pertenece a una clínica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_locks', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);              // account | ip
            $table->string('key', 191);              // correo en minúsculas o IP
            $table->unsignedInteger('failures')->default(0);
            $table->unsignedInteger('lockouts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_failed_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamps();

            $table->unique(['type', 'key']);
            $table->index('locked_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_locks');
    }
};
