<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\CustomerInvitation;
use App\Models\User;
use App\Notifications\CustomerAccountEmailCode;
use App\Support\CustomerAuthContext;
use App\Support\CustomerInvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomerAccountVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_contextual_signup_requires_its_own_account_code_before_verification(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create(['name' => 'Barbería Norte']);
        $page = $this->get('/barbershops/'.$barbershop->slug.'/register')->assertOk();
        $context = $this->contextTokenFrom($page);

        $this->post('/barbershops/'.$barbershop->slug.'/register', [
            '_context' => $context,
            'name' => 'Cliente Nueva',
            'email' => 'nueva@example.test',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ])->assertRedirect();

        $user = User::query()->where('email', 'nueva@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseMissing('customers', ['user_id' => $user->id]);
        Notification::assertSentTo($user, CustomerAccountEmailCode::class);
    }

    public function test_account_code_from_one_shop_cannot_verify_a_different_operation_context(): void
    {
        Notification::fake();
        $firstShop = Barbershop::factory()->create();
        $secondShop = Barbershop::factory()->create();
        $user = User::factory()->unverified()->create();
        $firstContext = $this->contextTokenFrom($this->get('/barbershops/'.$firstShop->slug.'/login'));

        $this->post('/barbershops/'.$firstShop->slug.'/login', [
            '_context' => $firstContext,
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect();
        $secondContext = app(CustomerAuthContext::class)->issue($secondShop, CustomerAuthContext::LOGIN);
        app(CustomerAuthContext::class)->bindUser($secondContext, $secondShop, $user);

        Notification::assertSentTo($user, CustomerAccountEmailCode::class, function (CustomerAccountEmailCode $notification) use ($secondShop, $secondContext): bool {
            $this->post('/barbershops/'.$secondShop->slug.'/verify-email/confirm', [
                '_context' => $secondContext,
                'code' => $notification->code,
            ])->assertSessionHasErrors('code');

            return true;
        });

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_unverified_existing_customer_can_verify_before_reaching_their_profile(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->unverified()->create();
        $customer = Customer::factory()->for($barbershop)->for($user)->create([
            'email' => $user->email,
            'name' => 'Historial conservado',
        ]);

        $login = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect();
        $location = $login->headers->get('Location');
        $this->assertIsString($location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $context = $query['context'] ?? null;
        $this->assertIsString($context);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertSame('Historial conservado', $customer->fresh()->name);
        $this->assertSame($user->id, $customer->fresh()->user_id);

        Notification::assertSentTo($user, CustomerAccountEmailCode::class, function (CustomerAccountEmailCode $notification) use ($barbershop, $context, $user, $customer): bool {
            $this->post('/barbershops/'.$barbershop->slug.'/verify-email/confirm', [
                '_context' => $context,
                'code' => $notification->code,
            ])->assertRedirect(route('customer.profile.show', $barbershop));

            $this->assertNotNull($user->fresh()->email_verified_at);
            $this->assertSame($user->id, $customer->fresh()->user_id);
            $this->assertSame('Historial conservado', $customer->fresh()->name);

            return true;
        });
    }

    public function test_expired_account_verification_code_does_not_mark_the_email_verified(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->unverified()->create();
        $context = $this->contextTokenFrom($this->get('/barbershops/'.$barbershop->slug.'/login'));

        $this->post('/barbershops/'.$barbershop->slug.'/login', [
            '_context' => $context,
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->travel(11)->minutes();
        Notification::assertSentTo($user, CustomerAccountEmailCode::class, function (CustomerAccountEmailCode $notification) use ($barbershop, $context): bool {
            $this->post('/barbershops/'.$barbershop->slug.'/verify-email/confirm', [
                '_context' => $context,
                'code' => $notification->code,
            ])->assertSessionHasErrors('code');

            return true;
        });

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_five_wrong_codes_exhaust_the_contextual_challenge(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->unverified()->create();
        $context = $this->contextTokenFrom($this->get('/barbershops/'.$barbershop->slug.'/login'));

        $this->post('/barbershops/'.$barbershop->slug.'/login', [
            '_context' => $context,
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect();

        Notification::assertSentTo($user, CustomerAccountEmailCode::class, function (CustomerAccountEmailCode $notification) use ($barbershop, $context): bool {
            $wrongCode = $notification->code === '000000' ? '111111' : '000000';
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $this->post('/barbershops/'.$barbershop->slug.'/verify-email/confirm', [
                    '_context' => $context,
                    'code' => $wrongCode,
                ])->assertSessionHasErrors('code');
            }

            $this->post('/barbershops/'.$barbershop->slug.'/verify-email/confirm', [
                '_context' => $context,
                'code' => $notification->code,
            ])->assertSessionHasErrors('code');

            return true;
        });

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_contextual_signup_accepts_the_exact_attached_invitation_after_verification(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $issuer = User::factory()->create(['email_verified_at' => now()]);
        $targetCustomer = Customer::factory()->for($barbershop)->create([
            'email' => 'invited@example.test',
            'user_id' => null,
        ]);
        $unrelatedMatch = Customer::factory()->for($barbershop)->create([
            'email' => 'invited@example.test',
            'user_id' => null,
        ]);
        $issued = app(CustomerInvitationService::class)->issue($issuer, $barbershop, $targetCustomer, 'invited@example.test');
        $context = app(CustomerAuthContext::class)->issue($barbershop, CustomerAuthContext::REGISTRATION);
        app(CustomerAuthContext::class)->attachInvitationIntent($context, $issued['token']);
        $page = $this->get('/barbershops/'.$barbershop->slug.'/register?context='.$context)->assertOk();
        $this->assertSame($context, $this->contextTokenFrom($page));

        $this->post('/barbershops/'.$barbershop->slug.'/register', [
            '_context' => $context,
            'name' => 'Cuenta Invitada',
            'email' => ' INVITED@EXAMPLE.TEST ',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ])->assertRedirect();
        $user = User::query()->where('email', 'invited@example.test')->firstOrFail();

        Notification::assertSentTo($user, CustomerAccountEmailCode::class, function (CustomerAccountEmailCode $notification) use ($barbershop, $context, $issued, $targetCustomer, $unrelatedMatch, $user): bool {
            $this->post('/barbershops/'.$barbershop->slug.'/verify-email/confirm', [
                '_context' => $context,
                'code' => $notification->code,
            ])->assertRedirect(route('customer-invitations.show', ['token' => $issued['token']]));

            $this->assertNotNull($user->fresh()->email_verified_at);
            $this->assertNull($targetCustomer->fresh()->user_id);
            $this->assertNull($unrelatedMatch->fresh()->user_id);
            $this->assertNull(CustomerInvitation::query()->findOrFail($issued['invitation']->id)->consumed_at);

            return true;
        });
    }

    public function test_invitation_signup_rejects_a_different_email_without_mutating_identity_or_history(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $issuer = User::factory()->create(['email_verified_at' => now()]);
        $customer = Customer::factory()->for($barbershop)->create([
            'email' => 'invited@example.test',
            'user_id' => null,
        ]);
        $issued = app(CustomerInvitationService::class)->issue($issuer, $barbershop, $customer, 'invited@example.test');
        $context = app(CustomerAuthContext::class)->issue($barbershop, CustomerAuthContext::REGISTRATION);
        app(CustomerAuthContext::class)->attachInvitationIntent($context, $issued['token']);
        $this->get('/barbershops/'.$barbershop->slug.'/register?context='.$context)->assertOk();
        $usersBefore = User::query()->count();
        $customersBefore = Customer::query()->count();
        $invitationsBefore = CustomerInvitation::query()->count();

        $response = $this->post('/barbershops/'.$barbershop->slug.'/register', [
            '_context' => $context,
            'name' => 'Cuenta con otro correo',
            'email' => 'different@example.test',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $response->assertRedirect(route('customer.auth.register', [
            'barbershop' => $barbershop,
            'context' => $context,
        ]));
        $response->assertSessionHasErrors('email');
        $this->assertSame($usersBefore, User::query()->count());
        $this->assertSame($customersBefore, Customer::query()->count());
        $this->assertSame($invitationsBefore, CustomerInvitation::query()->count());
        $this->assertNull($customer->fresh()->user_id);
        $this->assertNull($issued['invitation']->fresh()->consumed_at);
        Notification::assertNothingSent();
    }

    private function contextTokenFrom(TestResponse $response): string
    {
        $matches = [];
        $matched = preg_match('/name="_context" value="([A-Za-z0-9]{64})"/', $response->getContent(), $matches);
        $this->assertSame(1, $matched);

        return $matches[1];
    }
}
