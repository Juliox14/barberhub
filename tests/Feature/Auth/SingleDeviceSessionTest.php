<?php

namespace Tests\Feature\Auth;

use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\User;
use App\Notifications\CustomerAccountEmailCode;
use App\Support\CustomerAuthContext;
use App\Support\CustomerInvitationService;
use App\Support\SingleDeviceSession;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SingleDeviceSessionTest extends TestCase
{
    use RefreshDatabase;

    private const TWO_FACTOR_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
    }

    public function test_transfer_requires_confirmation_then_rejects_old_browser_on_protected_request(): void
    {
        $user = $this->tenantUser();
        $oldSessionId = $this->loginAndGetSessionId($user);
        $oldOwnerToken = $user->fresh()->active_session_id;

        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user));
        $conflict->assertOk();
        $conflict->assertSee('Ya hay una sesión abierta');
        $conflict->assertSee('Salir');
        $conflict->assertSee('role="dialog"', false);
        $conflict->assertSee('aria-modal="true"', false);
        $newSessionId = $this->sessionIdFrom($conflict);
        Auth::forgetGuards();
        $this->assertGuest();

        $transfer = $this->browser($newSessionId)->post('/login/session-conflict/confirm');
        $transfer->assertRedirect();
        $newSessionId = $this->sessionIdFrom($transfer);

        Auth::forgetGuards();
        $this->competingBrowser(Str::random(40), $user, $oldOwnerToken)->assertRedirect('/login');
        $this->assertDatabaseHas('security_audit_logs', [
            'event' => 'security.session_revoked',
            'subject_id' => $user->id,
            'metadata' => '{"reason":"displaced_owner_token"}',
        ]);
        Auth::forgetGuards();
        $this->browser($newSessionId)->get('/profile')->assertOk();
    }

    public function test_cancelling_conflict_keeps_old_browser_usable_and_new_browser_guest(): void
    {
        $user = $this->tenantUser();
        $oldSessionId = $this->loginAndGetSessionId($user);
        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user));
        $newSessionId = $this->sessionIdFrom($conflict);

        $this->browser($newSessionId)->post('/login/session-conflict/cancel')->assertRedirect('/login');
        Auth::forgetGuards();
        $this->browser($newSessionId)->get('/profile')->assertRedirect('/login');
        Auth::forgetGuards();
        $this->browser($oldSessionId)->get('/profile')->assertOk();
    }

    public function test_invalid_password_does_not_disclose_conflict_and_clears_pending_confirmation(): void
    {
        $user = $this->tenantUser();
        $this->loginAndGetSessionId($user);
        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user));
        $guestSessionId = $this->sessionIdFrom($conflict);

        $response = $this->browser($guestSessionId)->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'incorrect',
        ]);
        $response->assertRedirect('/login');
        $this->assertSame(
            'El correo electrónico o la contraseña son incorrectos.',
            $response->getSession()->get('errors')->first('email'),
        );
        $this->browser($guestSessionId)->post('/login/session-conflict/confirm')->assertStatus(419);
    }

    public function test_malformed_login_attempt_clears_pending_confirmation(): void
    {
        $user = $this->tenantUser();
        $this->loginAndGetSessionId($user);
        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user));
        $guestSessionId = $this->sessionIdFrom($conflict);

        $this->browser($guestSessionId)->post('/login', ['email' => $user->email])->assertRedirect();
        $this->browser($guestSessionId)->post('/login/session-conflict/confirm')->assertStatus(419);
    }

    public function test_confirmation_rejects_forged_identity_without_disturbing_the_active_owner(): void
    {
        $user = $this->tenantUser();
        $oldSessionId = $this->loginAndGetSessionId($user);
        $attacker = User::factory()->create();

        $this->freshBrowser()->post('/login/session-conflict/confirm', ['user_id' => $attacker->id])->assertStatus(419);
        $this->browser($oldSessionId)->get('/profile')->assertOk();
    }

    public function test_expired_confirmation_is_rejected_without_changing_the_existing_session(): void
    {
        $user = $this->tenantUser();
        $oldSessionId = $this->loginAndGetSessionId($user);
        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user));
        $guestSessionId = $this->sessionIdFrom($conflict);

        $this->travel(11)->minutes();
        $this->browser($guestSessionId)->post('/login/session-conflict/confirm')->assertStatus(419);
        Auth::forgetGuards();
        $this->browser($oldSessionId)->get('/profile')->assertOk();
    }

    public function test_replayed_confirmation_is_rejected(): void
    {
        $user = $this->tenantUser();
        $this->loginAndGetSessionId($user);
        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user));
        $guestSessionId = $this->sessionIdFrom($conflict);

        $confirmed = $this->browser($guestSessionId)->post('/login/session-conflict/confirm');
        $confirmed->assertRedirect();
        Auth::forgetGuards();
        $this->browser($guestSessionId)->post('/login/session-conflict/confirm')->assertStatus(419);
    }

    public function test_password_change_after_conflict_rejects_pending_confirmation_without_transfer(): void
    {
        $user = $this->tenantUser();
        $oldSessionId = $this->loginAndGetSessionId($user);
        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user));
        $guestSessionId = $this->sessionIdFrom($conflict);
        $user->forceFill(['password' => Hash::make('changed-password')])->save();

        $this->browser($guestSessionId)->post('/login/session-conflict/confirm')->assertStatus(419);
        Auth::forgetGuards();
        $this->browser($oldSessionId)->get('/profile')->assertOk();
    }

    public function test_idle_session_does_not_block_valid_login_and_old_session_cannot_reclaim(): void
    {
        $user = $this->tenantUser();
        $oldSessionId = $this->loginAndGetSessionId($user);
        $this->travel(121)->minutes();

        $newLogin = $this->freshBrowser()->post('/login', $this->credentials($user));
        $newLogin->assertRedirect();
        $newSessionId = $this->sessionIdFrom($newLogin);
        Auth::forgetGuards();
        $this->browser($oldSessionId)->get('/profile')->assertRedirect('/login');
        Auth::forgetGuards();
        $this->browser($newSessionId)->get('/profile')->assertOk();
    }

    public function test_old_session_stays_rejected_after_replacement_logs_out(): void
    {
        $user = $this->tenantUser();
        $oldSessionId = $this->loginAndGetSessionId($user);
        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user));
        $newSessionId = $this->sessionIdFrom($conflict);
        $confirmed = $this->browser($newSessionId)->post('/login/session-conflict/confirm');
        $newSessionId = $this->sessionIdFrom($confirmed);

        $this->browser($newSessionId)->post('/logout');
        $this->travel(121)->minutes();
        Auth::forgetGuards();
        $this->browser($oldSessionId)->get('/profile')->assertRedirect('/login');
    }

    public function test_generic_registration_does_not_create_or_claim_a_user_session(): void
    {
        $response = $this->freshBrowser()->post('/register', [
            'name' => 'Nueva Clienta',
            'email' => 'racing-client@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $response->assertForbidden();
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'racing-client@example.com']);
    }

    public function test_invitation_registration_redirects_to_contextual_signup_without_creating_or_claiming_identity(): void
    {
        $barbershop = Barbershop::factory()->create();
        $issuer = User::factory()->create();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'invited-client@example.com']);
        $invitation = app(CustomerInvitationService::class)->issue($issuer, $barbershop, $customer, $customer->email);

        $response = $this->freshBrowser()->post(route('customer-invitations.register', $invitation['token'], false), [
            'name' => 'Clienta Invitada',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertIsString($location);
        $this->assertSame(route('customer.auth.register', ['barbershop' => $barbershop], false), parse_url($location, PHP_URL_PATH));
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertIsString($query['context'] ?? null);
        $context = app(CustomerAuthContext::class)->requireToken(
            $query['context'],
            $barbershop,
            [CustomerAuthContext::REGISTRATION],
        );
        $this->assertNull($context['user_id']);
        $this->assertDatabaseMissing('users', ['email' => $customer->email]);
        $this->assertNull($customer->fresh()->user_id);
        $this->assertNull($invitation['invitation']->fresh()->consumed_at);
        $this->assertGuest();
    }

    public function test_same_browser_can_continue_using_its_authenticated_session(): void
    {
        $user = $this->tenantUser();
        $sessionId = $this->loginAndGetSessionId($user);

        $this->browser($sessionId)->get('/profile')->assertOk();
    }

    public function test_normal_authenticated_request_renews_account_activity(): void
    {
        $user = $this->tenantUser();
        $sessionId = $this->loginAndGetSessionId($user);
        $previousActivity = $user->fresh()->active_session_at;
        $this->travel(1)->minutes();

        $this->browser($sessionId)->get('/profile')->assertOk();

        $this->assertTrue($user->fresh()->active_session_at->greaterThan($previousActivity));
    }

    public function test_contextual_two_factor_challenge_retains_its_shop_context(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'two_factor_secret' => self::TWO_FACTOR_SECRET,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_used_step' => null,
        ]);
        Customer::factory()->for($barbershop)->for($user)->create();
        $page = $this->freshBrowser()->get('/barbershops/'.$barbershop->slug.'/login')->assertOk();
        $context = $this->contextTokenFrom($page);

        $loginResponse = $this->browser($this->sessionIdFrom($page))->post('/barbershops/'.$barbershop->slug.'/login', [
            '_context' => $context,
            'email' => $user->email,
            'password' => 'password',
        ]);
        $loginResponse->assertRedirect(route('two-factor.challenge', ['context' => $context]))
            ->assertSessionHas(
                'two_factor.pending_login.customer.'.hash_hmac('sha256', $context, (string) config('app.key')),
                fn (array $pending): bool => $pending['context_token'] === $context
                    && $pending['session_id'] === $this->sessionIdFrom($loginResponse),
            );
        $challenge = $this->browser($this->sessionIdFrom($loginResponse))
            ->get('/two-factor/challenge?context='.$context)
            ->assertOk()
            ->assertSee('name="_context" value="'.$context.'"', false);

        $this->browser($this->sessionIdFrom($challenge))->post('/two-factor/challenge', [
            '_context' => $context,
            'code' => app(Google2FA::class)->getCurrentOtp(self::TWO_FACTOR_SECRET),
        ])->assertRedirect(route('customer.profile.show', $barbershop));

        $this->assertAuthenticatedAs($user);
    }

    public function test_contextual_session_transfer_requires_and_preserves_its_operation_context(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['email_verified_at' => now()]);
        Customer::factory()->for($barbershop)->for($user)->create();
        $user->forceFill(['active_session_id' => 'previous-browser', 'active_session_at' => now()])->save();
        $page = $this->freshBrowser()->get('/barbershops/'.$barbershop->slug.'/login')->assertOk();
        $context = $this->contextTokenFrom($page);
        $sessionId = $this->sessionIdFrom($page);
        $conflict = $this->browser($sessionId)->post('/barbershops/'.$barbershop->slug.'/login', [
            '_context' => $context,
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->assertSee('name="_context" value="'.$context.'"', false);

        $transfer = $this->browser($this->sessionIdFrom($conflict))->post('/login/session-conflict/confirm', [
            '_context' => $context,
        ]);

        $transfer->assertRedirect(route('customer.profile.show', $barbershop));
        $this->assertAuthenticatedAs($user);
    }

    public function test_contextual_registration_verifies_email_before_claiming_a_session(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $page = $this->get('/barbershops/'.$barbershop->slug.'/register')->assertOk();
        $contextToken = $this->contextTokenFrom($page);

        $this->post('/barbershops/'.$barbershop->slug.'/register', [
            '_context' => $contextToken,
            'name' => 'Nueva Clienta',
            'email' => 'nueva-clienta@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ])->assertRedirect();
        $user = User::query()->where('email', 'nueva-clienta@example.com')->firstOrFail();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->active_session_id);

        Notification::assertSentTo($user, CustomerAccountEmailCode::class, function (CustomerAccountEmailCode $notification) use ($barbershop, $contextToken, $user): bool {
            $this->post('/barbershops/'.$barbershop->slug.'/verify-email/confirm', [
                '_context' => $contextToken,
                'code' => $notification->code,
            ])->assertRedirect(route('customer.join.show', $barbershop));

            $this->assertAuthenticatedAs($user->fresh());
            $this->assertNotNull($user->fresh()->email_verified_at);
            $this->assertNotNull($user->fresh()->active_session_id);
            $this->assertDatabaseMissing('customers', ['user_id' => $user->id]);

            $joinPage = $this->get(route('customer.join.show', $barbershop))->assertOk();
            $matches = [];
            $this->assertSame(1, preg_match('/name="intent" value="([^"]+)"/', $joinPage->getContent(), $matches));
            $this->post(route('customer.join.store', $barbershop), ['intent' => $matches[1]])
                ->assertRedirect(route('customer.profile.show', $barbershop));

            $this->assertDatabaseHas('customers', [
                'barbershop_id' => $barbershop->id,
                'user_id' => $user->id,
            ]);

            return true;
        });
    }

    public function test_valid_remember_cookie_restores_the_current_owner_on_a_fresh_session(): void
    {
        $user = $this->tenantUser();
        $login = $this->login($user, remember: true);
        $rememberCookie = $login->getCookie($this->rememberCookieName());

        $response = $this->freshBrowser()->withCookie($this->rememberCookieName(), $rememberCookie->getValue())->get('/profile');

        $response->assertOk();
    }

    public function test_transfer_revokes_old_remember_cookie_and_issues_a_working_replacement(): void
    {
        $user = $this->tenantUser();
        $oldLogin = $this->login($user, remember: true);
        $oldRememberCookie = $oldLogin->getCookie($this->rememberCookieName());
        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user, remember: true));
        $pendingSessionId = $this->sessionIdFrom($conflict);
        $transfer = $this->browser($pendingSessionId)->post('/login/session-conflict/confirm');
        $newRememberCookie = $transfer->getCookie($this->rememberCookieName());

        $this->freshBrowser()->withCookie($this->rememberCookieName(), $oldRememberCookie->getValue())->get('/profile')->assertRedirect('/login');
        $this->freshBrowser()->withCookie($this->rememberCookieName(), $newRememberCookie->getValue())->get('/profile')->assertOk();
    }

    public function test_password_change_invalidates_old_browser_and_remember_cookie(): void
    {
        $user = $this->tenantUser();
        $login = $this->login($user, remember: true);
        $sessionId = $this->sessionIdFrom($login);
        $rememberCookie = $login->getCookie($this->rememberCookieName());
        $sessionVersion = (int) $user->fresh()->security_session_version;

        $this->browser($sessionId)->put('/password', [
            'current_password' => 'password',
            'password' => 'ReplacementPassword123!',
            'password_confirmation' => 'ReplacementPassword123!',
        ])->assertRedirect(route('login'));

        $this->assertSame($sessionVersion + 1, (int) $user->fresh()->security_session_version);
        Auth::forgetGuards();
        $this->browser($sessionId)->get('/profile')->assertRedirect('/login');
        $this->freshBrowser()
            ->withCookie($this->rememberCookieName(), $rememberCookie->getValue())
            ->get('/profile')
            ->assertRedirect('/login');
    }

    public function test_failed_login_and_changed_ip_do_not_revoke_the_active_owner(): void
    {
        $user = $this->tenantUser();
        $sessionId = $this->loginAndGetSessionId($user);

        $this->freshBrowser()->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/login');
        Auth::forgetGuards();
        $this->browser($sessionId)->withServerVariables(['REMOTE_ADDR' => '198.51.100.42'])
            ->get('/profile')
            ->assertOk();

        $this->assertDatabaseMissing('security_audit_logs', [
            'event' => 'security.session_revoked',
            'subject_id' => $user->id,
        ]);
    }

    public function test_cancelling_conflict_preserves_the_old_remember_cookie(): void
    {
        $user = $this->tenantUser();
        $oldLogin = $this->login($user, remember: true);
        $rememberCookie = $oldLogin->getCookie($this->rememberCookieName());
        $conflict = $this->freshBrowser()->post('/login', $this->credentials($user));

        $this->browser($this->sessionIdFrom($conflict))->post('/login/session-conflict/cancel')->assertRedirect('/login');
        $this->freshBrowser()->withCookie($this->rememberCookieName(), $rememberCookie->getValue())->get('/profile')->assertOk();
    }

    private function listenForCompetingSessionClaim(?string &$competingSessionId, ?string &$competingOwnerToken): void
    {
        Event::listen(Registered::class, function (Registered $event) use (&$competingSessionId, &$competingOwnerToken): void {
            $competingOwnerToken = Str::random(64);
            app(SingleDeviceSession::class)->claimAfterCredentials($event->user, $competingOwnerToken);
            $competingSessionId = Str::random(40);
        });
    }

    private function competingBrowser(?string $sessionId, User $user, ?string $ownerToken): TestResponse
    {
        $this->browser($sessionId);
        app('session')->driver()->setId($sessionId);

        return $this->withSession([
            Auth::guard('web')->getName() => $user->getAuthIdentifier(),
            SingleDeviceSession::OWNER_TOKEN_KEY => $ownerToken,
        ])->get('/profile');
    }

    private function tenantUser(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $barbershop = Barbershop::factory()->create();
        Membership::factory()->for($user)->for($barbershop)->create();

        return $user;
    }

    private function loginAndGetSessionId(User $user): string
    {
        return $this->sessionIdFrom($this->login($user));
    }

    private function login(User $user, bool $remember = false): TestResponse
    {
        $response = $this->freshBrowser()->post('/login', $this->credentials($user, $remember));
        $response->assertRedirect();

        return $response;
    }

    /** @return array{email: string, password: string, remember?: string} */
    private function credentials(User $user, bool $remember = false): array
    {
        return [
            'email' => $user->email,
            'password' => 'password',
            ...($remember ? ['remember' => 'on'] : []),
        ];
    }

    private function rememberCookieName(): string
    {
        return Auth::guard('web')->getRecallerName();
    }

    private function contextTokenFrom(TestResponse $response): string
    {
        $matches = [];
        $matched = preg_match('/name="_context" value="([A-Za-z0-9]{64})"/', $response->getContent(), $matches);
        $this->assertSame(1, $matched);

        return $matches[1];
    }

    private function sessionIdFrom(TestResponse $response): string
    {
        return $response->getCookie(config('session.cookie'))->getValue();
    }

    private function browser(string $sessionId): self
    {
        $this->resetBrowserSessionBindings();

        return $this->withCookie(config('session.cookie'), $sessionId);
    }

    private function freshBrowser(): self
    {
        $this->resetBrowserSessionBindings();

        return $this->withCookie(config('session.cookie'), Str::random(40));
    }

    private function resetBrowserSessionBindings(): void
    {
        Auth::forgetGuards();
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
    }
}
