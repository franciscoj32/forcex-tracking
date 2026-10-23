<?php

namespace App\Support;

use Illuminate\Support\Facades\Blade;

/**
 * Color e icono de cada tipo de aviso in-app (campanita, chat y avisos de la
 * esquina). Esta en tailwind.config.js (content) para que se generen las clases.
 */
final class NoticeStyle
{
    private const STYLES = [
        'tarea' => ['bg-sky-100 text-sky-700', 'bg-sky-400', 'tasks'],
        'por_vencer' => ['bg-amber-100 text-amber-700', 'bg-amber-400', 'clock'],
        'pizarra' => ['bg-violet-100 text-violet-700', 'bg-violet-400', 'megaphone'],
        'cumpleanos' => ['bg-pink-100 text-pink-600', 'bg-pink-400', 'cake'],
        'mensaje' => ['bg-emerald-100 text-emerald-700', 'bg-emerald-400', 'chat'],
        'aviso' => ['bg-slate-100 text-slate-600', 'bg-slate-300', 'bell'],
    ];

    /** @return array<string, string> tipo => clases de la burbuja del icono */
    public static function bubbles(): array
    {
        return array_map(fn (array $style) => $style[0], self::STYLES);
    }

    /** @return array<string, string> tipo => clase de la barrita de tiempo */
    public static function bars(): array
    {
        return array_map(fn (array $style) => $style[1], self::STYLES);
    }

    /** @return array<string, string> tipo => SVG del icono */
    public static function icons(): array
    {
        static $icons = null;

        return $icons ??= array_map(
            fn (array $style) => Blade::render('<x-nav-icon :name="$icon" class="h-4 w-4" />', ['icon' => $style[2]]),
            self::STYLES,
        );
    }
}
