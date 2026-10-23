<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Presence\SessionTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Registra la ultima actividad del usuario (como mucho una vez por minuto). */
class TrackLastActivity
{
    public function __construct(private readonly SessionTracker $tracker)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->isInternal()) {
            $this->tracker->touch($user);
        }

        return $next($request);
    }
}
