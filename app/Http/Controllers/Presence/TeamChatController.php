<?php

namespace App\Http\Controllers\Presence;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Presence\TeamChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * "En linea" y chat interno (modulo opcional "En linea y chat").
 * Todo responde JSON: lo usa la ventana que se abre desde la barra superior.
 */
class TeamChatController extends Controller
{
    public function __construct(private readonly TeamChat $chat)
    {
    }

    /** Consulta liviana cada 30 s: cuantos en linea, mensajes sin leer y los nuevos. */
    public function status(Request $request): JsonResponse
    {
        Gate::authorize('use-chat');

        $user = $request->user();
        $since = rescue(fn () => filled($request->query('desde')) ? Carbon::parse((string) $request->query('desde')) : null, null, false);

        return response()->json([
            'online' => $this->chat->onlineCount($user),
            'unread' => $this->chat->unreadCount($user),
            'nuevos' => $this->chat->newUnreadSince($user, $since),
            'ahora' => now()->toIso8601String(),
        ]);
    }

    /** Ventana: quienes estan en linea, conversaciones y a quien se puede escribir. */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('use-chat');

        $user = $request->user();

        return response()->json([
            'online' => $this->chat->onlineFor($user)->map(fn (User $person) => $this->chat->presentUser($user, $person))->values(),
            'conversations' => $this->chat->conversationsFor($user),
            'contacts' => $this->chat->contactsFor($user)->map(fn (User $person) => $this->chat->presentUser($user, $person))->values(),
            'unread' => $this->chat->unreadCount($user),
        ]);
    }

    /** Conversacion con una persona (o solo los mensajes nuevos con ?despues=ID). */
    public function show(Request $request, User $user): JsonResponse
    {
        Gate::authorize('use-chat');
        $viewer = $request->user();

        abort_if($viewer->id === $user->id, 404);
        abort_unless($this->chat->canMessage($viewer, $user) || $this->hasConversation($viewer, $user), 404);

        $afterId = $request->integer('despues') ?: null;

        return response()->json($this->chat->messagesBetween($viewer, $user, $afterId) + [
            'unread' => $this->chat->unreadCount($viewer),
        ]);
    }

    public function store(Request $request, User $user): JsonResponse
    {
        Gate::authorize('use-chat');
        $viewer = $request->user();

        abort_unless($this->chat->canMessage($viewer, $user), 403, 'No puedes escribirle a esta persona.');

        $data = $request->validate([
            'texto' => ['required', 'string', 'max:2000'],
        ], ['texto.required' => 'Escribe un mensaje.']);

        $message = $this->chat->send($viewer, $user, trim($data['texto']));

        return response()->json(['message' => $this->chat->presentMessage($viewer, $message)], 201);
    }

    private function hasConversation(User $viewer, User $other): bool
    {
        return \App\Models\ChatMessage::query()->between($viewer->id, $other->id)->exists();
    }
}
