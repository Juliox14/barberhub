<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberAvailability;
use App\Models\Barbershop;
use App\Models\BusinessHour;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantAppointmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_owner_can_view_tenant_appointments_and_create_one(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        $barbershop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, $service, $customer] = $this->scheduleableRecords($barbershop);

        $customer->update(['name' => 'Cliente de hoy']);
        Appointment::factory()->for($barbershop)->for($barber)->for($service)->create([
            'customer_id' => $customer->id,
            'starts_at' => '2026-10-05 10:00:00',
            'ends_at' => '2026-10-05 10:30:00',
        ]);
        $otherDateCustomer = Customer::factory()->for($barbershop)->create(['name' => 'Cliente de otro día']);
        Appointment::factory()->for($barbershop)->for($barber)->for($service)->create([
            'customer_id' => $otherDateCustomer->id,
            'starts_at' => '2026-10-06 10:00:00',
            'ends_at' => '2026-10-06 10:30:00',
        ]);

        $this->actingAs($owner)
            ->get(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
            ->assertOk()
            ->assertSee('Agenda')
            ->assertSee('Cliente de hoy')
            ->assertViewHas('agenda', fn (array $agenda): bool => $agenda['appointments'][0]['starts_at'] === '2026-10-05T10:00'
                && $agenda['appointments'][0]['start'] === 600
                && $agenda['appointments'][0]['end'] === 630)
            ->assertViewHas('appointments', fn ($appointments): bool => $appointments->count() === 1
                && $appointments->first()->customer_id === $customer->id)
            ->assertSee($service->name)
            ->assertSee(route('tenant.appointments.index', $barbershop), false)
            ->assertSee('aria-current="page"', false);

        $this->actingAs($owner)
            ->post(route('tenant.appointments.store', $barbershop, false), [
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'customer_id' => $customer->id,
                'starts_at' => '2026-10-05T11:00',
            ])
            ->assertRedirect(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false));

        $this->assertDatabaseHas('appointments', [
            'barbershop_id' => $barbershop->id,
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'starts_at' => '2026-10-05 11:00:00',
            'ends_at' => '2026-10-05 11:30:00',
            'status' => Appointment::STATUS_SCHEDULED,
        ]);
    }

    public function test_manager_cannot_create_an_appointment_for_an_unassigned_pair(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        $barbershop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber] = $this->scheduleableRecords($barbershop);
        $unassigned = Service::factory()->for($barbershop)->create(['active' => true, 'duration_minutes' => 30]);

        $this->actingAs($owner)
            ->from(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
            ->post(route('tenant.appointments.store', $barbershop, false), [
                'barber_id' => $barber->id,
                'service_id' => $unassigned->id,
                'customer_id' => '',
                'starts_at' => '2026-10-05T11:00',
            ])
            ->assertRedirect(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
            ->assertSessionHasErrors('service_id');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_removing_an_offering_does_not_block_rescheduling_an_existing_appointment(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        $barbershop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, $service] = $this->scheduleableRecords($barbershop);
        $appointment = Appointment::factory()->for($barbershop)->for($barber)->for($service)->create([
            'starts_at' => '2026-10-05 10:00:00',
            'ends_at' => '2026-10-05 10:30:00',
        ]);
        $barber->services()->detach($service);

        $this->actingAs($owner)
            ->put(route('tenant.appointments.reschedule', [$barbershop, $appointment], false), ['starts_at' => '2026-10-05T11:00'])
            ->assertRedirect();

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'starts_at' => '2026-10-05 11:00:00']);
    }

    public function test_barber_can_only_view_their_own_tenant_appointments(): void
    {
        $barbershop = Barbershop::factory()->create();
        $barberUser = User::factory()->create();
        Membership::factory()->for($barberUser)->for($barbershop)->create(['role' => Membership::ROLE_BARBER]);
        [$barber, $service, $customer] = $this->scheduleableRecords($barbershop, $barberUser);
        $otherBarber = Barber::factory()->for($barbershop)->create();

        Appointment::factory()->for($barbershop)->for($barber)->for($service)->forCustomer()->create([
            'starts_at' => '2026-10-05 10:00:00',
            'ends_at' => '2026-10-05 10:30:00',
        ]);
        Appointment::factory()->for($barbershop)->for($otherBarber)->for($service)->forCustomer()->create([
            'starts_at' => '2026-10-05 11:00:00',
            'ends_at' => '2026-10-05 11:30:00',
        ]);

        $this->actingAs($barberUser)
            ->get(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
            ->assertOk()
            ->assertSee($barber->display_name)
            ->assertDontSee($otherBarber->display_name)
            ->assertSee('Crear cita')
            ->assertDontSee('name="barber_id"', false);
    }

    public function test_owner_and_admin_see_the_unregistered_customer_option(): void
    {
        foreach ([Membership::ROLE_OWNER, Membership::ROLE_ADMIN] as $role) {
            $barbershop = Barbershop::factory()->create();
            $manager = User::factory()->create();
            Membership::factory()->for($manager)->for($barbershop)->create(['role' => $role]);

            $this->actingAs($manager)
                ->get(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
                ->assertOk()
                ->assertSee('Otro (cliente sin registrar)')
                ->assertSee('id="appointment-create"', false)
                ->assertSee('name="form_context" value="create-appointment"', false)
                ->assertSee('name="new_customer_name"', false)
                ->assertSee('form="appointment-create"', false);
        }
    }

    public function test_registered_customer_selection_hides_and_disables_the_unregistered_customer_field(): void
    {
        $barbershop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        $customer = Customer::factory()->for($barbershop)->create();

        $response = $this->actingAs($owner)
            ->withSession(['_old_input' => [
                'form_context' => 'create-appointment',
                'customer_id' => (string) $customer->id,
            ]])
            ->get(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false));

        $response->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $input = $document->getElementById('new_customer_name');
        $this->assertTrue($input->hasAttribute('disabled'));
        $this->assertSame('display: none;', $input->parentNode->getAttribute('style'));
        $this->assertSame('selected', $document->getElementById('customer_id')
            ->getElementsByTagName('option')->item(1)->getAttribute('selected'));
    }

    public function test_owner_and_admin_can_create_appointments_for_unregistered_customers(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        foreach ([Membership::ROLE_OWNER, Membership::ROLE_ADMIN] as $role) {
            $barbershop = Barbershop::factory()->create();
            $manager = User::factory()->create();
            Membership::factory()->for($manager)->for($barbershop)->create(['role' => $role]);
            [$barber, $service] = $this->scheduleableRecords($barbershop);
            $usersBefore = User::count();

            $this->actingAs($manager)
                ->post(route('tenant.appointments.store', $barbershop, false), [
                    'barber_id' => $barber->id,
                    'service_id' => $service->id,
                    'customer_id' => '',
                    'new_customer_name' => 'Cliente sin cuenta '.$role,
                    'starts_at' => '2026-10-05T11:00',
                ])
                ->assertRedirect(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false));

            $customer = Customer::query()->where('name', 'Cliente sin cuenta '.$role)->sole();
            $this->assertSame($barbershop->id, $customer->barbershop_id);
            $this->assertNull($customer->user_id);
            $this->assertSame($usersBefore, User::count());
            $this->assertDatabaseHas('appointments', [
                'barbershop_id' => $barbershop->id,
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'customer_id' => $customer->id,
            ]);
        }
    }

    public function test_admin_can_create_an_appointment(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        $barbershop = Barbershop::factory()->create();
        $admin = User::factory()->create();
        Membership::factory()->for($admin)->for($barbershop)->create(['role' => Membership::ROLE_ADMIN]);
        [$barber, $service] = $this->scheduleableRecords($barbershop);

        $this->actingAs($admin)
            ->post(route('tenant.appointments.store', $barbershop, false), [
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'customer_id' => '',
                'starts_at' => '2026-10-05T11:00',
            ])
            ->assertRedirect(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false));

        $this->assertDatabaseHas('appointments', [
            'barbershop_id' => $barbershop->id,
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'status' => Appointment::STATUS_SCHEDULED,
        ]);
    }

    public function test_barber_can_create_an_appointment_for_an_existing_customer(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        $barbershop = Barbershop::factory()->create();
        $barberUser = User::factory()->create();
        Membership::factory()->for($barberUser)->for($barbershop)->create(['role' => Membership::ROLE_BARBER]);
        [$barber, $service, $customer] = $this->scheduleableRecords($barbershop, $barberUser);

        $this->actingAs($barberUser)
            ->post(route('tenant.appointments.store', $barbershop, false), [
                'service_id' => $service->id,
                'customer_id' => $customer->id,
                'starts_at' => '2026-10-05T11:00',
            ])
            ->assertRedirect(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false));

        $this->assertDatabaseHas('appointments', [
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
        ]);
    }

    public function test_owner_cannot_schedule_using_records_from_another_tenant(): void
    {
        $barbershop = Barbershop::factory()->create();
        $otherBarbershop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, $service] = $this->scheduleableRecords($otherBarbershop);

        $this->actingAs($owner)
            ->from(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
            ->post(route('tenant.appointments.store', $barbershop, false), [
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'starts_at' => '2026-10-05T11:00',
            ])
            ->assertRedirect(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
            ->assertSessionHasErrors(['barber_id', 'service_id']);

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_owner_cannot_select_customer_from_another_tenant(): void
    {
        $barbershop = Barbershop::factory()->create();
        $otherBarbershop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, $service] = $this->scheduleableRecords($barbershop);
        $otherCustomer = Customer::factory()->for($otherBarbershop)->create();

        $this->actingAs($owner)
            ->from(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
            ->post(route('tenant.appointments.store', $barbershop, false), [
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'customer_id' => $otherCustomer->id,
                'starts_at' => '2026-10-05T11:00',
            ])
            ->assertRedirect(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
            ->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_user_without_tenant_membership_cannot_view_appointments(): void
    {
        $user = User::factory()->create();
        $barbershop = Barbershop::factory()->create();

        $this->actingAs($user)
            ->get(route('tenant.appointments.index', ['barbershop' => $barbershop, 'date' => '2026-10-05'], false))
            ->assertForbidden();
    }

    public function test_user_without_tenant_membership_cannot_create_appointments(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create();
        [$barber, $service] = $this->scheduleableRecords($barbershop);

        $this->actingAs($user)
            ->post(route('tenant.appointments.store', $barbershop, false), [
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'starts_at' => '2026-10-05T11:00',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('appointments', 0);
    }

    /**
     * @return array{0: Barber, 1: Service, 2: Customer}
     */
    private function scheduleableRecords(Barbershop $barbershop, ?User $barberUser = null): array
    {
        $barber = Barber::factory()->for($barbershop)->create([
            'user_id' => $barberUser?->id ?? User::factory()->create()->id,
            'active' => true,
        ]);
        $service = Service::factory()->for($barbershop)->create(['active' => true, 'duration_minutes' => 30]);
        $barber->services()->syncWithoutDetaching([$service->id]);
        $customer = Customer::factory()->for($barbershop)->create();
        BusinessHour::factory()->for($barbershop)->create([
            'weekday' => BusinessHour::WEEKDAY_MONDAY,
            'opens_at' => '09:00',
            'closes_at' => '18:00',
            'closed' => false,
        ]);
        BarberAvailability::factory()->for($barber)->create([
            'weekday' => BusinessHour::WEEKDAY_MONDAY,
            'starts_at' => '09:00',
            'ends_at' => '18:00',
            'active' => true,
        ]);

        return [$barber, $service, $customer];
    }
}
