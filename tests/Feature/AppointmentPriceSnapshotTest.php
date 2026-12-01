<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberAvailability;
use App\Models\Barbershop;
use App\Models\BusinessHour;
use App\Models\Membership;
use App\Models\Service;
use App\Models\User;
use App\Support\AppointmentHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentPriceSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_appointment_keeps_a_null_price_snapshot(): void
    {
        $shop = Barbershop::factory()->create();
        $barber = Barber::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create(['price' => '25.00']);
        $appointment = Appointment::factory()->for($shop)->for($barber)->for($service)->create();

        $service->update(['price' => '40.00']);

        $this->assertNull($appointment->fresh()->price);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'price' => null]);
    }

    public function test_restoring_a_cancelled_appointment_preserves_its_price_snapshot(): void
    {
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        $barber = Barber::factory()->for($shop)->create(['active' => true]);
        $service = Service::factory()->for($shop)->create(['active' => true, 'duration_minutes' => 30]);
        BusinessHour::factory()->for($shop)->create([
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
        $appointment = Appointment::factory()->for($shop)->for($barber)->for($service)->create([
            'price' => '17.25',
            'starts_at' => '2026-10-05 11:00:00',
            'ends_at' => '2026-10-05 11:30:00',
            'status' => Appointment::STATUS_CANCELLED,
        ]);
        $event = app(AppointmentHistory::class)->record(
            $appointment,
            Appointment::STATUS_CANCELLED,
            'staff',
            $owner,
            '2026-10-05 11:00:00',
            '2026-10-05 11:00:00',
            Appointment::STATUS_SCHEDULED,
            Appointment::STATUS_CANCELLED,
        );

        $this->actingAs($owner)->post(route('tenant.appointments.restore', [$shop, $appointment], false), [
            'event_id' => $event->id,
            'expected_starts_at' => '2026-10-05 11:00:00',
            'expected_status' => Appointment::STATUS_CANCELLED,
            'reason' => 'Restaurar la cita cancelada por error',
        ])->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'price' => '17.25',
            'status' => Appointment::STATUS_SCHEDULED,
        ]);
    }
}
