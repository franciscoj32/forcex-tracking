<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un ingreso al sistema: cuando entro, cuando salio y desde que equipo.
 * Se guarda 30 dias (se borra solo con model:prune).
 */
class UserLogin extends Model
{
    use MassPrunable;

    public const KEEP_DAYS = 30;

    public $timestamps = false;

    protected $fillable = ['user_id', 'ingreso_en', 'salida_en', 'salida_estimada', 'ip', 'dispositivo', 'navegador'];

    protected function casts(): array
    {
        return [
            'ingreso_en' => 'datetime',
            'salida_en' => 'datetime',
            'salida_estimada' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function prunable(): Builder
    {
        return static::query()->where('ingreso_en', '<', now()->subDays(self::KEEP_DAYS));
    }

    /** Duracion legible: "2 h 15 min", "35 min". */
    public function durationLabel(?\DateTimeInterface $until = null): ?string
    {
        $end = $this->salida_en ?? $until;

        if (! $end) {
            return null;
        }

        $minutes = max(0, (int) round($this->ingreso_en->diffInMinutes($end, true)));

        return $minutes >= 60
            ? intdiv($minutes, 60).' h'.($minutes % 60 ? ' '.($minutes % 60).' min' : '')
            : max(1, $minutes).' min';
    }

    /**
     * Equipo y navegador a partir del User-Agent (sin librerias externas).
     *
     * @return array{dispositivo: string, navegador: string}
     */
    public static function describeAgent(?string $agent): array
    {
        $agent = (string) $agent;

        $device = match (true) {
            (bool) preg_match('/iPad|Tablet/i', $agent) => 'Tablet',
            (bool) preg_match('/Mobile|Android|iPhone/i', $agent) => 'Celular',
            default => 'PC',
        };

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Otro',
        };

        $system = match (true) {
            str_contains($agent, 'Windows') => 'Windows',
            (bool) preg_match('/iPhone|iPad|iOS/', $agent) => 'iOS',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return ['dispositivo' => $device, 'navegador' => $system ? "{$browser} · {$system}" : $browser];
    }
}
