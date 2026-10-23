<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mensaje del chat interno (uno a uno). Privado: solo lo ven quien lo envia y
 * quien lo recibe. Se guarda 90 dias (se borra solo con model:prune).
 */
class ChatMessage extends Model
{
    use MassPrunable;

    public const KEEP_DAYS = 90;

    protected $fillable = ['remitente_id', 'destinatario_id', 'cuerpo'];

    protected function casts(): array
    {
        return ['leido_en' => 'datetime'];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'remitente_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destinatario_id');
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }

    /** Mensajes entre dos personas, en cualquier sentido. */
    public function scopeBetween(Builder $query, int $a, int $b): Builder
    {
        return $query->where(fn (Builder $pair) => $pair
            ->where(fn (Builder $one) => $one->where('remitente_id', $a)->where('destinatario_id', $b))
            ->orWhere(fn (Builder $two) => $two->where('remitente_id', $b)->where('destinatario_id', $a)));
    }

    public function scopeInvolving(Builder $query, int $userId): Builder
    {
        return $query->where(fn (Builder $mine) => $mine->where('remitente_id', $userId)->orWhere('destinatario_id', $userId));
    }
}
