<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentEvent;
use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\CustomerInvitation;
use App\Models\CustomerPreference;
use App\Models\Service;
use App\Models\User;
use App\Support\CustomerInvitationService;
use App\Support\CustomerJoinIntent;
use App\Support\CustomerJoinService;
use App\Support\GuestCustomerResolver;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\CustomerJoinPostgresSchema;
use Tests\TestCase;
use Throwable;

class CustomerJoinConcurrencyTest extends TestCase
{
    public function test_postgres_join_integrity_and_representative_writer_interleavings_in_owned_schema(): void
    {
        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Run with DB_CONNECTION=pgsql; this test never migrates the public schema.');
        }
        if (! function_exists('pcntl_fork') || ! function_exists('posix_kill')) {
            $this->markTestSkipped('This integration test requires pcntl and posix.');
        }

        $schema = 'customer_join_test_'.bin2hex(random_bytes(8));
        $connectionName = 'customer_join_concurrency';
        $configuration = config('database.connections.pgsql');
        config(['database.connections.'.$connectionName => array_replace($configuration, ['search_path' => $schema])]);
        $created = false;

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
            CustomerJoinPostgresSchema::install($connectionName);
            CustomerJoinPostgresSchema::installJoinFailureHooks($connectionName);

            $barbershop = Barbershop::factory()->create();
            $user = User::factory()->create(['email' => 'join@example.test']);
            $intent = CustomerJoinIntent::issue($user, $barbershop);
            Auth::loginUsingId($user->id);
            DB::statement("SELECT set_config('barberhub.app_user_id', ?, false)", [(string) $user->id]);

            $guest = Customer::factory()->for($barbershop)->create([
                'name' => 'Historical Customer',
                'email' => ' JOIN@example.test ',
                'phone' => '555-0102',
            ]);
            CustomerPreference::factory()->for($guest)->create(['preferences' => ['notes' => 'preserve']]);
            $barber = Barber::factory()->for($barbershop)->create();
            $service = Service::factory()->for($barbershop)->create();
            $appointment = Appointment::factory()
                ->for($barbershop)
                ->for($barber)
                ->for($service)
                ->for($guest)
                ->create(['status' => 'confirmed']);
            $appointmentEvent = AppointmentEvent::query()->create([
                'barbershop_id' => $barbershop->id,
                'appointment_id' => $appointment->id,
                'customer_id' => $guest->id,
                'actor_kind' => 'customer',
                'event_kind' => 'created',
                'after_starts_at' => $appointment->starts_at,
                'after_status' => $appointment->status,
            ]);
            $appointmentSnapshot = $this->sortedAttributes($appointment->fresh()->getAttributes());
            $appointmentEventSnapshot = $this->sortedAttributes($appointmentEvent->fresh()->getAttributes());

            $linked = app(CustomerJoinService::class)->join($intent);
            $this->assertSame($guest->id, $linked->id);
            $this->assertSame('Historical Customer', $linked->fresh()->name);
            $this->assertSame('555-0102', $linked->fresh()->phone);
            $this->assertSame(['notes' => 'preserve'], $linked->preference()->firstOrFail()->preferences);
            $this->assertSame($appointmentSnapshot, $this->sortedAttributes($appointment->fresh()->getAttributes()));
            $this->assertSame($appointmentEventSnapshot, $this->sortedAttributes($appointmentEvent->fresh()->getAttributes()));
            $this->assertSame(1, DB::table('audit_logs')->where('table_name', 'customers')->where('operation', 'UPDATE')->count());
            $this->assertSame($user->id, (int) DB::table('audit_logs')->where('table_name', 'customers')->where('operation', 'UPDATE')->value('app_user_id'));

            $rollbackGuest = Customer::factory()->for($barbershop)->create(['email' => 'rollback@example.test']);
            $rollbackPreference = CustomerPreference::factory()->for($rollbackGuest)->create(['preferences' => ['notes' => 'rollback-preserve']]);
            $rollbackUser = User::factory()->create(['email' => 'rollback@example.test']);
            $rollbackAppointment = Appointment::factory()
                ->for($barbershop)
                ->for($barber)
                ->for($service)
                ->for($rollbackGuest)
                ->create();
            $rollbackEvent = AppointmentEvent::query()->create([
                'barbershop_id' => $barbershop->id,
                'appointment_id' => $rollbackAppointment->id,
                'customer_id' => $rollbackGuest->id,
                'actor_kind' => 'customer',
                'event_kind' => 'created',
                'after_starts_at' => $rollbackAppointment->starts_at,
                'after_status' => $rollbackAppointment->status,
            ]);
            $rollbackAppointmentSnapshot = $this->sortedAttributes($rollbackAppointment->fresh()->getAttributes());
            $rollbackEventSnapshot = $this->sortedAttributes($rollbackEvent->fresh()->getAttributes());
            $auditCount = DB::table('audit_logs')->count();
            Auth::loginUsingId($rollbackUser->id);
            try {
                app(CustomerJoinService::class)->join(CustomerJoinIntent::issue($rollbackUser, $barbershop));
                $this->fail('The after-audit trigger must abort the customer join.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('synthetic post-audit rollback', $exception->getMessage());
            }
            $this->assertNull($rollbackGuest->fresh()->user_id);
            $this->assertSame(['notes' => 'rollback-preserve'], $rollbackPreference->fresh()->preferences);
            $this->assertSame($rollbackAppointmentSnapshot, $this->sortedAttributes($rollbackAppointment->fresh()->getAttributes()));
            $this->assertSame($rollbackEventSnapshot, $this->sortedAttributes($rollbackEvent->fresh()->getAttributes()));
            $this->assertSame($auditCount, DB::table('audit_logs')->count());

            $collisionUser = User::factory()->create(['email' => 'collision@example.test']);
            $collisionCustomer = Customer::factory()->for($barbershop)->create(['email' => 'collision@example.test']);
            $collisionSnapshot = $this->sortedAttributes($collisionCustomer->getAttributes());
            $collisionAuditCount = DB::table('audit_logs')->count();
            Auth::loginUsingId($collisionUser->id);
            try {
                app(CustomerJoinService::class)->join(CustomerJoinIntent::issue($collisionUser, $barbershop));
                $this->fail('A scoped unique collision must fail closed.');
            } catch (ValidationException $exception) {
                $this->assertSame('customer_link_conflict', $exception->errors()['join'][0]);
            }
            $this->assertSame($collisionSnapshot, $this->sortedAttributes($collisionCustomer->fresh()->getAttributes()));
            $this->assertSame($collisionAuditCount, DB::table('audit_logs')->count());

            $unrelatedUser = User::factory()->create(['email' => 'unrelated-db-error@example.test']);
            $unrelatedCustomer = Customer::factory()->for($barbershop)->create(['email' => 'unrelated-db-error@example.test']);
            $unrelatedSnapshot = $this->sortedAttributes($unrelatedCustomer->getAttributes());
            $unrelatedAuditCount = DB::table('audit_logs')->count();
            Auth::loginUsingId($unrelatedUser->id);
            try {
                app(CustomerJoinService::class)->join(CustomerJoinIntent::issue($unrelatedUser, $barbershop));
                $this->fail('Unrelated unique violations must propagate.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('synthetic unrelated unique violation', $exception->getMessage());
            }
            $this->assertSame($unrelatedSnapshot, $this->sortedAttributes($unrelatedCustomer->fresh()->getAttributes()));
            $this->assertSame($unrelatedAuditCount, DB::table('audit_logs')->count());

            $barbershop->customers()->create(['name' => 'Guest two', 'email' => 'guest-two@example.test']);
            $nullRows = $barbershop->customers()->whereNull('user_id')->count();
            $this->assertSame(4, $nullRows);
            $this->assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);

            $absenceShop = Barbershop::factory()->create();
            $absenceUser = User::factory()->create(['email' => 'parallel-absence@example.test']);
            $absenceIntent = CustomerJoinIntent::issue($absenceUser, $absenceShop);
            $this->runParallelJoin($connectionName, $schema, $absenceUser, $absenceIntent, function () use ($absenceShop, $absenceUser): int {
                DB::table('barbershops')->where('id', $absenceShop->id)->lockForUpdate()->first();

                return $absenceShop->customers()->create([
                    'user_id' => $absenceUser->id,
                    'name' => $absenceUser->name,
                    'email' => $absenceUser->email,
                ])->id;
            }, expectedFailure: null);
            $this->assertSame(1, $absenceShop->customers()->where('user_id', $absenceUser->id)->count());

            $candidateShop = Barbershop::factory()->create();
            $candidateUser = User::factory()->create(['email' => 'parallel-candidate@example.test']);
            $candidate = Customer::factory()->for($candidateShop)->create(['email' => 'parallel-candidate@example.test']);
            $candidateIntent = CustomerJoinIntent::issue($candidateUser, $candidateShop);
            $this->runParallelJoin($connectionName, $schema, $candidateUser, $candidateIntent, function () use ($candidate, $candidateShop, $candidateUser): int {
                DB::table('barbershops')->where('id', $candidateShop->id)->lockForUpdate()->first();
                $candidate->user_id = $candidateUser->id;
                $candidate->save();

                return $candidate->id;
            }, expectedFailure: null);
            $this->assertSame($candidate->id, $candidate->fresh()->id);
            $this->assertSame($candidateUser->id, $candidate->fresh()->user_id);

            $bookingShop = Barbershop::factory()->create();
            $bookingUser = User::factory()->create(['email' => 'booking-race@example.test']);
            $bookingIntent = CustomerJoinIntent::issue($bookingUser, $bookingShop);
            $bookingBarber = Barber::factory()->for($bookingShop)->create();
            $bookingService = Service::factory()->for($bookingShop)->create();
            $bookingCustomerId = null;
            $this->runParallelJoin($connectionName, $schema, $bookingUser, $bookingIntent, function () use ($bookingShop, $bookingBarber, $bookingService, &$bookingCustomerId): int {
                $bookingCustomer = app(GuestCustomerResolver::class)->resolve($bookingShop, [
                    'name' => 'Booking Race', 'email' => 'booking-race@example.test', 'phone' => null,
                ], emailVerified: true);
                $bookingCustomerId = $bookingCustomer->id;
                $appointment = Appointment::factory()
                    ->for($bookingShop)
                    ->for($bookingBarber)
                    ->for($bookingService)
                    ->for($bookingCustomer)
                    ->create();

                return $appointment->customer_id;
            }, expectedFailure: null);
            $this->assertSame($bookingUser->id, $bookingShop->customers()->where('email', 'booking-race@example.test')->value('user_id'));
            $this->assertSame(1, $bookingShop->customers()->count());
            $this->assertSame($bookingCustomerId, Appointment::query()->where('barbershop_id', $bookingShop->id)->sole()->customer_id);

            $bookingFirstShop = Barbershop::factory()->create();
            $bookingFirstUser = User::factory()->create(['email' => 'booking-first@example.test']);
            $bookingFirstGuest = DB::transaction(fn (): Customer => app(GuestCustomerResolver::class)->resolve($bookingFirstShop, [
                'name' => $bookingFirstUser->name,
                'email' => $bookingFirstUser->email,
                'phone' => null,
            ], emailVerified: true));
            $this->assertNull($bookingFirstGuest->fresh()->user_id);
            $this->assertSame(1, $bookingFirstShop->customers()->count());

            $reverseOrderShop = Barbershop::factory()->create();
            $reverseOrderUser = User::factory()->create(['email' => 'reverse-order@example.test']);
            $reverseIntent = CustomerJoinIntent::issue($reverseOrderUser, $reverseOrderShop);
            Auth::loginUsingId($reverseOrderUser->id);
            $joinedWithoutCandidate = app(CustomerJoinService::class)->join($reverseIntent);
            $linkedSnapshot = $this->sortedAttributes($joinedWithoutCandidate->fresh()->getAttributes());
            $preference = CustomerPreference::factory()->for($joinedWithoutCandidate)->create(['preferences' => ['notes' => 'preserve after join']]);
            $reverseBarber = Barber::factory()->for($reverseOrderShop)->create();
            $reverseService = Service::factory()->for($reverseOrderShop)->create();
            $reverseAppointment = Appointment::factory()
                ->for($reverseOrderShop)
                ->for($reverseBarber)
                ->for($reverseService)
                ->for($joinedWithoutCandidate)
                ->create();
            $legacyGuest = DB::transaction(fn (): Customer => app(GuestCustomerResolver::class)->resolve($reverseOrderShop, [
                'name' => $reverseOrderUser->name,
                'email' => $reverseOrderUser->email,
                'phone' => null,
            ], emailVerified: true));
            $this->assertSame($joinedWithoutCandidate->id, $legacyGuest->id);
            $this->assertSame($reverseOrderUser->id, $legacyGuest->fresh()->user_id);
            $this->assertSame($linkedSnapshot, $this->sortedAttributes($legacyGuest->fresh()->getAttributes()));
            $this->assertSame(['notes' => 'preserve after join'], $preference->fresh()->preferences);
            $this->assertDatabaseHas('appointments', [
                'id' => $reverseAppointment->id,
                'customer_id' => $joinedWithoutCandidate->id,
            ]);
            $this->assertSame(1, $reverseOrderShop->customers()->count());

            $invitationShop = Barbershop::factory()->create();
            $invitationUser = User::factory()->create(['email' => 'invitation-race@example.test']);
            $invitationCustomer = Customer::factory()->for($invitationShop)->create(['email' => 'invitation-race@example.test']);
            $invitation = CustomerInvitation::factory()->forCustomer($invitationCustomer)->create([
                'issued_by' => $invitationUser->id,
                'email' => 'invitation-race@example.test',
                'token_hash' => hash('sha256', 'invitation-token'),
                'expires_at' => now()->addHour(),
            ]);
            $invitationIntent = CustomerJoinIntent::issue($invitationUser, $invitationShop);
            Auth::loginUsingId($invitationUser->id);
            $this->runParallelJoin($connectionName, $schema, $invitationUser, $invitationIntent, function () use ($invitationUser, $invitation): int {
                app(CustomerInvitationService::class)->accept('invitation-token', $invitationUser);

                return $invitation->customer_id;
            }, expectedFailure: null);
            $this->assertSame($invitationUser->id, $invitationCustomer->fresh()->user_id);

            $duplicateUser = User::factory()->create(['email' => 'unique-constraint@example.test']);
            $barbershop->customers()->create(['user_id' => $duplicateUser->id, 'name' => 'One', 'email' => 'one@example.test']);
            try {
                $barbershop->customers()->create(['user_id' => $duplicateUser->id, 'name' => 'Two', 'email' => 'two@example.test']);
                $this->fail('The scoped unique index must reject duplicate non-null customer identities.');
            } catch (QueryException) {
                $this->assertSame(1, $barbershop->customers()->where('user_id', $duplicateUser->id)->count());
            }

            $this->assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
        } finally {
            while (DB::connection($connectionName)->transactionLevel() > 0) {
                DB::connection($connectionName)->rollBack();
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

    /** @param array<string, mixed> $attributes @return array<string, mixed> */
    private function sortedAttributes(array $attributes): array
    {
        ksort($attributes);

        return $attributes;
    }

    private function runParallelJoin(string $connectionName, string $schema, User $user, CustomerJoinIntent $intent, callable $parentOperation, ?string $expectedFailure): void
    {
        foreach (DB::getConnections() as $connection) {
            $connection->disconnect();
        }
        DB::purge($connectionName);
        $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        $this->assertNotFalse($sockets);
        $socket = null;
        $transactionOpen = false;
        $child = pcntl_fork();
        if ($child === -1) {
            foreach ($sockets as $socket) {
                if (is_resource($socket)) {
                    fclose($socket);
                }
            }
            $this->fail('Could not fork the PostgreSQL contender.');
        }

        if ($child === 0) {
            fclose($sockets[0]);
            stream_set_timeout($sockets[1], 15);
            try {
                DB::purge($connectionName);
                DB::setDefaultConnection($connectionName);
                if (DB::selectOne('SELECT current_schema() AS name')->name !== $schema) {
                    throw new \RuntimeException('Child connection escaped the scratch schema.');
                }
                DB::statement("SET statement_timeout = '10s'");
                Auth::loginUsingId($user->id);
                fwrite($sockets[1], DB::selectOne('SELECT pg_backend_pid() AS pid')->pid."\n");
                if (fgets($sockets[1]) !== "join\n") {
                    throw new \RuntimeException('Missing child join signal.');
                }
                try {
                    $customer = app(CustomerJoinService::class)->join(CustomerJoinIntent::fromToken($intent->token()));
                    fwrite($sockets[1], json_encode(['id' => $customer->id], JSON_THROW_ON_ERROR)."\n");
                    fclose($sockets[1]);
                    DB::disconnect();
                    exit(0);
                } catch (ValidationException $exception) {
                    fwrite($sockets[1], json_encode(['failure' => $exception->errors()['join'][0]], JSON_THROW_ON_ERROR)."\n");
                    fclose($sockets[1]);
                    DB::disconnect();
                    exit(0);
                }
            } catch (Throwable $exception) {
                fwrite($sockets[1], json_encode(['error' => $exception::class], JSON_THROW_ON_ERROR)."\n");
                fclose($sockets[1]);
                exit(1);
            }
        }

        fclose($sockets[1]);
        $socket = $sockets[0];
        stream_set_timeout($socket, 15);
        try {
            $childPid = (int) trim((string) fgets($socket));
            $this->assertGreaterThan(0, $childPid);
            $parentPid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
            DB::beginTransaction();
            $transactionOpen = true;
            $parentResult = $parentOperation();
            fwrite($socket, "join\n");
            $deadline = microtime(true) + 5;
            $blocked = 0;
            do {
                $blocked = (int) DB::connection('pgsql')->selectOne(
                    'SELECT count(*) AS blocked FROM unnest(pg_blocking_pids(?)) AS blocker(pid) WHERE pid = ?',
                    [$childPid, $parentPid],
                )->blocked;
            } while ($blocked === 0 && microtime(true) < $deadline);
            $this->assertSame(1, $blocked, 'Competing transaction must wait for the service or legacy writer lock.');
            DB::commit();
            $result = json_decode((string) fgets($socket), true, flags: JSON_THROW_ON_ERROR);
            if ($expectedFailure === null) {
                $this->assertSame($parentResult, $result['id']);
            } else {
                $this->assertSame($expectedFailure, $result['failure'] ?? null);
            }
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
        }
    }
}
