<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\CustomerInvitation;
use App\Models\Service;
use App\Models\User;
use App\Notifications\CustomerAccountEmailCode;
use App\Support\CustomerInvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ContextualCustomerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invited_registration_verifies_identity_then_requires_explicit_confirmation(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $issuer = User::factory()->create();
        $customer = Customer::factory()->for($barbershop)->create([
            'name' => 'Historial previo',
            'email' => 'invitee@example.test',
            'phone' => '555-0102',
        ]);
        $barber = Barber::factory()->for($barbershop)->create();
        $service = Service::factory()->for($barbershop)->create();
        $appointment = Appointment::factory()->for($barbershop)->for($barber)->for($service)->for($customer)->create();
        $invitation = app(CustomerInvitationService::class)->issue($issuer, $barbershop, $customer, 'invitee@example.test');
        $token = $invitation['token'];

        $registrationRedirect = $this->get(route('customer-invitations.show', $token))->assertRedirect();
        $context = $this->contextFromLocation($registrationRedirect->headers->get('Location'));
        $registrationUrl = $registrationRedirect->headers->get('Location');
        $this->get($registrationUrl)
            ->assertOk()
            ->assertViewHas('contextToken', $context)
            ->assertSee('name="_context" value="'.$context.'"', false);

        $this->post(route('customer.auth.register.store', $barbershop), [
            '_context' => $context,
            'name' => 'Nombre de cuenta',
            'email' => 'invitee@example.test',
            'password' => 'CustomerPassword123!',
            'password_confirmation' => 'CustomerPassword123!',
        ])->assertRedirect(route('customer.auth.verification.notice', [
            'barbershop' => $barbershop,
            'context' => $context,
        ]));

        $user = User::query()->where('email', 'invitee@example.test')->sole();
        $this->assertNull($user->email_verified_at);
        $this->assertNull($customer->fresh()->user_id);
        $this->assertNull(CustomerInvitation::query()->sole()->consumed_at);
        $this->assertSame('Historial previo', $customer->fresh()->name);
        $this->assertSame('555-0102', $customer->fresh()->phone);

        $code = null;
        Notification::assertSentTo($user, CustomerAccountEmailCode::class, function (CustomerAccountEmailCode $notification) use (&$code): bool {
            $code = $notification->code;

            return true;
        });
        $this->assertIsString($code);
        $this->post(route('customer.auth.verification.verify', $barbershop), [
            '_context' => $context,
            'code' => $code,
        ])->assertRedirect(route('customer-invitations.show', ['token' => $token]));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull($customer->fresh()->user_id);
        $this->assertNull(CustomerInvitation::query()->sole()->consumed_at);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'customer_id' => $customer->id]);

        $this->get(route('customer-invitations.show', $token))->assertOk()->assertSee('Confirmar vinculación');
        $this->post(route('customer-invitations.accept', $token))
            ->assertRedirect(route('customer.profile.show', $barbershop));

        $this->assertSame($user->id, $customer->fresh()->user_id);
        $this->assertSame('Historial previo', $customer->fresh()->name);
        $this->assertSame('555-0102', $customer->fresh()->phone);
        $this->assertSame('invitee@example.test', $customer->fresh()->email);
        $this->assertNotNull(CustomerInvitation::query()->sole()->consumed_at);
        $this->assertSame(1, $user->fresh()->customers()->where('barbershop_id', $barbershop->id)->count());
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'customer_id' => $customer->id]);
    }

    public function test_invitation_registration_rejects_wrong_email_before_account_or_verification_creation(): void
    {
        Notification::fake();
        $barbershop = Barbershop::factory()->create();
        $issuer = User::factory()->create();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'invitee@example.test']);
        $invitation = app(CustomerInvitationService::class)->issue($issuer, $barbershop, $customer, 'invitee@example.test');
        $registrationRedirect = $this->get(route('customer-invitations.show', $invitation['token']))->assertRedirect();
        $context = $this->contextFromLocation($registrationRedirect->headers->get('Location'));

        $this->post(route('customer.auth.register.store', $barbershop), [
            '_context' => $context,
            'name' => 'Otra identidad',
            'email' => 'attacker@example.test',
            'password' => 'CustomerPassword123!',
            'password_confirmation' => 'CustomerPassword123!',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.test']);
        $this->assertNull($customer->fresh()->user_id);
        $this->assertNull(CustomerInvitation::query()->sole()->consumed_at);
        Notification::assertNothingSent();
    }

    private function contextFromLocation(string $location): string
    {
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertMatchesRegularExpression('/\A[A-Za-z0-9]{64}\z/', $query['context'] ?? '');

        return $query['context'];
    }
}
