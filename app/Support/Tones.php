<?php

namespace App\Support;

/**
 * The colours of the public website cards (services, steps, reviews), one colour for each card in turn.
 * Use:  $tone = Tones::get($loop->index);  then  class="{{ $tone['icon'] }}"
 * The class names are written out in full here so Tailwind finds them (see @source in resources/css/app.css).
 */
class Tones
{
    private const TONES = [
        // blue
        ['icon' => 'bg-blue-100 text-blue-700 ring-blue-200', 'solid' => 'bg-blue-600 text-white', 'soft' => 'bg-blue-50', 'bar' => 'border-t-blue-500', 'text' => 'text-blue-700', 'hover' => 'group-hover:bg-blue-600 group-hover:text-white', 'ring' => 'ring-blue-100'],
        // green
        ['icon' => 'bg-emerald-100 text-emerald-700 ring-emerald-200', 'solid' => 'bg-emerald-600 text-white', 'soft' => 'bg-emerald-50', 'bar' => 'border-t-emerald-500', 'text' => 'text-emerald-700', 'hover' => 'group-hover:bg-emerald-600 group-hover:text-white', 'ring' => 'ring-emerald-100'],
        // purple
        ['icon' => 'bg-violet-100 text-violet-700 ring-violet-200', 'solid' => 'bg-violet-600 text-white', 'soft' => 'bg-violet-50', 'bar' => 'border-t-violet-500', 'text' => 'text-violet-700', 'hover' => 'group-hover:bg-violet-600 group-hover:text-white', 'ring' => 'ring-violet-100'],
        // orange
        ['icon' => 'bg-amber-100 text-amber-700 ring-amber-200', 'solid' => 'bg-amber-500 text-white', 'soft' => 'bg-amber-50', 'bar' => 'border-t-amber-500', 'text' => 'text-amber-700', 'hover' => 'group-hover:bg-amber-500 group-hover:text-white', 'ring' => 'ring-amber-100'],
        // pink
        ['icon' => 'bg-rose-100 text-rose-700 ring-rose-200', 'solid' => 'bg-rose-600 text-white', 'soft' => 'bg-rose-50', 'bar' => 'border-t-rose-500', 'text' => 'text-rose-700', 'hover' => 'group-hover:bg-rose-600 group-hover:text-white', 'ring' => 'ring-rose-100'],
        // teal
        ['icon' => 'bg-cyan-100 text-cyan-700 ring-cyan-200', 'solid' => 'bg-cyan-600 text-white', 'soft' => 'bg-cyan-50', 'bar' => 'border-t-cyan-500', 'text' => 'text-cyan-700', 'hover' => 'group-hover:bg-cyan-600 group-hover:text-white', 'ring' => 'ring-cyan-100'],
    ];

    /** The colour for card number $index (0, 1, 2 ...); after the last colour it starts again. */
    public static function get(int $index): array
    {
        return self::TONES[$index % count(self::TONES)];
    }
}
