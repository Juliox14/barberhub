<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

/**
 * Canonical global account-email comparisons.
 *
 * ASCII email casing is consistent between PHP and the database expression index. Unicode
 * case-folding can vary by PostgreSQL collation, so callers must not rely on it for identity.
 */
final class AccountEmail
{
    public static function normalize(string $email): string
    {
        return CustomerEmail::normalize($email);
    }

    /** @param Builder<User> $query
     * @return Builder<User>
     */
    public static function whereMatches(Builder $query, string $email): Builder
    {
        $qualifiedEmail = $query->getModel()->qualifyColumn('email');
        $normalizedColumn = match ($query->getConnection()->getDriverName()) {
            'pgsql' => "LOWER(BTRIM({$qualifiedEmail}, E' \\t\\n\\r\\v'))",
            'sqlite' => "LOWER(TRIM({$qualifiedEmail}, CHAR(9) || CHAR(10) || CHAR(11) || CHAR(13) || ' '))",
            default => throw new RuntimeException('Canonical account-email queries support only PostgreSQL and SQLite.'),
        };

        return $query->whereRaw($normalizedColumn.' = ?', [self::normalize($email)]);
    }
}
