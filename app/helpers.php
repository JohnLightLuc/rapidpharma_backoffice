<?php

use Illuminate\Support\Carbon;

// Mises en forme des écrans, à la française : 1 284 · 664 200 F · 6 min 40 · 13 nov. 2026.

if (! function_exists('fm')) {
    function fm(int|float|null $n, int $decimals = 0): string
    {
        return $n === null ? '—' : number_format($n, $decimals, ',', ' ');
    }
}

if (! function_exists('fcfa')) {
    function fcfa(int|float|null $n): string
    {
        return $n === null ? '—' : fm($n).' F';
    }
}

if (! function_exists('duree')) {
    /** 400 → « 6 min 40 », 45 → « 45 s », 3 900 → « 1 h 05 ». */
    function duree(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }
        if ($seconds < 60) {
            return $seconds.' s';
        }
        if ($seconds < 3600) {
            $s = $seconds % 60;

            return intdiv($seconds, 60).' min'.($s ? ' '.str_pad((string) $s, 2, '0', STR_PAD_LEFT) : '');
        }

        return intdiv($seconds, 3600).' h '.str_pad((string) intdiv($seconds % 3600, 60), 2, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('ecart')) {
    /** Variation en pourcentage par rapport à la période précédente : « +12 % », ou null sans point de comparaison. */
    function ecart(int|float|null $now, int|float|null $before): ?string
    {
        if ($now === null || ! $before) {
            return null;
        }
        $p = (int) round(($now - $before) / $before * 100);

        return ($p > 0 ? '+' : ($p < 0 ? '−' : '')).abs($p).' %';
    }
}

if (! function_exists('fdate')) {
    /** « 13 nov. 2026 » ; $format au sens d'isoFormat. */
    function fdate(?string $date, string $format = 'D MMM YYYY'): string
    {
        return $date ? Carbon::parse($date)->locale('fr')->isoFormat($format) : '—';
    }
}

if (! function_exists('fdatetime')) {
    function fdatetime(?string $date): string
    {
        return fdate($date, 'D MMM YYYY · HH:mm');
    }
}

if (! function_exists('initiales')) {
    function initiales(?string $name): string
    {
        return collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }
}

if (! function_exists('horaires')) {
    /** ['lun' => ['open' => '08:00', 'close' => '21:00'], …] → « Lun–Sam · 08 h–21 h » ; jours aux mêmes heures regroupés. */
    function horaires(?array $hours): string
    {
        if (! $hours) {
            return '—';
        }
        $days = ['lun' => 'Lun', 'mar' => 'Mar', 'mer' => 'Mer', 'jeu' => 'Jeu', 'ven' => 'Ven', 'sam' => 'Sam', 'dim' => 'Dim'];
        $h = fn (string $t) => str_ends_with($t, ':00') ? substr($t, 0, 2).' h' : substr($t, 0, 2).' h '.substr($t, 3, 2);
        $groups = [];
        $last = null;
        foreach ($days as $key => $label) {
            $slot = $hours[$key] ?? ($key === 'dim' ? null : ($hours['lun'] ?? null));
            $text = $slot ? $h($slot['open']).'–'.$h($slot['close']) : null;
            if ($text !== null && $text === $last) {
                $groups[count($groups) - 1][1] = $label;
            } elseif ($text !== null) {
                $groups[] = [$label, $label, $text];
            }
            $last = $text;
        }

        return implode(' · ', array_map(fn ($g) => ($g[0] === $g[1] ? $g[0] : $g[0].'–'.$g[1]).' · '.$g[2], $groups)) ?: 'Fermé';
    }
}

if (! function_exists('taille')) {
    function taille(?int $bytes): ?string
    {
        return $bytes === null ? null : ($bytes >= 1048576 ? fm($bytes / 1048576, 1).' Mo' : max(1, (int) round($bytes / 1024)).' Ko');
    }
}

if (! function_exists('tel')) {
    /** 0708412210 ou 2250708412210 → « +225 07 08 41 22 10 ». */
    function tel(?string $phone): string
    {
        $d = preg_replace('/\D/', '', (string) $phone);
        if (strlen($d) === 13 && str_starts_with($d, '225')) {
            $d = substr($d, 3);
        }

        return strlen($d) === 10 ? '+225 '.implode(' ', str_split($d, 2)) : ($phone ?: '—');
    }
}
