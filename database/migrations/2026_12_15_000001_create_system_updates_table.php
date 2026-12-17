<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «Novedades de Dexi» de la campana: anuncios de lo nuevo en el sistema, para
 * toda la plataforma. Los registra el superadmin o llegan por script SQL
 * (database/sql/novedades/*.sql, idempotentes por `slug`).
 *
 * users.updates_seen_at: hasta cuándo vio la persona las novedades (al abrir
 * la campana); lo publicado después cuenta como «sin leer».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_updates', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->string('icon', 40)->default('bi-stars');
            $table->string('module', 40)->nullable();          // solo clínicas cuyo plan tiene este módulo
            $table->timestamp('published_at')->nullable();     // null = borrador
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('published_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('updates_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('updates_seen_at');
        });
        Schema::dropIfExists('system_updates');
    }
};
