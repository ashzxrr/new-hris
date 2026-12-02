<?php

namespace App\Services\Kpi;

use Illuminate\Support\Str;

class PenilaiAccountService
{
    public static function defaultPassword(): string
    {
        return 'waj123';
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
