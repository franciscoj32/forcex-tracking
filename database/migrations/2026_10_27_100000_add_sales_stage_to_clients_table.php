<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cartera comercial por etapas dentro de la misma ficha de cliente:
 *
 *   prospecto  <->  seguimiento  ->  cliente (definitivo)
 *
 * - Pasa a "cliente" cuando se acepta una de sus cotizaciones o se le emite una RO.
 * - comercial_id: el Comercial duenio de la cuenta (lo puede reasignar la Gerencia).
 * - Ya no hay aprobacion de la Gerencia: todas las fichas quedan aprobadas.
 *
 * Las fichas que ya existian pasan a "cliente" (el valor por defecto de la columna),
 * asi que no cambia nada para las RO. La tabla de embarques no cambia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('etapa', 20)->default('cliente')->index();
            $table->foreignId('comercial_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cliente_desde')->nullable();

            $table->index(['etapa', 'comercial_id']);
        });

        DB::table('clients')->update([
            'comercial_id' => DB::raw('registrado_por_id'),
            'cliente_desde' => DB::raw('created_at'),
            'estado_aprobacion' => 'aprobado',
        ]);
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['etapa', 'comercial_id']);
            $table->dropIndex(['etapa']);
            $table->dropConstrainedForeignId('comercial_id');
            $table->dropColumn(['etapa', 'cliente_desde']);
        });
    }
};
