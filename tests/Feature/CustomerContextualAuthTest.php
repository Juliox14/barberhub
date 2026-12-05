<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\User;
use App\Support\AccountEmail;
use App\Support\CustomerAuthContext;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomerContextualAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_login_and_registration_are_scoped_to_the_barbershop(): void
    {
        $barbershop = Barbershop::factory()->create(['name' => 'Corte Central']);

        $this->get('/barbershops/'.$barbershop->slug.'/login')
            ->assertOk()
            ->assertSee('Corte Central')
            ->assertSee('Iniciar sesión');

        $this->get('/barbershops/'.$barbershop->slug.'/register')
            ->assertOk()
            ->assertSee('Corte Central')
            ->assertSee('Crea tu cuenta')
            ->assertSee('Iniciar sesión');
    }

    public function test_generic_registration_is_only_a_safe_compatibility_redirect_and_post_cannot_create_accounts(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('El registro comienza en una barbería')
            ->assertDontSee('action="/register"', false);

        $response = $this->post('/register', [
            'name' => 'Cuenta sin contexto',
            'email' => 'unscoped@example.test',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $this->assertDatabaseMissing('users', ['email' => 'unscoped@example.test']);
        $this->assertTrue($response->isForbidden() || $response->isMethodNotAllowed());
    }

    public function test_contextual_customer_login_never_links_an_existing_guest_record(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create([
            'email' => 'existing@example.test',
            'email_verified_at' => now(),
        ]);
        $guestRecord = Customer::factory()->for($barbershop)->create([
            'email' => $user->email,
            'user_id' => null,
        ]);
        Membership::factory()->for($user)->for($barbershop)->create([
            'role' => Membership::ROLE_OWNER,
            'status' => Membership::STATUS_ACTIVE,
        ]);

        $loginPage = $this->get('/barbershops/'.$barbershop->slug.'/login')->assertOk();
        $context = $this->contextTokenFrom($loginPage);

        $response = $this->post('/barbershops/'.$barbershop->slug.'/login', [
            '_context' => $context,
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertNull($guestRecord->fresh()->user_id);
        $response->assertRedirect(route('public.booking.create', $barbershop, false));
    }

    public function test_contextual_login_sends_a_mixed_staff_customer_account_to_its_customer_profile(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create(['email_verified_at' => now()]);
        Membership::factory()->for($user)->for($barbershop)->create([
            'role' => Membership::ROLE_OWNER,
            'status' => Membership::STATUS_ACTIVE,
        ]);
        Customer::factory()->for($barbershop)->for($user)->create();
        $context = $this->contextTokenFrom($this->get('/barbershops/'.$barbershop->slug.'/login'));

        $response = $this->post('/barbershops/'.$barbershop->slug.'/login', [
            '_context' => $context,
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('customer.profile.show', $barbershop));
    }

    public function test_legacy_customer_membership_does_not_create_a_staff_dashboard_destination(): void
    {
        $user = User::factory()->create(['role' => 'client', 'email_verified_at' => now()]);
        $barbershop = Barbershop::factory()->create();
        Membership::factory()->for($user)->for($barbershop)->create([
            'role' => 'customer',
            'status' => Membership::STATUS_ACTIVE,
        ]);

        $this->login($user);
        $this->get('/dashboard')->assertRedirect(route('customer.access.show'));
        $this->get(route('customer.access.show'))
            ->assertOk()
            ->assertSee('Aún no tienes un espacio de cliente');
        $this->get('/barbershops/'.$barbershop->slug.'/dashboard')->assertForbidden();
    }

    public function test_customer_with_several_existing_profiles_gets_a_simple_selector(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $firstShop = Barbershop::factory()->create(['name' => 'Barbería A']);
        $secondShop = Barbershop::factory()->create(['name' => 'Barbería B']);
        Customer::factory()->for($firstShop)->for($user)->create();
        Customer::factory()->for($secondShop)->for($user)->create();

        $this->login($user);
        $this->get('/dashboard')->assertRedirect(route('customer.access.selector'));
        $this->get(route('customer.access.selector'))
            ->assertOk()
            ->assertSee('Tus barberías')
            ->assertSee('Barbería A')
            ->assertSee('Barbería B');
    }

    public function test_context_token_from_another_tab_cannot_change_the_barbershop(): void
    {
        $firstShop = Barbershop::factory()->create();
        $secondShop = Barbershop::factory()->create();
        $user = User::factory()->create(['email_verified_at' => now()]);
        $firstContext = $this->contextTokenFrom($this->get('/barbershops/'.$firstShop->slug.'/login'));
        $secondContext = $this->contextTokenFrom($this->get('/barbershops/'.$secondShop->slug.'/login'));

        $this->post('/barbershops/'.$firstShop->slug.'/login', [
            '_context' => $secondContext,
            'email' => $user->email,
            'password' => 'password',
        ])->assertStatus(419);

        $this->assertGuest();
    }

    public function test_inactive_shop_login_keeps_existing_customer_history_access(): void
    {
        $barbershop = Barbershop::factory()->create(['status' => Barbershop::STATUS_INACTIVE]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        Customer::factory()->for($barbershop)->for($user)->create();
        $context = $this->contextTokenFrom($this->get('/barbershops/'.$barbershop->slug.'/login'));

        $this->post('/barbershops/'.$barbershop->slug.'/login', [
            '_context' => $context,
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('customer.profile.show', $barbershop));
    }

    public function test_inactive_shop_login_does_not_offer_booking_or_join_to_unlinked_accounts(): void
    {
        $barbershop = Barbershop::factory()->create(['status' => Barbershop::STATUS_INACTIVE]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $context = $this->contextTokenFrom($this->get('/barbershops/'.$barbershop->slug.'/login'));

        $this->post('/barbershops/'.$barbershop->slug.'/login', [
            '_context' => $context,
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('customer.access.show'));

        $this->get('/barbershops/'.$barbershop->slug.'/join')->assertNotFound();
        $this->assertDatabaseMissing('customers', ['user_id' => $user->id]);
    }

    public function test_contextual_password_reset_link_preserves_its_barbershop_context_and_rotates_sessions(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create([
            'active_session_id' => 'previous-owner',
            'active_session_at' => now(),
            'security_session_version' => 4,
        ]);
        $page = $this->get('/barbershops/'.$barbershop->slug.'/forgot-password')->assertOk();
        $context = $this->contextTokenFrom($page);
        $this->post('/barbershops/'.$barbershop->slug.'/forgot-password', [
            '_context' => $context,
            'email' => $user->email,
        ])->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($barbershop, $context, $user): bool {
            $url = $notification->toMail($user)->actionUrl;
            $this->assertSame('/barbershops/'.$barbershop->slug.'/reset-password/'.$notification->token, parse_url($url, PHP_URL_PATH));
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $this->assertSame($context, $query['context'] ?? null);
            $resetPage = $this->get($url)->assertOk();
            $this->assertStringContainsString('name="_context" value="'.$context.'"', $resetPage->getContent());

            $this->post('/barbershops/'.$barbershop->slug.'/reset-password', [
                '_context' => $context,
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'ReplacementPassword123!',
                'password_confirmation' => 'ReplacementPassword123!',
            ])->assertRedirect(route('customer.auth.login', $barbershop));

            $this->assertTrue(Hash::check('ReplacementPassword123!', $user->fresh()->password));
            $this->assertNull($user->fresh()->active_session_id);
            $this->assertSame(5, (int) $user->fresh()->security_session_version);

            return true;
        });
    }

    public function test_contextual_password_reset_supports_legacy_raw_email_without_rewriting_it(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $rawEmail = '  Legacy.Customer.Reset@Example.test  ';
        $userId = DB::table('users')->insertGetId(User::factory()->raw(['email' => $rawEmail]));
        $user = User::query()->findOrFail($userId);
        $context = $this->contextTokenFrom($this->get('/barbershops/'.$barbershop->slug.'/forgot-password')->assertOk());

        $this->assertSame($rawEmail, DB::table('users')->where('id', $userId)->value('email'));
        $this->post('/barbershops/'.$barbershop->slug.'/forgot-password', [
            '_context' => $context,
            'email' => AccountEmail::normalize($rawEmail),
        ])->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($barbershop, $context, $rawEmail, $user, $userId): bool {
            $url = $notification->toMail($user)->actionUrl;
            $this->assertSame('/barbershops/'.$barbershop->slug.'/reset-password/'.$notification->token, parse_url($url, PHP_URL_PATH));
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $this->assertSame($context, $query['context'] ?? null);
            $this->get($url)->assertOk();
            $this->post('/barbershops/'.$barbershop->slug.'/reset-password', [
                '_context' => $context,
                'token' => $notification->token,
                'email' => AccountEmail::normalize($rawEmail),
                'password' => 'LegacyCustomerReset123!',
                'password_confirmation' => 'LegacyCustomerReset123!',
            ])->assertRedirect(route('customer.auth.login', $barbershop))->assertSessionHasNoErrors();

            $this->assertSame($rawEmail, DB::table('users')->where('id', $userId)->value('email'));
            $this->assertTrue(Hash::check('LegacyCustomerReset123!', $user->fresh()->password));

            return true;
        });
    }

    private function login(User $user): void
    {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect();
    }

    public function test_contextual_pages_preserve_matching_unbound_operation_contexts(): void
    {
        $barbershop = Barbershop::factory()->create();
        $contexts = app(CustomerAuthContext::class);
        $loginContext = $contexts->issue($barbershop, CustomerAuthContext::LOGIN);
        $registrationContext = $contexts->issue($barbershop, CustomerAuthContext::REGISTRATION);

        $loginPage = $this->get('/barbershops/'.$barbershop->slug.'/login?context='.$loginContext)->assertOk();
        $registrationPage = $this->get('/barbershops/'.$barbershop->slug.'/register?context='.$registrationContext)->assertOk();

        $this->assertSame($loginContext, $this->contextTokenFrom($loginPage));
        $this->assertSame($registrationContext, $this->contextTokenFrom($registrationPage));
        $this->assertNull($contexts->requireToken($loginContext, $barbershop, [CustomerAuthContext::LOGIN])['user_id']);
        $this->assertNull($contexts->requireToken($registrationContext, $barbershop, [CustomerAuthContext::REGISTRATION])['user_id']);
    }

    public function test_contextual_pages_reject_a_context_for_another_shop_or_operation(): void
    {
        $barbershop = Barbershop::factory()->create();
        $otherBarbershop = Barbershop::factory()->create();
        $contexts = app(CustomerAuthContext::class);
        $wrongShopContext = $contexts->issue($otherBarbershop, CustomerAuthContext::LOGIN);
        $wrongOperationContext = $contexts->issue($barbershop, CustomerAuthContext::REGISTRATION);

        $this->get('/barbershops/'.$barbershop->slug.'/login?context='.$wrongShopContext)->assertStatus(419);
        $this->get('/barbershops/'.$barbershop->slug.'/login?context='.$wrongOperationContext)->assertStatus(419);
    }

    private function contextTokenFrom(TestResponse $response): string
    {
        $matches = [];
        $matched = preg_match('/name="_context" value="([A-Za-z0-9]{64})"/', $response->getContent(), $matches);
        $this->assertSame(1, $matched);

        return $matches[1];
    }
}
