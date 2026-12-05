<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const INDEX = 'users_email_normalized_unique';

    public function up(): void
    {
        $expression = $this->normalizedEmailExpression();
        $collisionGroups = (int) DB::selectOne(
            "SELECT count(*) AS collision_groups FROM (
                SELECT 1 FROM users GROUP BY {$expression} HAVING count(*) > 1
            ) AS email_collisions",
        )->collision_groups;

        if ($collisionGroups > 0) {
            throw new RuntimeException(
                "Cannot create the normalized email unique index: {$collisionGroups} collision group(s) already exist. Resolve data conflicts explicitly before applying this migration.",
            );
        }

        DB::statement('CREATE UNIQUE INDEX '.self::INDEX.' ON users ('.$expression.')');
    }

    public function down(): void
    {
        $this->normalizedEmailExpression();

        DB::statement('DROP INDEX IF EXISTS '.self::INDEX);
    }

    private function normalizedEmailExpression(): string
    {
        return match (DB::getDriverName()) {
            'pgsql' => "lower(btrim(email, E' \\t\\n\\r\\v'))",
            'sqlite' => "lower(trim(email, char(9) || char(10) || char(11) || char(13) || ' '))",
            default => throw new RuntimeException('Normalized email uniqueness supports only PostgreSQL and SQLite.'),
        };
    }
};
