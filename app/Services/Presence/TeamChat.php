<?php

namespace App\Services\Presence;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * "En linea" y chat interno.
 *
 * Quien ve a quien en linea:
 * - La Gerencia ve a todo el equipo.
 * - Los demas se ven entre ellos, pero no ven a la Gerencia.
 * - La cuenta de Desarrollo no la ve nadie (ella ve a todos).
 *
 * A quien se le puede escribir: a cualquiera del equipo activo, incluida la
 * Gerencia (aunque no se vea si esta conectada). A la cuenta de Desarrollo
 * solo se le responde si ella escribio primero. Los chats son privados.
 */
class TeamChat
{
    /** Personas cuya conexion puede ver el usuario (sin incluirlo). */
    public function visibleQuery(User $viewer): Builder
    {
        return User::query()
            ->where('estado', User::ESTADO_ACTIVO)
            ->where('id', '!=', $viewer->id)
            ->where(fn (Builder $roles) => $roles
                ->whereIn('role', $this->visibleRoles($viewer)));
    }

    /** @return array<int, string> */
    private function visibleRoles(User $viewer): array
    {
        $roles = User::INTERNAL_ROLES;

        if (! $viewer->isAdmin()) {
            $roles = array_values(array_diff($roles, [User::ROLE_ADMIN]));
        }

        if ($viewer->isDeveloper()) {
            $roles[] = User::ROLE_DEVELOPER;
        }

        return $roles;
    }

    public function canSeePresenceOf(User $viewer, User $other): bool
    {
        return in_array($other->role, $this->visibleRoles($viewer), true);
    }

    /** @return Collection<int, User> */
    public function onlineFor(User $viewer): Collection
    {
        return $this->visibleQuery($viewer)->online()->orderBy('name')
            ->get(['id', 'name', 'role', 'ultimo_acceso_en', 'ultimo_ingreso_en', 'desconectado_en']);
    }

    public function onlineCount(User $viewer): int
    {
        return $this->visibleQuery($viewer)->online()->count();
    }

    /** Equipo al que se le puede escribir (para "Nuevo mensaje"). */
    public function contactsFor(User $viewer): Collection
    {
        return User::query()
            ->where('estado', User::ESTADO_ACTIVO)
            ->where('id', '!=', $viewer->id)
            ->whereIn('role', User::INTERNAL_ROLES)
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'ultimo_acceso_en', 'ultimo_ingreso_en', 'desconectado_en']);
    }

    public function canMessage(User $from, User $to): bool
    {
        if ($from->id === $to->id || ! $to->isActive() || ! $to->isInternal() || ! $from->isInternal()) {
            return false;
        }

        // A Desarrollo solo se le responde si escribio primero.
        if ($to->isDeveloper() && ! $from->isDeveloper()) {
            return ChatMessage::query()->where('remitente_id', $to->id)->where('destinatario_id', $from->id)->exists();
        }

        return true;
    }

    public function unreadCount(User $user): int
    {
        return ChatMessage::query()->where('destinatario_id', $user->id)->whereNull('leido_en')->count();
    }

    /**
     * Conversaciones del usuario: la ultima linea y cuantos sin leer, de la mas reciente a la mas antigua.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function conversationsFor(User $viewer): Collection
    {
        $recent = ChatMessage::query()->involving($viewer->id)->latest('id')->take(400)
            ->get(['id', 'remitente_id', 'destinatario_id', 'cuerpo', 'leido_en', 'created_at']);

        $partnerOf = fn (ChatMessage $message) => (int) $message->remitente_id === (int) $viewer->id ? (int) $message->destinatario_id : (int) $message->remitente_id;
        $lastByPartner = $recent->unique($partnerOf);
        $partnerIds = $lastByPartner->map($partnerOf)->values();

        $partners = User::query()->whereIn('id', $partnerIds)->get(['id', 'name', 'role', 'estado', 'ultimo_acceso_en', 'ultimo_ingreso_en', 'desconectado_en'])->keyBy('id');
        $unread = ChatMessage::query()->where('destinatario_id', $viewer->id)->whereNull('leido_en')
            ->selectRaw('remitente_id, COUNT(*) as total')->groupBy('remitente_id')->pluck('total', 'remitente_id');

        return $lastByPartner->map(function (ChatMessage $message) use ($viewer, $partners, $unread, $partnerOf) {
            $partnerId = $partnerOf($message);
            $partner = $partners->get($partnerId);

            return $partner ? [
                'user' => $this->presentUser($viewer, $partner),
                'last' => Str::limit($message->cuerpo, 70),
                'mine' => (int) $message->remitente_id === (int) $viewer->id,
                'time' => $this->shortTime($message->created_at),
                'unread' => (int) ($unread[$partnerId] ?? 0),
            ] : null;
        })->filter()->values();
    }

    /** Ultimos mensajes entre dos personas (o los nuevos despues de un id). Marca como leidos los recibidos. */
    public function messagesBetween(User $viewer, User $partner, ?int $afterId = null, int $limit = 60): array
    {
        $messages = ChatMessage::query()->between($viewer->id, $partner->id)
            ->when($afterId, fn ($query) => $query->where('id', '>', $afterId))
            ->latest('id')->take($limit)->get()->reverse()->values();

        ChatMessage::query()->where('remitente_id', $partner->id)->where('destinatario_id', $viewer->id)
            ->whereNull('leido_en')->update(['leido_en' => now()]);

        $lastReadMine = ChatMessage::query()->where('remitente_id', $viewer->id)->where('destinatario_id', $partner->id)
            ->whereNotNull('leido_en')->max('id');

        return [
            'partner' => $this->presentUser($viewer, $partner),
            'messages' => $messages->map(fn (ChatMessage $message) => $this->presentMessage($viewer, $message))->all(),
            'visto_hasta' => $lastReadMine ? (int) $lastReadMine : null,
            'puede_escribir' => $this->canMessage($viewer, $partner),
        ];
    }

    public function send(User $from, User $to, string $text): ChatMessage
    {
        return ChatMessage::create([
            'remitente_id' => $from->id,
            'destinatario_id' => $to->id,
            'cuerpo' => $text,
        ]);
    }

    /** Mensajes sin leer recibidos despues de una fecha (para el aviso de la esquina). */
    public function newUnreadSince(User $viewer, ?\DateTimeInterface $since, int $limit = 3): array
    {
        return ChatMessage::query()->where('destinatario_id', $viewer->id)->whereNull('leido_en')
            ->when($since, fn ($query) => $query->where('created_at', '>', $since))
            ->with('sender:id,name')
            ->latest('id')->take($limit)->get()->reverse()->values()
            ->map(fn (ChatMessage $message) => [
                'id' => 'chat-'.$message->id,
                'tipo' => 'mensaje',
                'titulo' => 'Mensaje de '.($message->sender?->name ?? 'un compañero'),
                'texto' => Str::limit($message->cuerpo, 90),
                'chat_user' => $message->remitente_id,
                'creado' => $message->created_at?->toIso8601String(),
            ])->all();
    }

    public function presentUser(User $viewer, User $user): array
    {
        $visible = $this->canSeePresenceOf($viewer, $user);
        $online = $visible && $user->isOnline();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'first' => $user->firstName(),
            'initials' => $user->initials(),
            'role' => User::roleLabel($user->role),
            // null = no se muestra su estado (la Gerencia para los demas).
            'online' => $visible ? $online : null,
            'status' => ! $visible ? null : ($online
                ? 'En línea'
                : ($user->ultimo_acceso_en ? 'Visto '.$user->ultimo_acceso_en->locale('es')->diffForHumans() : 'Sin conexión reciente')),
            'since' => $online && $user->ultimo_ingreso_en ? 'Desde las '.$user->ultimo_ingreso_en->format('H:i') : null,
        ];
    }

    public function presentMessage(User $viewer, ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'mine' => (int) $message->remitente_id === (int) $viewer->id,
            'text' => $message->cuerpo,
            'time' => $message->created_at?->format('H:i'),
            'day' => $message->created_at?->toDateString(),
            'day_label' => $this->dayLabel($message->created_at),
        ];
    }

    private function shortTime(?\DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }

        $date = \Illuminate\Support\Carbon::instance($date);

        return $date->isToday() ? $date->format('H:i') : ($date->isYesterday() ? 'Ayer' : $date->format('d/m'));
    }

    private function dayLabel(?\DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }

        $date = \Illuminate\Support\Carbon::instance($date);

        return $date->isToday() ? 'Hoy' : ($date->isYesterday() ? 'Ayer' : ucfirst($date->locale('es')->translatedFormat('l j \d\e F')));
    }
}
