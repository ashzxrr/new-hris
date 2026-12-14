<?php

namespace App\Support;

use InvalidArgumentException;

class SqlDateExpressions
{
    public static function threeMonthsAfter(string $column, string $driver): string
    {
        return match ($driver) {
            'mysql', 'mariadb' => "DATE_ADD({$column}, INTERVAL 3 MONTH)",
            'sqlite' => "date({$column}, 'start of month', '+3 months', printf('+%d days', min(CAST(strftime('%d', {$column}) AS INTEGER) - 1, CAST(strftime('%d', date({$column}, 'start of month', '+4 months', '-1 day')) AS INTEGER) - 1)))",
            'pgsql' => "({$column} + INTERVAL '3 months')::date",
            default => throw new InvalidArgumentException("Unsupported database driver [{$driver}]."),
        };
    }

    public static function addDays(string $column, int $days, string $driver): string
    {
        return match ($driver) {
            'mysql', 'mariadb' => "DATE_ADD({$column}, INTERVAL {$days} DAY)",
            'sqlite' => "date({$column}, '+{$days} days')",
            'pgsql' => "({$column} + INTERVAL '{$days} days')::date",
            default => throw new InvalidArgumentException("Unsupported database driver [{$driver}]."),
        };
    }

    public static function cohortStart(string $column, string $groupBy, string $driver): string
    {
        $driver = in_array($driver, ['mysql', 'mariadb'], true) ? 'mysql' : $driver;

        return match ([$driver, $groupBy]) {
            ['mysql', 'day'] => "DATE({$column})",
            ['mysql', 'week'] => "DATE_SUB(DATE({$column}), INTERVAL WEEKDAY({$column}) DAY)",
            ['mysql', 'month'] => "DATE_FORMAT({$column}, '%Y-%m-01')",
            ['sqlite', 'day'] => "date({$column})",
            ['sqlite', 'week'] => "date({$column}, '-' || ((CAST(strftime('%w', {$column}) AS INTEGER) + 6) % 7) || ' days')",
            ['sqlite', 'month'] => "strftime('%Y-%m-01', {$column})",
            ['pgsql', 'day'] => "({$column})::date",
            ['pgsql', 'week'] => "date_trunc('week', {$column})::date",
            ['pgsql', 'month'] => "date_trunc('month', {$column})::date",
            default => throw new InvalidArgumentException("Unsupported cohort grouping [{$groupBy}] for driver [{$driver}]."),
        };
    }

    public static function cohortEnd(string $column, string $groupBy, string $driver): string
    {
        $driver = in_array($driver, ['mysql', 'mariadb'], true) ? 'mysql' : $driver;

        return match ([$driver, $groupBy]) {
            ['mysql', 'day'] => "DATE({$column})",
            ['mysql', 'week'] => self::addDays(self::cohortStart($column, $groupBy, $driver), 6, $driver),
            ['mysql', 'month'] => "LAST_DAY({$column})",
            ['sqlite', 'day'] => "date({$column})",
            ['sqlite', 'week'] => self::addDays(self::cohortStart($column, $groupBy, $driver), 6, $driver),
            ['sqlite', 'month'] => "date({$column}, 'start of month', '+1 month', '-1 day')",
            ['pgsql', 'day'] => "({$column})::date",
            ['pgsql', 'week'] => self::addDays(self::cohortStart($column, $groupBy, $driver), 6, $driver),
            ['pgsql', 'month'] => "(date_trunc('month', {$column}) + INTERVAL '1 month - 1 day')::date",
            default => throw new InvalidArgumentException("Unsupported cohort grouping [{$groupBy}] for driver [{$driver}]."),
        };
    }

    public static function dateDifference(string $endColumn, string $startColumn, string $driver): string
    {
        return match ($driver) {
            'mysql', 'mariadb' => "DATEDIFF({$endColumn}, {$startColumn})",
            'sqlite' => "CAST(julianday({$endColumn}) - julianday({$startColumn}) AS INTEGER)",
            'pgsql' => "({$endColumn}::date - {$startColumn}::date)",
            default => throw new InvalidArgumentException("Unsupported database driver [{$driver}]."),
        };
    }
}
