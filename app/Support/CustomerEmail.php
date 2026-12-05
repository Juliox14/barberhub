<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;

final class CustomerEmail
{
    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** @param Builder<Customer> $query */
    public static function whereMatches(Builder $query, string $email): Builder
    {
        return $query->whereRaw('LOWER(TRIM(email)) = ?', [self::normalize($email)]);
    }
}
