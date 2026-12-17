<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Actividad para la ficha de la clínica (superadmin):
 *   - users.last_login_*: último inicio de sesión (UTC), desde dónde y por dónde (web / app).
 *   - company_user.last_seen_at: última vez que la persona usó ESA clínica
 *     (se actualiza como mucho cada 5 minutos; hora local de la clínica).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->string('last_login_via', 10)->nullable();
        });

        Schema::table('company_user', function (Blueprint $table) {
            $table->timestamp('last_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('company_user', function (Blueprint $table) {
            $table->dropColumn('last_seen_at');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['last_login_at', 'last_login_ip', 'last_login_via']);
        });
    }
};
