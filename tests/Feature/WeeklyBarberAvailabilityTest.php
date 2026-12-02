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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WeeklyBarberAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_matrix_distinguishes_missing_free_and_available_days_without_creating_records(): void
    {
        [$shop, $barber] = $this->week();
        BusinessHour::factory()->for($shop)->create(['weekday' => 0, 'opens_at' => '09:00', 'closes_at' => '18:00']);
        BusinessHour::factory()->for($shop)->closed()->create(['weekday' => 3]);
        BarberAvailability::factory()->for($barber)->create(['weekday' => 1, 'active' => false]);
        Barber::factory()->for($shop)->create(['active' => false, 'display_name' => 'Inactive barber']);

        $response = $this->get(route('tenant.barber-availability.index', $shop, false));

        $response->assertOk()->assertViewHas('weekly', function (array $weekly) use ($barber): bool {
            return array_column($weekly['days'], 'weekday') === [1, 2, 0]
                && count($weekly['barbers']) === 1
                && $weekly['barbers'][0]['id'] === $barber->id
                && array_column($weekly['barbers'][0]['days'], 'status') === ['off', 'pending', 'pending'];
        });
        $this->assertDatabaseCount('barber_availabilities', 1);
    }

    public function test_complete_week_is_saved_with_free_days_and_preserves_closed_and_inactive_records(): void
    {
        [$shop, $barber] = $this->week();
        $closed = BarberAvailability::factory()->for($barber)->create(['weekday' => 3])->fresh();
        $inactive = Barber::factory()->for($shop)->create(['active' => false]);
        $untouched = BarberAvailability::factory()->for($inactive)->create(['weekday' => 1])->fresh();
        $rows = $this->rows($barber);
        $rows[1]['status'] = 'off';

        $this->saveWeek($shop, $rows)->assertOk()->assertJsonPath('message', 'Horarios semanales guardados.');

        $this->assertDatabaseHas('barber_availabilities', ['barber_id' => $barber->id, 'weekday' => 1, 'active' => true, 'starts_at' => '10:00', 'ends_at' => '17:00']);
        $this->assertDatabaseHas('barber_availabilities', ['barber_id' => $barber->id, 'weekday' => 2, 'active' => false]);
        $this->assertSame($closed->getAttributes(), $closed->fresh()->getAttributes());
        $this->assertSame($untouched->getAttributes(), $untouched->fresh()->getAttributes());
        $this->assertDatabaseCount('barber_availabilities', 4);
    }

    #[DataProvider('invalidWeeks')]
    public function test_invalid_week_is_rejected_atomically(string $case): void
    {
        [$shop, $barber] = $this->week();
        $existing = BarberAvailability::factory()->for($barber)->create(['weekday' => 1])->fresh();
        $rows = $this->rows($barber);
        match ($case) {
            'pending' => $rows[1]['status'] = 'pending',
            'missing' => array_pop($rows),
            'duplicate' => $rows[] = $rows[0],
            'closed' => $rows[1]['weekday'] = 3,
            'early' => $rows[1]['starts_at'] = '08:00',
            'late' => $rows[1]['ends_at'] = '19:00',
            'reversed' => $rows[1]['ends_at'] = '09:00',
            'seconds' => $rows[1]['starts_at'] = '10:00:00',
            'foreign' => $rows[1]['barber_id'] = Barber::factory()->create()->id,
            'inactive' => $rows[1]['barber_id'] = Barber::factory()->for($shop)->create(['active' => false])->id,
        };

        $errorKey = match ($case) {
            'pending' => 'rows.1.status',
            'seconds' => 'rows.1.starts_at',
            default => 'rows',
        };
        $this->saveWeek($shop, $rows)->assertUnprocessable()->assertJsonValidationErrors($errorKey);

        $this->assertSame($existing->getAttributes(), $existing->fresh()->getAttributes());
        $this->assertDatabaseCount('barber_availabilities', 1);
    }

    public static function invalidWeeks(): array
    {
        return array_combine($cases = ['pending', 'missing', 'duplicate', 'closed', 'early', 'late', 'reversed', 'seconds', 'foreign', 'inactive'], array_map(fn (string $case): array => [$case], $cases));
    }

    public function test_affected_appointments_require_bound_confirmation_and_are_never_cancelled(): void
    {
        [$shop, $barber] = $this->week();
        $this->travelTo(now()->setDate(2026, 11, 2)->setTime(8, 0));
        $availability = BarberAvailability::factory()->for($barber)->create(['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '18:00'])->fresh();
        $appointment = Appointment::factory()->for($shop)->for($barber)->create(['starts_at' => '2026-11-02 09:00', 'ends_at' => '2026-11-02 09:30', 'status' => Appointment::STATUS_SCHEDULED]);
        $original = $appointment->fresh()->getAttributes();
        $rows = $this->rows($barber);
        $version = $this->version($shop);

        $response = $this->putJson($this->endpoint($shop), compact('rows', 'version'));

        $response->assertConflict()->assertJsonCount(1, 'conflicts')->assertJsonPath('conflicts.0.id', $appointment->id);
        $this->assertSame($availability->getAttributes(), $availability->fresh()->getAttributes());
        $this->assertDatabaseCount('barber_availabilities', 1);
        $confirmation = $response->json('confirmation');
        $this->putJson($this->endpoint($shop), compact('rows', 'version', 'confirmation'))->assertOk();
        $this->assertSame($original, $appointment->fresh()->getAttributes());
        $this->assertDatabaseHas('barber_availabilities', ['id' => $availability->id, 'starts_at' => '10:00']);
    }

    public function test_confirmation_cannot_be_reused_for_a_different_week_or_new_appointment(): void
    {
        [$shop, $barber] = $this->week();
        $this->travelTo(now()->setDate(2026, 11, 2)->setTime(8, 0));
        BarberAvailability::factory()->for($barber)->create(['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '18:00']);
        Appointment::factory()->for($shop)->for($barber)->create(['starts_at' => '2026-11-02 09:00', 'ends_at' => '2026-11-02 09:30', 'status' => Appointment::STATUS_SCHEDULED]);
        $rows = $this->rows($barber);
        $version = $this->version($shop);
        $confirmation = $this->putJson($this->endpoint($shop), compact('rows', 'version'))->assertConflict()->json('confirmation');
        $rows[1]['status'] = 'off';

        $this->putJson($this->endpoint($shop), compact('rows', 'version', 'confirmation'))->assertConflict();
        $rows = $this->rows($barber);
        Appointment::factory()->for($shop)->for($barber)->create(['starts_at' => '2026-11-02 17:00', 'ends_at' => '2026-11-02 17:30', 'status' => Appointment::STATUS_SCHEDULED]);
        $this->putJson($this->endpoint($shop), compact('rows', 'version', 'confirmation'))->assertConflict()->assertJsonCount(2, 'conflicts');
        $this->assertDatabaseCount('barber_availabilities', 1);
    }

    public function test_unchanged_days_do_not_raise_preexisting_appointment_conflicts(): void
    {
        [$shop, $barber] = $this->week();
        $this->travelTo(now()->setDate(2026, 11, 2)->setTime(8, 0));
        BarberAvailability::factory()->for($barber)->create(['weekday' => 1, 'starts_at' => '10:00', 'ends_at' => '17:00']);
        Appointment::factory()->for($shop)->for($barber)->create(['starts_at' => '2026-11-02 09:00', 'ends_at' => '2026-11-02 09:30', 'status' => Appointment::STATUS_SCHEDULED]);

        $this->saveWeek($shop, $this->rows($barber))->assertOk();
    }

    public function test_stale_week_cannot_overwrite_a_newer_schedule(): void
    {
        [$shop, $barber] = $this->week();
        $version = $this->version($shop);
        $rows = $this->rows($barber);
        $this->saveWeek($shop, $rows)->assertOk();
        $rows[0]['status'] = 'off';

        $this->putJson($this->endpoint($shop), compact('rows', 'version'))->assertConflict()->assertJsonPath('stale', true);
        $this->assertDatabaseHas('barber_availabilities', ['barber_id' => $barber->id, 'weekday' => 1, 'active' => true]);
    }

    public function test_barber_and_foreign_owner_cannot_save_the_week(): void
    {
        [$shop, $barber] = $this->week();
        $version = $this->version($shop);
        $rows = $this->rows($barber);
        $member = User::factory()->create();
        Membership::factory()->for($shop)->for($member)->create(['role' => Membership::ROLE_BARBER]);
        $this->actingAs($member)->putJson($this->endpoint($shop), compact('rows', 'version'))->assertForbidden();
        $stranger = User::factory()->create();
        Membership::factory()->for($stranger)->create(['role' => Membership::ROLE_OWNER]);
        $this->actingAs($stranger)->putJson($this->endpoint($shop), compact('rows', 'version'))->assertForbidden();
        $this->assertDatabaseCount('barber_availabilities', 0);
    }

    public function test_saved_week_controls_public_slots_and_operational_booking_without_fallbacks(): void
    {
        [$shop, $barber] = $this->week();
        $this->travelTo('2026-11-02 08:00:00 UTC');
        $service = Service::factory()->for($shop)->create(['duration_minutes' => 30]);
        $barber->services()->syncWithoutDetaching([$service->id]);
        $url = route('public.availability', ['barbershop' => $shop->slug, 'barber_id' => $barber->id, 'service_id' => $service->id, 'date' => '2026-11-02']);
        $this->getJson($url)->assertOk()->assertExactJson(['slots' => []]);
        $rows = $this->rows($barber);
        $rows[0]['ends_at'] = '11:00';
        $rows[1]['status'] = 'off';
        $this->saveWeek($shop, $rows)->assertOk();
        $this->getJson($url)->assertOk()->assertJsonCount(3, 'slots')->assertJsonPath('slots.0.starts_at', '2026-11-02T10:00');
        $this->getJson(route('public.availability', ['barbershop' => $shop->slug, 'barber_id' => $barber->id, 'service_id' => $service->id, 'date' => '2026-11-03']))->assertOk()->assertExactJson(['slots' => []]);
        $this->post(route('tenant.appointments.store', $shop, false), ['barber_id' => $barber->id, 'service_id' => $service->id, 'starts_at' => '2026-11-02T10:00'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointments', ['barber_id' => $barber->id, 'starts_at' => '2026-11-02 10:00:00', 'status' => Appointment::STATUS_SCHEDULED]);
        $this->getJson($url)->assertOk()->assertExactJson(['slots' => [['starts_at' => '2026-11-02T10:30', 'barber_id' => $barber->id, 'barber_name' => $barber->display_name]]]);
    }

    private function week(): array
    {
        $shop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        $barber = Barber::factory()->for($shop)->create(['active' => true]);
        foreach ([1, 2] as $weekday) {
            BusinessHour::factory()->for($shop)->create(['weekday' => $weekday, 'opens_at' => '09:00', 'closes_at' => '18:00', 'closed' => false]);
        }
        $this->actingAs($owner);

        return [$shop, $barber];
    }

    private function rows(Barber $barber): array
    {
        return array_map(fn (int $weekday): array => ['barber_id' => $barber->id, 'weekday' => $weekday, 'status' => 'available', 'starts_at' => '10:00', 'ends_at' => '17:00'], [1, 2]);
    }

    private function version(Barbershop $shop): string
    {
        return $this->get(route('tenant.barber-availability.index', $shop, false))->viewData('weekly')['version'];
    }

    private function endpoint(Barbershop $shop): string
    {
        return route('tenant.barber-availability.week', $shop, false);
    }

    private function saveWeek(Barbershop $shop, array $rows): TestResponse
    {
        return $this->putJson($this->endpoint($shop), ['rows' => $rows, 'version' => $this->version($shop)]);
    }
}
