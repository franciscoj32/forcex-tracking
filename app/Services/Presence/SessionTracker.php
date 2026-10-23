<?php

namespace App\Services\Presence;

use App\Models\User;
use App\Models\UserLogin;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Historial de ingresos y "ultima actividad" (siempre activo).
 *
 * - Al entrar: se guarda el ingreso (IP, equipo, navegador). Si habia ingresos
 *   sin cerrar (se cerro el navegador), se les pone como salida su ultima
 *   actividad, marcada como estimada.
 * - Al salir: se cierra ese ingreso y la persona deja de figurar en linea.
 * - En cada pagina: la ultima actividad se escribe como mucho una vez por
 *   minuto, con una consulta directa (no toca updated_at ni dispara eventos).
 *
 * Si la migracion aun no corrio en el servidor, nada de esto rompe el ingreso.
 */
class SessionTracker
{
    public const SESSION_KEY = 'fx_login_id';

    public function login(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || ! $user->isInternal()) {
            return;
        }

        try {
            $now = now();
            $lastSeen = $user->ultimo_acceso_en;

            UserLogin::query()
                ->where('user_id', $user->id)
                ->whereNull('salida_en')
                ->update(['salida_en' => $lastSeen ?? $now, 'salida_estimada' => true]);

            $request = request();
            $login = UserLogin::create([
                'user_id' => $user->id,
                'ingreso_en' => $now,
                'ip' => $request->ip(),
            ] + UserLogin::describeAgent($request->userAgent()));

            DB::table('users')->where('id', $user->id)->update([
                'ultimo_ingreso_en' => $now,
                'ultimo_acceso_en' => $now,
                'desconectado_en' => null,
            ]);

            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $login->id);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function logout(Logout $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        try {
            $now = now();
            $request = request();
            $loginId = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

            UserLogin::query()
                ->where('user_id', $user->id)
                ->whereNull('salida_en')
                ->when($loginId, fn ($query) => $query->whereKey($loginId))
                ->update(['salida_en' => $now, 'salida_estimada' => false]);

            DB::table('users')->where('id', $user->id)->update(['desconectado_en' => $now]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** Ultima actividad: como mucho una escritura por minuto por usuario. */
    public function touch(User $user): void
    {
        $now = now();
        $stale = $user->ultimo_acceso_en === null
            || $user->ultimo_acceso_en->lt($now->copy()->subMinute())
            || ($user->desconectado_en !== null && $user->desconectado_en->gte($user->ultimo_acceso_en));

        if (! $stale) {
            return;
        }

        try {
            DB::table('users')->where('id', $user->id)->update(['ultimo_acceso_en' => $now]);
            $user->setRawAttributes(array_merge($user->getAttributes(), ['ultimo_acceso_en' => $now->toDateTimeString()]), true);
        } catch (Throwable) {
            // La columna aun no existe (migracion pendiente): se ignora.
        }
    }
}
