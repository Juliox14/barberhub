<?php

namespace Tests\Feature;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Support\AccountEmail;
use App\Support\AccountLoginGuard;
use App\Support\SecurityAuditLogger;
use App\Support\SingleDeviceSession;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CanonicalUserEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_normalization_trims_and_lowercases_without_rewriting_provider_punctuation(): void
    {
        $this->assertSame('first.last+news@example.test', AccountEmail::normalize(" \tFirst.Last+News@Example.Test\n "));
    }

    public function test_user_email_is_canonical_when_assigned_and_persisted(): void
    {
        $user = User::factory()->make(['email' => '  Person+tag@Example.test  ']);

        $this->assertSame('person+tag@example.test', $user->email);

        $user->save();

        $this->assertSame('person+tag@example.test', $user->fresh()->email);
    }

    public function test_login_request_normalizes_and_authenticates_a_legacy_raw_email(): void
    {
        $attributes = User::factory()->raw(['email' => '  Legacy.User+tag@Example.test  ']);
        $id = DB::table('users')->insertGetId($attributes);
        $user = User::query()->findOrFail($id);
        $request = LoginRequest::create('/login', 'POST', [
            'email' => '  LEGACY.USER+TAG@EXAMPLE.TEST  ',
            'password' => 'password',
        ]);
        $request->setContainer(app());
        $request->setRedirector(app(Redirector::class));
        $request->setLaravelSession(app('session.store'));
        $request->validateResolved();

        $authenticatedUser = $request->authenticate(
            app(SingleDeviceSession::class),
            app(SecurityAuditLogger::class),
            app(AccountLoginGuard::class),
        );

        $this->assertSame($user->id, $authenticatedUser->id);
        $this->assertSame('legacy.user+tag@example.test', $request->string('email')->toString());
    }

    public function test_profile_request_rejects_canonical_duplicate_and_excludes_own_identity(): void
    {
        User::factory()->create(['email' => 'other@example.test']);
        $user = User::factory()->create(['email' => 'self@example.test']);

        $duplicateRequest = ProfileUpdateRequest::create('/profile', 'PATCH', [
            'name' => 'Updated Name',
            'email' => '  OTHER@EXAMPLE.TEST  ',
            'email_verified_at' => null,
        ]);
        $duplicateRequest->setUserResolver(static fn (): User => $user);
        $duplicateRequest->setContainer(app());
        $duplicateRequest->setRedirector(app(Redirector::class));

        try {
            $duplicateRequest->validateResolved();
            $this->fail('A canonical duplicate email must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
        }

        $sameIdentityRequest = ProfileUpdateRequest::create('/profile', 'PATCH', [
            'name' => 'Updated Name',
            'email' => '  SELF@EXAMPLE.TEST  ',
            'email_verified_at' => null,
        ]);
        $sameIdentityRequest->setUserResolver(static fn (): User => $user);
        $sameIdentityRequest->setContainer(app());
        $sameIdentityRequest->setRedirector(app(Redirector::class));
        $sameIdentityRequest->validateResolved();

        $this->assertSame('self@example.test', $sameIdentityRequest->validated()['email']);
        $this->assertArrayNotHasKey('email_verified_at', $sameIdentityRequest->validated());
    }

    public function test_lockout_counters_match_canonical_legacy_email_variants(): void
    {
        $attributes = User::factory()->raw(['email' => '  Legacy.Lockout@Example.test  ']);
        DB::table('users')->insert($attributes);
        $guard = app(AccountLoginGuard::class);

        foreach (range(1, 10) as $attempt) {
            $guard->recordFailedAttempt($attempt % 2 === 0
                ? 'legacy.lockout@example.test'
                : '  LEGACY.LOCKOUT@EXAMPLE.TEST  ');
        }

        $lockedUser = $guard->lockedUser('LeGaCy.LoCkOuT@Example.Test');

        $this->assertNotNull($lockedUser);
        $this->assertSame(10, (int) $lockedUser->login_failed_attempts);
        $this->assertNotNull($lockedUser->login_locked_until);
    }

    public function test_raw_differently_represented_duplicate_email_is_rejected_by_sqlite_unique_index(): void
    {
        User::factory()->create(['email' => 'identity@example.test']);
        $duplicate = User::factory()->raw(['email' => '  IDENTITY@EXAMPLE.TEST  ']);

        try {
            DB::table('users')->insert($duplicate);
            $this->fail('The normalized-email unique index must reject raw duplicate identities.');
        } catch (QueryException) {
            $this->assertSame(1, DB::table('users')->whereRaw('lower(trim(email)) = ?', ['identity@example.test'])->count());
        }
    }

    public function test_migration_preflight_rejects_legacy_collisions_without_changing_email_data(): void
    {
        DB::statement('DROP INDEX users_email_normalized_unique');
        DB::table('users')->insert(User::factory()->raw(['email' => 'Legacy@example.test']));
        DB::table('users')->insert(User::factory()->raw(['email' => ' legacy@EXAMPLE.test ']));
        $emailsBefore = DB::table('users')->orderBy('id')->pluck('email')->all();
        $migration = require database_path('migrations/2026_11_01_000000_add_normalized_email_uniqueness_to_users.php');

        try {
            $migration->up();
            $this->fail('The migration must require explicit resolution of pre-existing canonical collisions.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('1 collision group(s)', $exception->getMessage());
        }

        $this->assertSame($emailsBefore, DB::table('users')->orderBy('id')->pluck('email')->all());
    }
}
