<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\CustomerInvitation;
use App\Models\Membership;
use App\Models\Service;
use App\Models\User;
use App\Notifications\CustomerHistoryInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class CustomerInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_issue_a_personal_invitation_without_changing_customer_or_appointment_history(): void
    {
        $this->freezeTime();
        Notification::fake();
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'client@example.com']);
        $appointment = $this->appointmentFor($barbershop, $customer);

        $response = $this->actingAs($owner)->post($this->issueUrl($barbershop, $customer), [
            'email' => 'client@example.com',
        ]);

        $response->assertRedirect(route('tenant.customers.index', $barbershop, false));
        $response->assertSessionHas('invitation_url');
        $response->assertSessionHas('invitation_customer_id', $customer->id);
        $response->assertSessionHas('status', 'Invitación enviada a client@example.com. El enlace vence en 48 horas.');
        $customer->refresh();
        $this->assertNull($customer->user_id);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'customer_id' => $customer->id]);
        $this->assertSame(1, $barbershop->customers()->count());
        $invitation = CustomerInvitation::query()->firstOrFail();
        $this->assertSame(now()->addHours(48)->toDateTimeString(), $invitation->expires_at->toDateTimeString());
        $invitationUrl = $response->getSession()->get('invitation_url');
        $this->assertSame(hash('sha256', basename($invitationUrl)), $invitation->token_hash);
        Notification::assertSentOnDemand(CustomerHistoryInvitation::class, function ($notification, $channels, $notifiable) use ($invitationUrl, $barbershop): bool {
            $mail = $notification->toMail($notifiable);

            return $notifiable->routes['mail'] === 'client@example.com'
                && $channels === ['mail']
                && $mail->actionUrl === $invitationUrl
                && str_contains($mail->subject, $barbershop->name)
                && str_contains(implode(' ', $mail->introLines), '48 horas');
        });
        Notification::assertSentOnDemandTimes(CustomerHistoryInvitation::class, 1);
        $this->get(route('tenant.customers.index', $barbershop, false))
            ->assertOk()
            ->assertSee($invitationUrl)
            ->assertSee('Copiar enlace');
    }

    public function test_barber_can_issue_only_for_a_customer_in_their_own_appointment_history(): void
    {
        $barbershop = Barbershop::factory()->create();
        [$barberUser, $barber] = $this->barberContext($barbershop);
        $ownedCustomer = Customer::factory()->for($barbershop)->create();
        $otherCustomer = Customer::factory()->for($barbershop)->create();
        $this->appointmentFor($barbershop, $ownedCustomer, $barber);
        $this->appointmentFor($barbershop, $otherCustomer);

        $this->actingAs($barberUser)
            ->post($this->issueUrl($barbershop, $ownedCustomer), ['email' => 'owned@example.com'])
            ->assertRedirect(route('tenant.appointments.index', $barbershop, false));

        $this->actingAs($barberUser)
            ->post($this->issueUrl($barbershop, $otherCustomer), ['email' => 'other@example.com'])
            ->assertForbidden();

        $this->assertDatabaseCount('customer_invitations', 1);
    }

    public function test_issuer_cannot_access_another_tenant_customer_or_issue_for_an_unrelated_tenant(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $otherBarbershop = Barbershop::factory()->create();
        $foreignCustomer = Customer::factory()->for($otherBarbershop)->create();

        $this->actingAs($owner)
            ->post($this->issueUrl($barbershop, $foreignCustomer), ['email' => 'foreign@example.com'])
            ->assertNotFound();

        $this->actingAs($owner)
            ->post($this->issueUrl($otherBarbershop, $foreignCustomer), ['email' => 'foreign@example.com'])
            ->assertForbidden();

        $this->assertDatabaseCount('customer_invitations', 0);
        $this->assertNull($foreignCustomer->fresh()->user_id);
    }

    public function test_active_tenant_administrator_can_issue_a_customer_invitation(): void
    {
        $barbershop = Barbershop::factory()->create();
        $administrator = User::factory()->create();
        Membership::factory()->for($administrator)->for($barbershop)->create(['role' => Membership::ROLE_ADMIN]);
        $customer = Customer::factory()->for($barbershop)->create();

        $this->actingAs($administrator)
            ->post($this->issueUrl($barbershop, $customer), ['email' => 'admin-invite@example.com'])
            ->assertRedirect(route('tenant.customers.index', $barbershop, false));

        $this->assertDatabaseHas('customer_invitations', [
            'barbershop_id' => $barbershop->id,
            'customer_id' => $customer->id,
            'issued_by' => $administrator->id,
            'email' => 'admin-invite@example.com',
        ]);
    }

    public function test_unauthenticated_issuer_is_redirected_to_login(): void
    {
        [$barbershop] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create();

        $this->post($this->issueUrl($barbershop, $customer), ['email' => 'client@example.com'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('customer_invitations', 0);
    }

    public function test_existing_account_login_returns_to_confirmation_and_explicit_acceptance_preserves_history(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'client@example.com']);
        $appointment = $this->appointmentFor($barbershop, $customer);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $token = basename($invitationUrl);
        $user = User::factory()->create(['email' => 'client@example.com', 'password' => 'customer-password']);

        $loginResponse = $this->actingAsGuest()->get($invitationUrl)->assertRedirect();
        $this->assertSame(route('customer.auth.login', $barbershop, false), parse_url($loginResponse->headers->get('Location'), PHP_URL_PATH));
        parse_str((string) parse_url($loginResponse->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertMatchesRegularExpression('/\\A[A-Za-z0-9]{64}\\z/', $query['context'] ?? '');

        $this->actingAs($user)->get($invitationUrl)->assertOk()->assertSee('Confirmar vinculación');
        $this->assertNull($customer->fresh()->user_id);
        $this->assertNull(CustomerInvitation::query()->firstOrFail()->consumed_at);

        $this->actingAs($user)->post($invitationUrl.'/accept')
            ->assertRedirect(route('customer.profile.show', $barbershop))
            ->assertSessionHas('status', 'Tu cuenta quedó vinculada con el historial de '.$customer->name.'.');

        $this->assertSame($user->id, $customer->fresh()->user_id);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'customer_id' => $customer->id]);
        $this->assertSame(1, $customer->appointments()->count());
        $this->post($invitationUrl.'/accept')->assertGone();
        $this->assertSame($user->id, $customer->fresh()->user_id);
        $this->assertSame(64, strlen($token));
    }

    public function test_guest_invitation_uses_contextual_registration_without_creating_or_linking_an_account(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'newclient@example.com']);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $before = $customer->fresh()->getAttributes();

        $response = $this->actingAsGuest()->get($invitationUrl);

        $response->assertRedirect();
        $this->assertSame(route('customer.auth.register', $barbershop, false), parse_url($response->headers->get('Location'), PHP_URL_PATH));
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertMatchesRegularExpression('/\\A[A-Za-z0-9]{64}\\z/', $query['context'] ?? '');
        $this->assertGuest();
        $this->assertSame(0, User::query()->where('email', 'newclient@example.com')->count());
        $this->assertSame($before, $customer->fresh()->getAttributes());
        $this->assertNull(CustomerInvitation::query()->firstOrFail()->consumed_at);
    }

    public function test_guest_cannot_create_an_account_directly_from_an_invitation_link(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create([
            'name' => 'Cliente Original',
            'phone' => '555-0142',
            'email' => 'newclient@example.com',
        ]);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $customerBefore = $customer->fresh()->getAttributes();
        $invitationBefore = CustomerInvitation::query()->firstOrFail()->getAttributes();
        $usersBefore = User::query()->count();

        $response = $this->actingAsGuest()->get($invitationUrl)->assertRedirect();
        $this->assertSame(route('customer.auth.register', $barbershop, false), parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $this->assertGuest();
        $this->assertSame($usersBefore, User::query()->count());
        $this->assertSame($customerBefore, $customer->fresh()->getAttributes());
        $this->assertSame($invitationBefore, CustomerInvitation::query()->firstOrFail()->getAttributes());
    }

    public function test_invitation_registration_endpoint_never_creates_accounts_or_mutates_customer_history(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create([
            'name' => 'Nombre anterior',
            'phone' => '555-0101',
            'email' => 'old@example.com',
        ]);
        $appointment = $this->appointmentFor($barbershop, $customer);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $customerBefore = $customer->fresh()->getAttributes();
        $invitationBefore = CustomerInvitation::query()->firstOrFail()->getAttributes();
        $usersBefore = User::query()->count();

        $this->actingAsGuest()->post($invitationUrl.'/register', [
            'name' => 'Attacker',
            'phone' => '555-0199',
            'email' => 'attacker@example.com',
            'role' => 'owner',
            'is_platform_admin' => true,
            'email_verified_at' => now()->toDateTimeString(),
            'password' => 'CustomerPassword123!',
            'password_confirmation' => 'CustomerPassword123!',
        ])->assertRedirect();

        $this->assertGuest();
        $this->assertSame($usersBefore, User::query()->count());
        $this->assertSame($customerBefore, $customer->fresh()->getAttributes());
        $this->assertSame($invitationBefore, CustomerInvitation::query()->firstOrFail()->getAttributes());
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'customer_id' => $customer->id]);
    }

    public function test_authenticated_wrong_account_gets_a_safe_switch_instead_of_invitation_access(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create([
            'name' => 'Cliente objetivo',
            'phone' => '555-0111',
            'email' => 'target@example.com',
        ]);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $otherUser = User::factory()->create(['email' => 'other@example.com']);
        $usersBefore = User::query()->count();
        $customerBefore = $customer->fresh()->getAttributes();
        $invitationBefore = CustomerInvitation::query()->firstOrFail()->getAttributes();

        $this->actingAs($otherUser)->get($invitationUrl)
            ->assertOk()
            ->assertSee('Cambia de cuenta')
            ->assertDontSee('Cliente objetivo');
        $this->post($invitationUrl.'/register', [
            'name' => 'Cuenta no autorizada',
            'password' => 'customer-password',
            'password_confirmation' => 'customer-password',
        ])->assertRedirect($invitationUrl);

        $this->assertAuthenticatedAs($otherUser);
        $this->assertSame($usersBefore, User::query()->count());
        $this->assertSame($customerBefore, $customer->fresh()->getAttributes());
        $this->assertSame($invitationBefore, CustomerInvitation::query()->firstOrFail()->getAttributes());
    }

    public function test_legacy_invitation_registration_cannot_clear_historical_customer_phone(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create([
            'phone' => '555-0155',
            'email' => 'clear-phone@example.com',
        ]);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $customerBefore = $customer->fresh()->getAttributes();

        $this->actingAsGuest()->post($invitationUrl.'/register', [
            'name' => $customer->name,
            'phone' => '',
            'password' => 'CustomerPassword123!',
            'password_confirmation' => 'CustomerPassword123!',
        ])->assertRedirect();

        $this->assertSame($customerBefore, $customer->fresh()->getAttributes());
        $this->assertSame(0, User::query()->where('email', 'clear-phone@example.com')->count());
    }

    public function test_legacy_invitation_registration_ignores_untrusted_identity_and_preserves_invitation(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'target@example.com']);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $customerBefore = $customer->fresh()->getAttributes();
        $invitationBefore = CustomerInvitation::query()->firstOrFail()->getAttributes();
        $usersBefore = User::query()->count();

        $this->actingAsGuest()->post($invitationUrl.'/register', [
            'name' => 'No escribir',
            'email' => 'attacker@example.com',
            'phone' => '555-0200',
            'password' => 'CustomerPassword123!',
            'password_confirmation' => 'CustomerPassword123!',
        ])->assertRedirect();

        $this->assertSame($usersBefore, User::query()->count());
        $this->assertSame($customerBefore, $customer->fresh()->getAttributes());
        $this->assertSame($invitationBefore, CustomerInvitation::query()->firstOrFail()->getAttributes());
    }

    public function test_unverified_account_cannot_accept_or_consume_invitation(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'target@example.com']);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $unverifiedUser = User::factory()->unverified()->create(['email' => 'target@example.com']);

        $this->actingAs($unverifiedUser)->post($invitationUrl.'/accept')->assertForbidden();

        $this->assertNull($customer->fresh()->user_id);
        $this->assertNull(CustomerInvitation::query()->firstOrFail()->consumed_at);
    }

    public function test_wrong_logged_in_email_cannot_accept_or_consume_invitation(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'target@example.com']);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $otherUser = User::factory()->create(['email' => 'other@example.com']);
        $originalAttributes = $customer->fresh()->getAttributes();

        $this->actingAs($otherUser)->get($invitationUrl)
            ->assertOk()
            ->assertSee('Cambia de cuenta')
            ->assertDontSee('Cliente objetivo');
        $this->actingAs($otherUser)->post($invitationUrl.'/accept')->assertForbidden();

        $this->assertSame($originalAttributes, $customer->fresh()->getAttributes());
        $this->assertNull(CustomerInvitation::query()->firstOrFail()->consumed_at);
    }

    public function test_invitation_target_ambiguity_fails_closed_without_linking_either_customer(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $target = Customer::factory()->for($barbershop)->create(['email' => 'ambiguous-invite@example.com']);
        $other = Customer::factory()->for($barbershop)->create(['email' => 'AMBIGUOUS-INVITE@example.com']);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $target);
        $user = User::factory()->create(['email' => 'ambiguous-invite@example.com']);
        $targetBefore = $target->fresh()->getAttributes();
        $otherBefore = $other->fresh()->getAttributes();

        $this->actingAs($user)->from($invitationUrl)->post($invitationUrl.'/accept')
            ->assertRedirect($invitationUrl)
            ->assertSessionHasErrors('invitation');

        $this->assertSame($targetBefore, $target->fresh()->getAttributes());
        $this->assertSame($otherBefore, $other->fresh()->getAttributes());
        $this->assertNull(CustomerInvitation::query()->sole()->consumed_at);
    }

    public function test_expired_invitation_cannot_be_viewed_or_accepted_and_does_not_change_customer(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'expired@example.com']);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $user = User::factory()->create(['email' => 'expired@example.com']);
        $before = $customer->fresh()->getAttributes();
        $this->travel(49)->hours();

        $this->actingAs($user)->get($invitationUrl)->assertGone();
        $this->actingAs($user)->post($invitationUrl.'/accept')->assertGone();

        $this->assertSame($before, $customer->fresh()->getAttributes());
        $this->assertDatabaseCount('customer_invitations', 1);
        $this->assertNull(CustomerInvitation::query()->firstOrFail()->consumed_at);
    }

    public function test_already_linked_customer_identity_cannot_be_replaced_or_consume_invitation(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $originalUser = User::factory()->create(['email' => 'original@example.com']);
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'target@example.com']);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $customer->update(['user_id' => $originalUser->id]);
        $targetUser = User::factory()->create(['email' => 'target@example.com']);
        $before = $customer->fresh()->getAttributes();

        $this->actingAs($targetUser)->get($invitationUrl)->assertConflict();
        $this->actingAs($targetUser)->post($invitationUrl.'/accept')->assertConflict();

        $this->assertSame($before, $customer->fresh()->getAttributes());
        $this->assertSame($originalUser->id, $customer->fresh()->user_id);
        $this->assertNull(CustomerInvitation::query()->firstOrFail()->consumed_at);
    }

    public function test_existing_account_collision_after_guest_form_open_preserves_account_and_requires_login_and_confirmation(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'target@example.com']);
        $appointment = $this->appointmentFor($barbershop, $customer);
        $invitationUrl = $this->issueInvitation($owner, $barbershop, $customer);
        $this->actingAsGuest()->get($invitationUrl)->assertRedirect();
        $existingUser = User::factory()->create(['email' => 'target@example.com', 'password' => 'existing-password']);
        $passwordHash = $existingUser->getAuthPassword();
        $customerBefore = $customer->fresh()->getAttributes();
        $invitationBefore = CustomerInvitation::query()->firstOrFail()->getAttributes();

        $loginResponse = $this->post($invitationUrl.'/register', [
            'name' => 'No reemplazar',
            'phone' => '555-0300',
            'password' => 'CustomerPassword123!',
            'password_confirmation' => 'CustomerPassword123!',
        ])->assertRedirect();
        $this->assertSame(route('customer.auth.login', $barbershop, false), parse_url($loginResponse->headers->get('Location'), PHP_URL_PATH));

        $this->assertGuest();
        $this->assertSame($passwordHash, $existingUser->fresh()->getAuthPassword());
        $this->assertSame(1, User::query()->where('email', 'target@example.com')->count());
        $this->assertSame($customerBefore, $customer->fresh()->getAttributes());
        $this->assertSame($invitationBefore, CustomerInvitation::query()->firstOrFail()->getAttributes());
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'customer_id' => $customer->id]);

        $this->actingAs($existingUser)->get($invitationUrl)->assertOk()->assertSee('Confirmar vinculación');
        $this->assertNull($customer->fresh()->user_id);
        $this->assertNull(CustomerInvitation::query()->firstOrFail()->consumed_at);

        $this->actingAs($existingUser)->post($invitationUrl.'/accept')->assertRedirect(route('customer.profile.show', $barbershop));
        $this->assertSame($existingUser->id, $customer->fresh()->user_id);
        $this->assertSame($passwordHash, $existingUser->fresh()->getAuthPassword());
    }

    public function test_explicit_linkage_keeps_separate_customer_records_across_barbershops(): void
    {
        $existingUser = User::factory()->create(['email' => 'client@example.com']);
        $firstBarbershop = Barbershop::factory()->create();
        $firstCustomer = Customer::factory()->for($firstBarbershop)->create(['user_id' => $existingUser->id]);
        $firstAppointment = $this->appointmentFor($firstBarbershop, $firstCustomer);
        [$secondBarbershop, $owner] = $this->ownerContext();
        $secondCustomer = Customer::factory()->for($secondBarbershop)->create([
            'name' => $firstCustomer->name,
            'email' => 'client@example.com',
        ]);
        $secondAppointment = $this->appointmentFor($secondBarbershop, $secondCustomer);
        $invitationUrl = $this->issueInvitation($owner, $secondBarbershop, $secondCustomer);

        $this->actingAs($existingUser)
            ->get($invitationUrl)
            ->assertOk()
            ->assertSee('Confirmar vinculación');
        $this->assertNull($secondCustomer->fresh()->user_id);
        $this->actingAs($existingUser)->post($invitationUrl.'/accept')->assertRedirect(route('customer.profile.show', $secondBarbershop));

        $this->assertSame($existingUser->id, $firstCustomer->fresh()->user_id);
        $this->assertSame($existingUser->id, $secondCustomer->fresh()->user_id);
        $this->assertDatabaseHas('appointments', ['id' => $firstAppointment->id, 'customer_id' => $firstCustomer->id]);
        $this->assertDatabaseHas('appointments', ['id' => $secondAppointment->id, 'customer_id' => $secondCustomer->id]);
        $this->assertSame(2, $existingUser->fresh()->customers()->count());
    }

    public function test_invitations_move_from_agenda_to_unregistered_customers_in_the_directory(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => null]);
        $registered = Customer::factory()->for($barbershop)->for(User::factory())->create();

        $this->actingAs($owner)
            ->get(route('tenant.appointments.index', $barbershop, false))
            ->assertOk()
            ->assertDontSee('Vincular historial de clientes')
            ->assertDontSee($this->issueUrl($barbershop, $customer), false);

        $this->get(route('tenant.customers.index', $barbershop, false))
            ->assertOk()
            ->assertSee('Registrado')
            ->assertSee('Sin registrar')
            ->assertSee('class="absolute inset-0 bg-black/65"', false)
            ->assertDontSee('bg-gray-500 opacity-75', false)
            ->assertSee('Invitar')
            ->assertSee('invitation-email-'.$customer->id, false)
            ->assertSee($this->issueUrl($barbershop, $customer), false)
            ->assertDontSee($this->issueUrl($barbershop, $registered), false);
    }

    public function test_standard_modals_keep_their_existing_backdrop_when_no_override_is_requested(): void
    {
        $html = Blade::render('<x-modal name="account-dialog"><p>Account dialog</p></x-modal>');

        $this->assertStringContainsString('class="absolute inset-0 bg-barvelio-dark opacity-75"', $html);
        $this->assertStringNotContainsString('bg-black/65', $html);
    }

    public function test_invitation_keeps_the_directory_page_and_sort_so_the_result_modal_remains_visible(): void
    {
        Notification::fake();
        [$barbershop, $owner] = $this->ownerContext();
        Customer::factory()->count(15)->for($barbershop)->create(['name' => 'Ana']);
        $customer = Customer::factory()->for($barbershop)->create(['name' => 'Zoe']);
        $query = '?customers_page=2&sort=name&direction=asc';

        $this->actingAs($owner)->followingRedirects()
            ->post($this->issueUrl($barbershop, $customer).$query, ['email' => 'zoe@example.com'])
            ->assertOk()
            ->assertViewHas('customers', fn ($customers): bool => $customers->currentPage() === 2)
            ->assertSee('Invitación enviada a zoe@example.com.')
            ->assertSee('invitation-url-'.$customer->id, false)
            ->assertSee('show: true', false);

        Notification::assertSentOnDemandTimes(CustomerHistoryInvitation::class, 1);
    }

    public function test_invalid_invitation_reopens_the_customer_modal_without_issuing_or_sending(): void
    {
        Notification::fake();
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create();
        $before = $customer->fresh()->getAttributes();
        $directoryUrl = route('tenant.customers.index', $barbershop, false);

        $this->actingAs($owner)->from($directoryUrl)->followingRedirects()
            ->post($this->issueUrl($barbershop, $customer), ['email' => 'not-an-email'])
            ->assertOk()
            ->assertSee('El campo correo electrónico debe ser una dirección de correo válida.')
            ->assertSee('value="not-an-email"', false)
            ->assertSee('show: true', false);
        $this->assertDatabaseCount('customer_invitations', 0);
        $this->assertSame($before, $customer->fresh()->getAttributes());
        Notification::assertNothingSent();
    }

    public function test_mail_transport_failure_still_displays_the_link_without_claiming_delivery(): void
    {
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->create(['email' => 'client@example.com']);
        Mail::shouldReceive('mailer')->once()->with(null)->andThrow(new TransportException('Mail transport unavailable'));

        $response = $this->actingAs($owner)->post($this->issueUrl($barbershop, $customer), ['email' => $customer->email]);

        $response->assertRedirect(route('tenant.customers.index', $barbershop, false))
            ->assertSessionHas('status', 'No se pudo enviar el correo. Puedes copiar el enlace y compartirlo con client@example.com.');
        $invitationUrl = $response->getSession()->get('invitation_url');
        $this->get(route('tenant.customers.index', $barbershop, false))->assertOk()
            ->assertSee($invitationUrl)
            ->assertSee('Copiar enlace')
            ->assertDontSee('Invitación enviada');
        $this->assertDatabaseCount('customer_invitations', 1);
        $this->assertNull($customer->fresh()->user_id);
    }

    public function test_registered_customers_cannot_be_invited_again(): void
    {
        Notification::fake();
        [$barbershop, $owner] = $this->ownerContext();
        $customer = Customer::factory()->for($barbershop)->for(User::factory())->create();
        $before = $customer->fresh()->getAttributes();

        $this->actingAs($owner)
            ->post($this->issueUrl($barbershop, $customer), ['email' => 'other@example.com'])
            ->assertConflict();

        $this->assertDatabaseCount('customer_invitations', 0);
        $this->assertSame($before, $customer->fresh()->getAttributes());
        Notification::assertNothingSent();
    }

    private function issueInvitation(User $issuer, Barbershop $barbershop, Customer $customer): string
    {
        $response = $this->actingAs($issuer)->post($this->issueUrl($barbershop, $customer), [
            'email' => $customer->email,
        ]);

        $response->assertRedirect(route('tenant.customers.index', $barbershop, false));

        return (string) $response->getSession()->get('invitation_url');
    }

    private function issueUrl(Barbershop $barbershop, Customer $customer): string
    {
        return '/barbershops/'.$barbershop->slug.'/customers/'.$customer->id.'/invitations';
    }

    /** @return array{0: Barbershop, 1: User} */
    private function ownerContext(): array
    {
        $barbershop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);

        return [$barbershop, $owner];
    }

    /** @return array{0: User, 1: Barber} */
    private function barberContext(Barbershop $barbershop): array
    {
        $barberUser = User::factory()->create();
        Membership::factory()->for($barberUser)->for($barbershop)->create(['role' => Membership::ROLE_BARBER]);
        $barber = Barber::factory()->for($barbershop)->create(['user_id' => $barberUser->id]);

        return [$barberUser, $barber];
    }

    private function appointmentFor(Barbershop $barbershop, Customer $customer, ?Barber $barber = null): Appointment
    {
        $barber ??= Barber::factory()->for($barbershop)->create();
        $service = Service::factory()->for($barbershop)->create();

        return Appointment::factory()->for($barbershop)->create([
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
        ]);
    }
}
