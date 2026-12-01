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
use App\Support\AppointmentHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantAgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_json_agenda_preserves_list_data_and_returns_filtered_appointments_with_unfiltered_busy_and_manager_history(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, $service, $otherService] = $this->scheduleableRecords($shop);
        $appointment = Appointment::factory()->for($shop)->for($barber)->for($service)->create([
            'starts_at' => '2026-10-05 10:00:00',
            'ends_at' => '2026-10-05 10:30:00',
        ]);
        $otherScheduled = Appointment::factory()->for($shop)->for($barber)->for($otherService)->create([
            'starts_at' => '2026-10-05 11:00:00',
            'ends_at' => '2026-10-05 11:30:00',
        ]);
        $historyEvent = app(AppointmentHistory::class)->record($appointment, 'rescheduled', 'staff', $owner,
            '2026-10-05 09:00:00', '2026-10-05 10:00:00', Appointment::STATUS_SCHEDULED, Appointment::STATUS_SCHEDULED);
        app(AppointmentHistory::class)->record($appointment, 'rescheduled', 'staff', $owner,
            '2026-10-05 08:00:00', '2026-10-05 09:00:00', Appointment::STATUS_SCHEDULED, Appointment::STATUS_SCHEDULED);
        app(AppointmentHistory::class)->record($appointment, 'created', 'staff', $owner,
            null, '2026-10-05 10:00:00', null, Appointment::STATUS_SCHEDULED);

        $response = $this->actingAs($owner)
            ->withHeader('Accept', 'application/json')
            ->get(route('tenant.appointments.index', [
                'barbershop' => $shop,
                'date' => '2026-10-05',
                'view' => 'week',
                'service_id' => $service->id,
                'status' => Appointment::STATUS_SCHEDULED,
            ], false));

        $response->assertOk()->assertJsonPath('view', 'week')
            ->assertJsonPath('date', '2026-10-05')
            ->assertJsonPath('appointments.0.id', $appointment->id)
            ->assertJsonPath('appointments.0.duration_minutes', 30)
            ->assertJsonCount(1, 'appointments.0.history')
            ->assertJsonPath('appointments.0.history.0.id', $historyEvent->id)
            ->assertJsonPath('appointments.0.history.0.url', route('tenant.appointments.restore.show', [
                'barbershop' => $shop, 'appointment' => $appointment, 'event' => $historyEvent->id,
            ], false))
            ->assertJsonPath('busy.0.id', $appointment->id)
            ->assertJsonPath('busy.1.id', $otherScheduled->id)
            ->assertJsonPath('metrics.total', 2)
            ->assertJsonPath('days.0.date', '2026-10-05')
            ->assertJsonPath('days.6.date', '2026-10-11');
        $this->assertSame(7, count($response->json('days')));
    }

    public function test_json_agenda_preserves_table_sort_column_and_direction_for_filtered_appointments(): void
    {
        $shop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, $service] = $this->scheduleableRecords($shop);
        foreach ([['Ana', '10:00:00'], ['Zoe', '11:00:00']] as [$name, $time]) {
            $customer = Customer::factory()->for($shop)->create(['name' => $name]);
            Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->create([
                'starts_at' => '2026-10-05 '.$time,
                'ends_at' => '2026-10-05 '.($time === '10:00:00' ? '10:30:00' : '11:30:00'),
            ]);
        }

        $this->actingAs($owner)->withHeader('Accept', 'application/json')
            ->get(route('tenant.appointments.index', [
                'barbershop' => $shop, 'date' => '2026-10-05', 'sort' => 'customer', 'direction' => 'desc',
            ], false))
            ->assertOk()->assertJsonPath('appointments.0.customer_name', 'Zoe');
    }

    public function test_json_agenda_limits_barber_payload_to_the_barbers_own_records_and_omits_history(): void
    {
        $shop = Barbershop::factory()->create();
        $user = User::factory()->create();
        Membership::factory()->for($user)->for($shop)->create(['role' => Membership::ROLE_BARBER]);
        $barber = Barber::factory()->for($shop)->for($user)->create(['active' => true]);
        $otherBarber = Barber::factory()->for($shop)->create(['active' => true]);
        $service = Service::factory()->for($shop)->create(['active' => true, 'duration_minutes' => 30]);
        $appointment = Appointment::factory()->for($shop)->for($barber)->for($service)->create([
            'starts_at' => '2026-10-05 10:00:00', 'ends_at' => '2026-10-05 10:30:00',
        ]);
        Appointment::factory()->for($shop)->for($otherBarber)->for($service)->create([
            'starts_at' => '2026-10-05 11:00:00', 'ends_at' => '2026-10-05 11:30:00',
        ]);

        $response = $this->actingAs($user)->withHeader('Accept', 'application/json')
            ->get(route('tenant.appointments.index', ['barbershop' => $shop, 'date' => '2026-10-05', 'view' => 'week'], false));

        $response->assertOk()->assertJsonCount(1, 'barbers')
            ->assertJsonPath('barbers.0.id', $barber->id)
            ->assertJsonPath('appointments.0.id', $appointment->id)
            ->assertJsonPath('metrics.total', 1)
            ->assertJsonPath('metrics.completed', 0)
            ->assertJsonMissingPath('appointments.0.history');
    }

    public function test_json_agenda_counts_and_shows_manager_appointments_for_inactive_barbers(): void
    {
        $shop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        $inactiveBarber = Barber::factory()->for($shop)->create(['active' => false]);
        $service = Service::factory()->for($shop)->create(['active' => true, 'duration_minutes' => 30]);
        $inactiveBarber->services()->sync([$service->id]);
        foreach ([
            [Appointment::STATUS_SCHEDULED, '10:00:00', '10:30:00'],
            [Appointment::STATUS_COMPLETED, '11:00:00', '11:30:00'],
            [Appointment::STATUS_CANCELLED, '12:00:00', '12:30:00'],
            [Appointment::STATUS_NO_SHOW, '13:00:00', '13:30:00'],
        ] as [$status, $startsAt, $endsAt]) {
            Appointment::factory()->for($shop)->for($inactiveBarber)->for($service)->create([
                'starts_at' => '2026-10-05 '.$startsAt,
                'ends_at' => '2026-10-05 '.$endsAt,
                'status' => $status,
            ]);
        }

        $this->actingAs($owner)->withHeader('Accept', 'application/json')
            ->get(route('tenant.appointments.index', ['barbershop' => $shop, 'date' => '2026-10-05'], false))
            ->assertOk()->assertJsonCount(0, 'barbers')
            ->assertJsonCount(4, 'appointments')
            ->assertJsonPath('appointments.0.barber_id', $inactiveBarber->id)
            ->assertJsonCount(1, 'busy')
            ->assertJsonPath('metrics.total', 4)
            ->assertJsonPath('metrics.completed', 1);
    }

    public function test_json_week_metrics_cover_the_full_period_and_selected_barber_scope_independent_of_appointment_filters(): void
    {
        $shop = Barbershop::factory()->create(['timezone' => 'UTC']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, $service, $otherService] = $this->scheduleableRecords($shop);
        $otherBarber = Barber::factory()->for($shop)->create(['active' => true]);
        $otherBarber->services()->sync([$service->id]);
        BarberAvailability::factory()->for($otherBarber)->create([
            'weekday' => BusinessHour::WEEKDAY_MONDAY, 'starts_at' => '12:00', 'ends_at' => '16:00', 'active' => true,
        ]);

        foreach ([
            [BusinessHour::WEEKDAY_TUESDAY, '10:00', '14:00', false],
            [BusinessHour::WEEKDAY_WEDNESDAY, null, null, true],
            [BusinessHour::WEEKDAY_THURSDAY, '09:00', '15:00', false],
        ] as [$weekday, $opensAt, $closesAt, $closed]) {
            BusinessHour::factory()->for($shop)->create([
                'weekday' => $weekday, 'opens_at' => $opensAt, 'closes_at' => $closesAt, 'closed' => $closed,
            ]);
        }
        foreach ([
            [BusinessHour::WEEKDAY_TUESDAY, '10:00', '14:00'],
            [BusinessHour::WEEKDAY_THURSDAY, '09:00', '15:00'],
        ] as [$weekday, $startsAt, $endsAt]) {
            BarberAvailability::factory()->for($barber)->create([
                'weekday' => $weekday, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'active' => true,
            ]);
        }
        foreach ([
            [$barber, $service, Appointment::STATUS_SCHEDULED, '2026-10-05 10:00:00', '2026-10-05 11:00:00'],
            [$barber, $otherService, Appointment::STATUS_COMPLETED, '2026-10-06 10:00:00', '2026-10-06 12:00:00'],
            [$barber, $service, Appointment::STATUS_SCHEDULED, '2026-10-08 09:00:00', '2026-10-08 10:00:00'],
            [$otherBarber, $service, Appointment::STATUS_SCHEDULED, '2026-10-05 12:00:00', '2026-10-05 13:00:00'],
        ] as [$assignedBarber, $assignedService, $status, $startsAt, $endsAt]) {
            Appointment::factory()->for($shop)->for($assignedBarber)->for($assignedService)->create([
                'starts_at' => $startsAt, 'ends_at' => $endsAt, 'status' => $status,
            ]);
        }

        $response = $this->actingAs($owner)->withHeader('Accept', 'application/json')
            ->get(route('tenant.appointments.index', [
                'barbershop' => $shop,
                'date' => '2026-10-05',
                'view' => 'week',
                'barber_id' => $barber->id,
                'service_id' => $otherService->id,
                'status' => Appointment::STATUS_CANCELLED,
            ], false));

        $response->assertOk()->assertJsonCount(0, 'appointments')
            ->assertJsonPath('metrics.total', 3)
            ->assertJsonPath('metrics.completed', 1)
            ->assertJsonPath('metrics.available_minutes', 1140)
            ->assertJsonPath('metrics.occupied_minutes', 240)
            ->assertJsonPath('metrics.occupancy', 21.1);

        $allBarbersResponse = $this->actingAs($owner)->withHeader('Accept', 'application/json')
            ->get(route('tenant.appointments.index', [
                'barbershop' => $shop,
                'date' => '2026-10-05',
                'view' => 'week',
                'service_id' => $otherService->id,
                'status' => Appointment::STATUS_CANCELLED,
            ], false));

        $allBarbersResponse->assertOk()->assertJsonCount(0, 'appointments')
            ->assertJsonPath('metrics.total', 4)
            ->assertJsonPath('metrics.completed', 1)
            ->assertJsonPath('metrics.available_minutes', 1380)
            ->assertJsonPath('metrics.occupied_minutes', 300)
            ->assertJsonPath('metrics.occupancy', 21.7);

        $listResponse = $this->actingAs($owner)->withHeader('Accept', 'application/json')
            ->get(route('tenant.appointments.index', [
                'barbershop' => $shop, 'date' => '2026-10-05', 'view' => 'list', 'barber_id' => $barber->id,
            ], false));

        $listResponse->assertOk()->assertJsonPath('metrics.total', 1)
            ->assertJsonPath('metrics.completed', 0)
            ->assertJsonPath('metrics.available_minutes', 540)
            ->assertJsonPath('metrics.occupied_minutes', 60)
            ->assertJsonPath('metrics.occupancy', 11.1);
    }

    public function test_json_agenda_intersects_and_unions_occupied_time_with_effective_windows(): void
    {
        $shop = Barbershop::factory()->create(['timezone' => 'UTC']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, $service] = $this->scheduleableRecords($shop);
        $shop->businessHours()->update(['opens_at' => '09:00', 'closes_at' => '17:00']);
        $barber->availabilities()->update(['starts_at' => '09:00', 'ends_at' => '17:00']);
        foreach ([
            ['08:00:00', '10:00:00'],
            ['09:30:00', '10:30:00'],
            ['16:30:00', '18:30:00'],
        ] as [$startsAt, $endsAt]) {
            Appointment::factory()->for($shop)->for($barber)->for($service)->create([
                'starts_at' => '2026-10-05 '.$startsAt,
                'ends_at' => '2026-10-05 '.$endsAt,
            ]);
        }

        $this->actingAs($owner)->withHeader('Accept', 'application/json')
            ->get(route('tenant.appointments.index', ['barbershop' => $shop, 'date' => '2026-10-05'], false))
            ->assertOk()->assertJsonPath('metrics.available_minutes', 480)
            ->assertJsonPath('metrics.occupied_minutes', 120)
            ->assertJsonPath('metrics.occupancy', 25);
    }

    public function test_json_agenda_exposes_attendance_actions_only_after_the_appointment_start(): void
    {
        $this->travelTo('2026-10-05 10:00:00 America/Mexico_City');
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        $barber = Barber::factory()->for($shop)->create(['active' => true]);
        $service = Service::factory()->for($shop)->create(['active' => true, 'duration_minutes' => 30]);
        foreach ([
            ['09:45:00', '10:15:00'],
            ['10:00:00', '10:30:00'],
            ['10:15:00', '10:45:00'],
        ] as [$startsAt, $endsAt]) {
            Appointment::factory()->for($shop)->for($barber)->for($service)->create([
                'starts_at' => '2026-10-05 '.$startsAt,
                'ends_at' => '2026-10-05 '.$endsAt,
            ]);
        }

        $this->actingAs($owner)->withHeader('Accept', 'application/json')
            ->get(route('tenant.appointments.index', ['barbershop' => $shop, 'date' => '2026-10-05'], false))
            ->assertOk()
            ->assertJsonPath('appointments.0.can_complete', true)
            ->assertJsonPath('appointments.0.can_no_show', true)
            ->assertJsonPath('appointments.1.can_complete', false)
            ->assertJsonPath('appointments.1.can_no_show', false)
            ->assertJsonPath('appointments.2.can_complete', false)
            ->assertJsonPath('appointments.2.can_no_show', false);
    }

    /** @return array{0: Barber, 1: Service, 2: Service} */
    private function scheduleableRecords(Barbershop $shop): array
    {
        $barber = Barber::factory()->for($shop)->create(['active' => true]);
        $service = Service::factory()->for($shop)->create(['active' => true, 'duration_minutes' => 30]);
        $otherService = Service::factory()->for($shop)->create(['active' => true, 'duration_minutes' => 30]);
        $barber->services()->sync([$service->id, $otherService->id]);
        BusinessHour::factory()->for($shop)->create([
            'weekday' => BusinessHour::WEEKDAY_MONDAY, 'opens_at' => '09:00', 'closes_at' => '18:00', 'closed' => false,
        ]);
        BarberAvailability::factory()->for($barber)->create([
            'weekday' => BusinessHour::WEEKDAY_MONDAY, 'starts_at' => '09:00', 'ends_at' => '18:00', 'active' => true,
        ]);

        return [$barber, $service, $otherService];
    }
}
