<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Conexiones del equipo y chat interno.
 *
 * - users: ultimo ingreso, ultima actividad (como mucho una escritura por
 *   minuto) y cierre de sesion. "En linea" = actividad en los ultimos 5 min
 *   y sin haber cerrado sesion despues.
 * - user_logins: historial de ingresos (siempre activo, se guarda 30 dias).
 * - chat_messages: chat interno uno a uno (modulo opcional "En linea y chat",
 *   app_settings.modulo_chat). Se guarda 90 dias.
 * La tabla de embarques no cambia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->boolean('modulo_chat')->default(false);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('ultimo_ingreso_en')->nullable();
            $table->timestamp('ultimo_acceso_en')->nullable()->index();
            $table->timestamp('desconectado_en')->nullable();
        });

        Schema::create('user_logins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('ingreso_en');
            $table->timestamp('salida_en')->nullable();
            // La salida no se registro (se cerro el navegador): se estima con la ultima actividad.
            $table->boolean('salida_estimada')->default(false);
            $table->string('ip', 45)->nullable();
            $table->string('dispositivo', 20)->nullable();
            $table->string('navegador', 60)->nullable();

            $table->index(['user_id', 'ingreso_en']);
            $table->index('ingreso_en');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('remitente_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('destinatario_id')->constrained('users')->cascadeOnDelete();
            $table->text('cuerpo');
            $table->timestamp('leido_en')->nullable();
            $table->timestamps();

            $table->index(['destinatario_id', 'leido_en']);
            $table->index(['remitente_id', 'destinatario_id', 'id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('user_logins');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['ultimo_acceso_en']);
            $table->dropColumn(['ultimo_ingreso_en', 'ultimo_acceso_en', 'desconectado_en']);
        });

        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn('modulo_chat');
        });
    }
};
