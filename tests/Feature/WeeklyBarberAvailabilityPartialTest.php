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

class WeeklyBarberAvailabilityPartialTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_selected_day_saves_while_other_days_remain_pending(): void
    {
        [$shop, $barber] = $this->week();

        $this->savePartial($shop, [$this->row($barber, 1)])->assertOk()
            ->assertJsonPath('weekly.barbers.0.days.0.status', 'available')
            ->assertJsonPath('weekly.barbers.0.days.1.status', 'pending');

        $this->assertDatabaseHas('barber_availabilities', ['barber_id' => $barber->id, 'weekday' => 1, 'active' => true, 'starts_at' => '10:00', 'ends_at' => '17:00']);
        $this->assertDatabaseMissing('barber_availabilities', ['barber_id' => $barber->id, 'weekday' => 2]);
    }

    public function test_multiple_selected_days_save_and_leave_unselected_stored_day_unchanged(): void
    {
        [$shop, $barber] = $this->week();
        $untouched = BarberAvailability::factory()->for($barber)->create(['weekday' => 2, 'starts_at' => '11:00', 'ends_at' => '16:00'])->fresh();

        $this->savePartial($shop, [$this->row($barber, 1), $this->row($barber, 0)])->assertOk()
            ->assertJsonPath('weekly.barbers.0.days.2.status', 'available');

        $this->assertDatabaseHas('barber_availabilities', ['barber_id' => $barber->id, 'weekday' => 0, 'active' => true]);
        $this->assertSame($untouched->getAttributes(), $untouched->fresh()->getAttributes());
        $this->assertDatabaseCount('barber_availabilities', 3);
    }

    #[DataProvider('invalidPartialRows')]
    public function test_invalid_selected_rows_are_rejected_atomically(string $case): void
    {
        [$shop, $barber] = $this->week();
        $existing = BarberAvailability::factory()->for($barber)->create(['weekday' => 2, 'starts_at' => '11:00', 'ends_at' => '16:00'])->fresh();
        $row = $this->row($barber, 1);
        $rows = [$row];
        match ($case) {
            'duplicate' => $rows[] = $row,
            'foreign' => $rows[0]['barber_id'] = Barber::factory()->create()->id,
            'inactive' => $rows[0]['barber_id'] = Barber::factory()->for($shop)->create(['active' => false])->id,
            'closed' => $rows[0]['weekday'] = 3,
            'early' => $rows[0]['starts_at'] = '08:00',
            'late' => $rows[0]['ends_at'] = '19:00',
            'reversed' => $rows[0]['ends_at'] = '09:00',
        };

        $this->savePartial($shop, $rows)->assertUnprocessable()->assertJsonValidationErrors('rows');

        $this->assertSame($existing->getAttributes(), $existing->fresh()->getAttributes());
        $this->assertDatabaseCount('barber_availabilities', 1);
    }

    public static function invalidPartialRows(): array
    {
        return array_combine($cases = ['duplicate', 'foreign', 'inactive', 'closed', 'early', 'late', 'reversed'], array_map(fn (string $case): array => [$case], $cases));
    }

    public function test_stale_partial_write_does_not_change_rows(): void
    {
        [$shop, $barber] = $this->week();
        $version = $this->version($shop);
        $rows = [$this->row($barber, 1)];
        $this->savePartial($shop, $rows)->assertOk();

        $this->putJson($this->endpoint($shop), compact('rows', 'version'))->assertConflict()->assertJsonPath('stale', true);

        $this->assertDatabaseCount('barber_availabilities', 1);
        $this->assertDatabaseHas('barber_availabilities', ['barber_id' => $barber->id, 'weekday' => 1, 'active' => true]);
    }

    public function test_conflict_confirmation_is_bound_and_never_cancels_appointment(): void
    {
        [$shop, $barber] = $this->week();
        $this->travelTo('2026-11-02 08:00:00 UTC');
        $availability = BarberAvailability::factory()->for($barber)->create(['weekday' => 1, 'starts_at' => '09:00', 'ends_at' => '18:00'])->fresh();
        $appointment = Appointment::factory()->for($shop)->for($barber)->create(['starts_at' => '2026-11-02 09:00', 'ends_at' => '2026-11-02 09:30', 'status' => Appointment::STATUS_SCHEDULED]);
        $originalAppointment = $appointment->fresh()->getAttributes();
        $rows = [$this->row($barber, 1)];
        $version = $this->version($shop);

        $response = $this->putJson($this->endpoint($shop), compact('rows', 'version'));

        $response->assertConflict()->assertJsonCount(1, 'conflicts')->assertJsonPath('conflicts.0.id', $appointment->id);
        $this->assertSame($availability->getAttributes(), $availability->fresh()->getAttributes());
        $confirmation = $response->json('confirmation');
        $tamperedRows = [$this->row($barber, 1)];
        $tamperedRows[0]['status'] = 'off';
        $this->putJson($this->endpoint($shop), ['rows' => $tamperedRows, 'version' => $version, 'confirmation' => $confirmation])->assertConflict();
        $this->assertSame($availability->getAttributes(), $availability->fresh()->getAttributes());
        $this->putJson($this->endpoint($shop), compact('rows', 'version', 'confirmation'))->assertOk();
        $this->assertSame($originalAppointment, $appointment->fresh()->getAttributes());
        $this->assertDatabaseHas('barber_availabilities', ['id' => $availability->id, 'starts_at' => '10:00']);
    }

    public function test_role_and_cross_tenant_rows_cannot_be_saved(): void
    {
        [$shop, $barber] = $this->week();
        $rows = [$this->row($barber, 1)];
        $version = $this->version($shop);
        $member = User::factory()->create();
        Membership::factory()->for($shop)->for($member)->create(['role' => Membership::ROLE_BARBER]);
        $this->actingAs($member)->putJson($this->endpoint($shop), compact('rows', 'version'))->assertForbidden();

        $otherShop = Barbershop::factory()->create();
        $otherBarber = Barber::factory()->for($otherShop)->create();
        $rows[0]['barber_id'] = $otherBarber->id;
        $foreignOwner = User::factory()->create();
        Membership::factory()->for($otherShop)->for($foreignOwner)->create(['role' => Membership::ROLE_OWNER]);
        $this->actingAs($foreignOwner)->putJson($this->endpoint($shop), compact('rows', 'version'))->assertForbidden();
        $ownerId = Membership::query()->where('barbershop_id', $shop->id)->where('role', Membership::ROLE_OWNER)->value('user_id');
        $this->actingAs(User::query()->findOrFail($ownerId))->putJson($this->endpoint($shop), compact('rows', 'version'))->assertUnprocessable()->assertJsonValidationErrors('rows');

        $this->assertDatabaseCount('barber_availabilities', 0);
    }

    public function test_pending_days_remain_unavailable_until_selected_day_is_saved(): void
    {
        [$shop, $barber] = $this->week();
        $this->travelTo('2026-11-02 08:00:00 UTC');
        $service = Service::factory()->for($shop)->create(['duration_minutes' => 30]);
        $barber->services()->syncWithoutDetaching([$service->id]);
        $mondayUrl = route('public.availability', ['barbershop' => $shop->slug, 'barber_id' => $barber->id, 'service_id' => $service->id, 'date' => '2026-11-02']);
        $tuesdayUrl = route('public.availability', ['barbershop' => $shop->slug, 'barber_id' => $barber->id, 'service_id' => $service->id, 'date' => '2026-11-03']);

        $this->getJson($mondayUrl)->assertOk()->assertExactJson(['slots' => []]);
        $this->getJson($tuesdayUrl)->assertOk()->assertExactJson(['slots' => []]);
        $this->post(route('tenant.appointments.store', $shop, false), ['barber_id' => $barber->id, 'service_id' => $service->id, 'starts_at' => '2026-11-03T10:00'])
            ->assertRedirect()->assertSessionHasErrors();
        $this->assertDatabaseCount('appointments', 0);
        $this->savePartial($shop, [$this->row($barber, 1)])->assertOk();
        $this->getJson($mondayUrl)->assertOk()->assertJsonCount(27, 'slots')->assertJsonPath('slots.0.starts_at', '2026-11-02T10:00');
        $this->getJson($tuesdayUrl)->assertOk()->assertExactJson(['slots' => []]);
        $this->post(route('tenant.appointments.store', $shop, false), ['barber_id' => $barber->id, 'service_id' => $service->id, 'starts_at' => '2026-11-02T10:00'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointments', ['barber_id' => $barber->id, 'starts_at' => '2026-11-02 10:00:00', 'status' => Appointment::STATUS_SCHEDULED]);
    }

    private function week(): array
    {
        $shop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        $barber = Barber::factory()->for($shop)->create(['active' => true]);
        foreach ([0, 1, 2] as $weekday) {
            BusinessHour::factory()->for($shop)->create(['weekday' => $weekday, 'opens_at' => '09:00', 'closes_at' => '18:00', 'closed' => false]);
        }
        BusinessHour::factory()->for($shop)->closed()->create(['weekday' => 3]);
        $this->actingAs($owner);

        return [$shop, $barber];
    }

    private function row(Barber $barber, int $weekday): array
    {
        return ['barber_id' => $barber->id, 'weekday' => $weekday, 'status' => 'available', 'starts_at' => '10:00', 'ends_at' => '17:00'];
    }

    private function version(Barbershop $shop): string
    {
        return $this->get(route('tenant.barber-availability.index', $shop, false))->viewData('weekly')['version'];
    }

    private function endpoint(Barbershop $shop): string
    {
        return route('tenant.barber-availability.partial', $shop, false);
    }

    private function savePartial(Barbershop $shop, array $rows): TestResponse
    {
        return $this->putJson($this->endpoint($shop), ['rows' => $rows, 'version' => $this->version($shop)]);
    }
}
