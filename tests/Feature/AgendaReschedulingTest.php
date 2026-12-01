<?php

namespace Tests\Feature;

use App\Jobs\SendAppointmentPush;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberAvailability;
use App\Models\Barbershop;
use App\Models\BusinessHour;
use App\Models\Membership;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AgendaReschedulingTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_reschedule_to_another_barber_with_the_service_and_preserve_the_real_duration(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $manager = User::factory()->create();
        Membership::factory()->for($manager)->for($shop)->create(['role' => Membership::ROLE_ADMIN]);
        [$originalBarber, $targetBarber, $service, $appointment] = $this->scheduleableAppointment($shop);
        $service->update(['duration_minutes' => 90]);

        $this->actingAs($manager)->withHeader('Accept', 'application/json')
            ->put(route('tenant.appointments.reschedule', [$shop, $appointment], false), [
                'starts_at' => '2026-10-05T11:00', 'barber_id' => $targetBarber->id,
            ])
            ->assertOk()->assertJsonPath('message', 'Cita reprogramada correctamente.');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'barber_id' => $targetBarber->id,
            'starts_at' => '2026-10-05 11:00:00',
            'ends_at' => '2026-10-05 12:00:00',
            'status' => Appointment::STATUS_SCHEDULED,
        ]);
        $this->assertDatabaseHas('appointment_events', [
            'appointment_id' => $appointment->id,
            'event_kind' => 'rescheduled',
            'before_starts_at' => '2026-10-05 10:00:00',
            'after_starts_at' => '2026-10-05 11:00:00',
        ]);
    }

    public function test_conflicting_cross_barber_reschedule_preserves_both_bookings_and_has_no_side_effects(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $manager = User::factory()->create();
        Membership::factory()->for($manager)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        [, $targetBarber, $service, $appointment] = $this->scheduleableAppointment($shop);
        Appointment::factory()->for($shop)->for($targetBarber)->for($service)->create([
            'starts_at' => '2026-10-05 11:00:00', 'ends_at' => '2026-10-05 12:00:00',
        ]);
        Queue::fake([SendAppointmentPush::class]);
        $index = route('tenant.appointments.index', ['barbershop' => $shop, 'date' => '2026-10-05'], false);
        $before = $this->actingAs($manager)->getJson($index)->assertOk()->json('appointments');

        $this->putJson(route('tenant.appointments.reschedule', [$shop, $appointment], false), [
            'starts_at' => '2026-10-05T11:00', 'barber_id' => $targetBarber->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('starts_at')
            ->assertJsonPath('errors.starts_at.0', 'El barbero ya tiene una cita activa en ese horario.');

        $this->assertSame($before, $this->getJson($index)->assertOk()->json('appointments'));
        $this->assertDatabaseCount('appointments', 2);
        $this->assertDatabaseCount('appointment_events', 0);
        Queue::assertNothingPushed();
    }

    public function test_barber_cannot_reschedule_with_another_active_tenant_barber_id(): void
    {
        $shop = Barbershop::factory()->create();
        $barberUser = User::factory()->create();
        Membership::factory()->for($barberUser)->for($shop)->create(['role' => Membership::ROLE_BARBER]);
        [$barber, $targetBarber, , $appointment] = $this->scheduleableAppointment($shop, $barberUser);

        $this->actingAs($barberUser)->withHeader('Accept', 'application/json')
            ->put(route('tenant.appointments.reschedule', [$shop, $appointment], false), [
                'starts_at' => '2026-10-05T11:00', 'barber_id' => $targetBarber->id,
            ])->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id, 'barber_id' => $barber->id, 'starts_at' => '2026-10-05 10:00:00',
        ]);
    }

    public function test_json_cancellation_returns_message_and_keeps_history_and_push_dispatch(): void
    {
        $shop = Barbershop::factory()->create();
        $manager = User::factory()->create();
        Membership::factory()->for($manager)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, , $service, $appointment] = $this->scheduleableAppointment($shop);
        config()->set('webpush.public_key', 'public');
        config()->set('webpush.private_key', 'private');
        config()->set('webpush.subject', 'mailto:test@example.test');
        Queue::fake([SendAppointmentPush::class]);

        $this->actingAs($manager)->withHeader('Accept', 'application/json')
            ->post(route('tenant.appointments.cancel', [$shop, $appointment], false))
            ->assertOk()->assertJsonPath('message', 'Cita cancelada.');

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => Appointment::STATUS_CANCELLED]);
        $this->assertDatabaseHas('appointment_events', [
            'appointment_id' => $appointment->id,
            'event_kind' => 'cancelled',
            'before_status' => Appointment::STATUS_SCHEDULED,
            'after_status' => Appointment::STATUS_CANCELLED,
        ]);
        Queue::assertPushed(SendAppointmentPush::class, fn (SendAppointmentPush $job): bool => $job->appointmentId === $appointment->id
            && $job->recipientUserId === $barber->user_id
            && $job->event === 'cancelled');
    }

    public function test_regular_reschedule_request_keeps_redirect_response_and_original_barber(): void
    {
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $manager = User::factory()->create();
        Membership::factory()->for($manager)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        [$barber, , , $appointment] = $this->scheduleableAppointment($shop);

        $this->actingAs($manager)->put(route('tenant.appointments.reschedule', [$shop, $appointment], false), [
            'starts_at' => '2026-10-05T11:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id, 'barber_id' => $barber->id,
            'starts_at' => '2026-10-05 11:00:00', 'ends_at' => '2026-10-05 12:00:00',
        ]);
    }

    /** @return array{0: Barber, 1: Barber, 2: Service, 3: Appointment} */
    private function scheduleableAppointment(Barbershop $shop, ?User $barberUser = null): array
    {
        $originalBarber = Barber::factory()->for($shop)->for($barberUser ?? User::factory()->create())->create(['active' => true]);
        $targetBarber = Barber::factory()->for($shop)->create(['active' => true]);
        $service = Service::factory()->for($shop)->create(['active' => true, 'duration_minutes' => 60]);
        $originalBarber->services()->sync([$service->id]);
        $targetBarber->services()->sync([$service->id]);
        foreach ([$originalBarber, $targetBarber] as $barber) {
            BarberAvailability::factory()->for($barber)->create([
                'weekday' => BusinessHour::WEEKDAY_MONDAY, 'starts_at' => '09:00', 'ends_at' => '18:00', 'active' => true,
            ]);
        }
        BusinessHour::factory()->for($shop)->create([
            'weekday' => BusinessHour::WEEKDAY_MONDAY, 'opens_at' => '09:00', 'closes_at' => '18:00', 'closed' => false,
        ]);
        $appointment = Appointment::factory()->for($shop)->for($originalBarber)->for($service)->create([
            'starts_at' => '2026-10-05 10:00:00', 'ends_at' => '2026-10-05 11:00:00',
        ]);

        return [$originalBarber, $targetBarber, $service, $appointment];
    }
}
