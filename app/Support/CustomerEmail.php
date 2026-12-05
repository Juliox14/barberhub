<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

final class CustomerEmail
{
    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** @param Builder<Customer> $query */
    public static function whereMatches(Builder $query, string $email): Builder
    {
        $qualifiedEmail = $query->getModel()->qualifyColumn('email');
        $normalizedColumn = match ($query->getConnection()->getDriverName()) {
            'pgsql' => "LOWER(BTRIM({$qualifiedEmail}, E' \t\n\r\v'))",
            'sqlite' => "LOWER(TRIM({$qualifiedEmail}, CHAR(9) || CHAR(10) || CHAR(11) || CHAR(13) || ' '))",
            default => throw new RuntimeException('Canonical customer-email queries support only PostgreSQL and SQLite.'),
        };

        return $query->whereRaw($normalizedColumn.' = ?', [self::normalize($email)]);
    }
}
