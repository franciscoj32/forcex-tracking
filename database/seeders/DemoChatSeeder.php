<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\ChatMessage;
use App\Models\User;
use App\Models\UserLogin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Datos de ejemplo de "En linea y chat" e historial de ingresos:
 * enciende el modulo, deja a varios usuarios de prueba "en linea", crea
 * ingresos de los ultimos dias y unas conversaciones.
 *
 * Uso: php artisan db:seed --class=DemoChatSeeder
 * Si ya hay mensajes, no los vuelve a crear.
 */
class DemoChatSeeder extends Seeder
{
    public function run(): void
    {
        AppSetting::current()->forceFill(['modulo_chat' => true])->save();
        AppSetting::flushCache();

        $users = User::query()->get()->keyBy('username');
        $me = $users->first(fn (User $user) => $user->isDeveloper()) ?? $users->first(fn (User $user) => $user->role === User::ROLE_ADMIN);
        $manager = $users->get('dilcia-estela') ?? $users->first(fn (User $user) => $user->role === User::ROLE_ADMIN);
        $team = collect(['juan_comercial', 'ana_comercial', 'maria_customer', 'diego_customer', 'carla_operaciones', 'luis_operaciones'])
            ->map(fn (string $username) => $users->get($username))->filter()->values();

        if (! $me || $team->isEmpty()) {
            $this->command?->warn('Faltan los usuarios de prueba (php artisan db:seed): no se crean datos de chat.');

            return;
        }

        // Historial de ingresos de los ultimos 6 dias para el equipo y la Gerente.
        if (! UserLogin::query()->exists()) {
            foreach ($team->concat([$manager])->filter()->unique('id')->values() as $index => $user) {
                foreach (range(6, 1) as $daysAgo) {
                    if (($daysAgo + $index) % 4 === 0) {
                        continue; // algun dia sin ingreso
                    }
                    $start = today()->subDays($daysAgo)->setTime(8 + ($index % 3), 10 + ($index * 7) % 50);
                    UserLogin::create([
                        'user_id' => $user->id,
                        'ingreso_en' => $start,
                        'salida_en' => $start->copy()->addHours(8)->addMinutes(($index * 13) % 60),
                        'salida_estimada' => $daysAgo % 3 === 0,
                        'ip' => '190.42.0.'.(10 + $index),
                        'dispositivo' => $index % 3 === 2 ? 'Celular' : 'PC',
                        'navegador' => $index % 3 === 2 ? 'Chrome · Android' : 'Chrome · Windows',
                    ]);
                }
            }
        }

        // En linea ahora: la mitad del equipo y la Gerente.
        $now = now();
        foreach ($team->take(4)->concat([$manager])->filter()->unique('id')->values() as $index => $user) {
            $start = $now->copy()->subMinutes(40 + $index * 25);
            $user->forceFill(['ultimo_ingreso_en' => $start, 'ultimo_acceso_en' => $now->copy()->subMinutes($index % 3), 'desconectado_en' => null])->save();
            UserLogin::create(['user_id' => $user->id, 'ingreso_en' => $start, 'ip' => '190.42.0.'.(50 + $index)] + UserLogin::describeAgent('Mozilla/5.0 (Windows NT 10.0) Chrome/130.0 Safari/537.36'));
        }
        // Desconectados: ultima actividad hace un rato.
        foreach ($team->slice(4) as $user) {
            $user->forceFill(['ultimo_ingreso_en' => $now->copy()->subHours(5), 'ultimo_acceso_en' => $now->copy()->subHours(2), 'desconectado_en' => $now->copy()->subHours(2)])->save();
        }

        if (ChatMessage::query()->exists()) {
            $this->command?->info('Ya hay mensajes: no se crean de nuevo. Modulo encendido.');

            return;
        }

        [$juan, $ana, $maria, $diego] = [$users->get('juan_comercial'), $users->get('ana_comercial'), $users->get('maria_customer'), $users->get('diego_customer')];

        // Conversaciones con quien entra (Desarrollo o Gerente): una con mensajes sin leer.
        // La Gerente de prueba no debe quedar en linea dos veces ni Desarrollo figurar como "equipo".
        $this->conversation($maria, $me, [
            [$maria, 'Hola, ¿me ayudas a revisar la pre-alerta de la RO de Andean?', 35, false],
            [$me, 'Claro, dame 5 minutos y la veo.', 33, true],
            [$maria, 'Gracias. El agente de aduana pide el BL corregido.', 6, false],
            [$maria, '¿Te lo reenvío por correo o lo subo a Documentos?', 5, false],
        ]);
        $this->conversation($juan, $me, [
            [$me, 'Juan, ¿ya enviaste la cotización a Andean Retail?', 60 * 26, true],
            [$juan, 'Sí, ayer en la tarde. Quedaron en responder hoy.', 60 * 25, true],
            [$juan, 'Ya aceptaron 👍 la marco como aceptada.', 20, false],
        ]);

        // Conversaciones entre el equipo (privadas: no se ven desde otra cuenta).
        if ($ana && $diego) {
            $this->conversation($ana, $diego, [
                [$ana, 'Diego, el cliente pregunta por la ETA de su carga.', 90, true],
                [$diego, 'Le escribo ahora por WhatsApp con el tracking.', 85, true],
            ]);
        }
        if ($juan && $manager && $manager->id !== $me->id) {
            $this->conversation($juan, $manager, [
                [$juan, 'Dilcia, ¿aprobaste el cliente nuevo que registré?', 15, false],
            ]);
        }

        $this->command?->info('Chat encendido. Mensajes: '.ChatMessage::count().' · Ingresos: '.UserLogin::count().'.');
    }

    /** @param array<int, array{0: User, 1: string, 2: int, 3: bool}> $lines [quien, texto, hace cuantos minutos, leido] */
    private function conversation(?User $a, ?User $b, array $lines): void
    {
        if (! $a || ! $b || $a->id === $b->id) {
            return;
        }

        foreach ($lines as [$from, $text, $minutesAgo, $read]) {
            $to = $from->id === $a->id ? $b : $a;
            $at = Carbon::now()->subMinutes($minutesAgo);

            $message = new ChatMessage(['remitente_id' => $from->id, 'destinatario_id' => $to->id, 'cuerpo' => $text]);
            $message->created_at = $at;
            $message->updated_at = $at;
            $message->leido_en = $read ? $at->copy()->addMinute() : null;
            $message->save();
        }
    }
}
