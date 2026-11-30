<?php

namespace App\Services\Kpi;

use Illuminate\Support\Str;

class PenilaiAccountService
{
    public static function generatePassword(int $length = 8): string
    {
        $length = max(8, $length);
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $all = $upper.$lower.$digits;

        $password = self::pickRandom($upper, 1)
            .self::pickRandom($lower, 1)
            .self::pickRandom($digits, 1);

        $password .= self::pickRandom($all, $length - strlen($password));

        return str_shuffle($password);
    }

    private static function pickRandom(string $characters, int $length): string
    {
        $value = '';
        $lastIndex = strlen($characters) - 1;

        for ($index = 0; $index < $length; $index++) {
            $value .= $characters[random_int(0, $lastIndex)];
        }

        return $value;
    }

    public static function generateUsername(string $base, callable $exists): string
    {
        $base = Str::of($base)->ascii()->lower()->replaceMatches('/[^a-z0-9]/', '')->toString();
        $base = substr($base !== '' ? $base : 'penilai', 0, 43);

        if (! $exists($base)) {
            return $base;
        }

        $suffix = 2;
        do {
            $candidate = substr($base, 0, 43).$suffix;
            $suffix++;
        } while ($exists($candidate));

        return $candidate;
    }
}
