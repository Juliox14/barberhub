<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

class CanonicalUserEmailConcurrencyTest extends TestCase
{
    public function test_postgres_rejects_concurrent_raw_email_inserts_with_different_case_and_whitespace(): void
    {
        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Run with DB_CONNECTION=pgsql; this test never migrates the public schema.');
        }

        if (! function_exists('pcntl_fork') || ! function_exists('posix_kill')) {
            $this->markTestSkipped('This integration test requires pcntl and posix.');
        }

        $schema = 'canonical_email_test_'.bin2hex(random_bytes(8));
        $connectionName = 'canonical_email_concurrency';
        $configuration = config('database.connections.pgsql');
        config(['database.connections.'.$connectionName => array_replace($configuration, ['search_path' => $schema])]);
        $created = false;
        $child = null;
        $socket = null;
        $transactionOpen = false;

        try {
            DB::connection('pgsql')->statement('CREATE SCHEMA "'.$schema.'"');
            $created = true;
            DB::purge($connectionName);
            DB::setDefaultConnection($connectionName);
            $this->assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            $this->assertSame(1, (int) DB::selectOne(
                'SELECT count(*) AS owned FROM pg_namespace WHERE nspname = ? AND nspowner = current_user::regrole',
                [$schema],
            )->owned);
            $this->assertSame(0, Artisan::call('migrate', [
                '--database' => $connectionName,
                '--force' => true,
                '--no-interaction' => true,
            ]));
            DB::setDefaultConnection($connectionName);
            $this->assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);

            foreach (DB::getConnections() as $connection) {
                $connection->disconnect();
            }
            DB::purge($connectionName);
            $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
            $this->assertNotFalse($sockets);
            $child = pcntl_fork();

            if ($child === -1) {
                foreach ($sockets as $openSocket) {
                    if (is_resource($openSocket)) {
                        fclose($openSocket);
                    }
                }
                $this->fail('Could not fork the PostgreSQL insert contender.');
            }

            if ($child === 0) {
                fclose($sockets[0]);
                stream_set_timeout($sockets[1], 12);

                try {
                    DB::purge($connectionName);
                    DB::setDefaultConnection($connectionName);
                    if (DB::selectOne('SELECT current_schema() AS name')->name !== $schema) {
                        throw new \RuntimeException('Child connection escaped the scratch schema.');
                    }
                    DB::statement("SET statement_timeout = '10s'");
                    fwrite($sockets[1], DB::selectOne('SELECT pg_backend_pid() AS pid')->pid."\n");
                    if (fgets($sockets[1]) !== "insert\n") {
                        throw new \RuntimeException('Missing concurrent insert signal.');
                    }

                    try {
                        DB::table('users')->insert([
                            'name' => 'Concurrent contender',
                            'email' => " \tCANONICAL.RACE+tag@EXAMPLE.TEST\n ",
                            'password' => 'not-used-by-this-integration-test',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        fwrite($sockets[1], "inserted\n");
                        fclose($sockets[1]);
                        DB::disconnect();
                        exit(0);
                    } catch (QueryException) {
                        fwrite($sockets[1], "unique-conflict\n");
                        fclose($sockets[1]);
                        DB::disconnect();
                        exit(0);
                    }
                } catch (Throwable $exception) {
                    fwrite($sockets[1], 'error:'.$exception::class."\n");
                    fclose($sockets[1]);
                    exit(1);
                }
            }

            fclose($sockets[1]);
            $socket = $sockets[0];
            stream_set_timeout($socket, 12);
            $childPid = (int) trim((string) fgets($socket));
            $this->assertGreaterThan(0, $childPid);
            $parentPid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
            DB::beginTransaction();
            $transactionOpen = true;
            DB::table('users')->insert([
                'name' => 'Canonical owner',
                'email' => 'canonical.race+tag@example.test',
                'password' => 'not-used-by-this-integration-test',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            fwrite($socket, "insert\n");

            $deadline = microtime(true) + 5;
            $blocked = 0;
            do {
                $blocked = (int) DB::connection($connectionName)->selectOne(
                    'SELECT count(*) AS blocked FROM unnest(pg_blocking_pids(?)) AS blocker(pid) WHERE pid = ?',
                    [$childPid, $parentPid],
                )->blocked;
            } while ($blocked === 0 && microtime(true) < $deadline);
            $this->assertSame(1, $blocked, 'The competing raw INSERT must wait on the unique expression index.');

            DB::commit();
            $transactionOpen = false;
            $this->assertSame("unique-conflict\n", fgets($socket));
            $this->assertSame(1, DB::table('users')->count());
            $this->assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            pcntl_waitpid($child, $status);
            $child = null;
            $this->assertSame(0, pcntl_wexitstatus($status));
        } finally {
            if ($transactionOpen && DB::connection($connectionName)->transactionLevel() > 0) {
                DB::rollBack();
            }
            if (is_resource($socket)) {
                fclose($socket);
            }
            if ($child !== null && $child > 0 && pcntl_waitpid($child, $status, WNOHANG) === 0) {
                posix_kill($child, SIGTERM);
                pcntl_waitpid($child, $status);
            }
            DB::purge($connectionName);
            DB::setDefaultConnection('pgsql');
            if ($created) {
                $remaining = (int) DB::selectOne('SELECT count(*) AS remaining FROM pg_namespace WHERE nspname = ?', [$schema])->remaining;
                if ($remaining === 1) {
                    DB::connection('pgsql')->statement('DROP SCHEMA "'.$schema.'" CASCADE');
                }
                $this->assertSame(0, (int) DB::selectOne('SELECT count(*) AS remaining FROM pg_namespace WHERE nspname = ?', [$schema])->remaining);
            }
        }
    }
}
