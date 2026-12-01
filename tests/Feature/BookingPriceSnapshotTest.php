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
use App\Notifications\PublicBookingConfirmed;
use App\Support\AppointmentScheduler;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingPriceSnapshotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-10-04 08:00:00 America/Mexico_City');
    }

    public function test_public_booking_displays_and_snapshots_the_enabled_barber_override(): void
    {
        Notification::fake();
        [$shop, $barber, $service] = $this->bookingContext('12.50');
        $shop->update(['barbers_can_edit_service_prices' => true]);

        $this->get(route('public.booking.create', [
            'barbershop' => $shop,
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'date' => '2026-10-05',
        ]))->assertOk()->assertSee('12.50')->assertDontSee('25.00');
        $this->getJson(route('public.booking.create', ['barbershop' => $shop, 'barber_id' => $barber->id]))
            ->assertOk()->assertJsonPath('services.0.price', '12.50');

        $user = User::factory()->create();
        $this->actingAs($user);
        $summary = $this->postJson(route('public.booking.summary', $shop), [
            'service_id' => $service->id,
            'slot' => $barber->id.'|2026-10-05T10:00',
            'name' => 'Cliente',
            'email' => $user->email,
            'price' => '0.01',
        ])->assertOk()->assertJsonPath('summary.price', '12.50');
        $cookie = $summary->getCookie(config('session.cookie'));
        $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());
        $this->post(route('public.booking.summary', $shop), [
            'service_id' => $service->id,
            'slot' => $barber->id.'|2026-10-05T10:00',
            'name' => 'Cliente',
            'email' => $user->email,
        ])->assertOk()->assertSee('12.50')->assertDontSee('25.00');
        $this->postJson(route('public.booking.store', $shop), ['draft_id' => $summary->json('draft_id'), 'price' => '0.01'])
            ->assertOk()->assertJsonPath('summary.price', '12.50');

        $appointment = Appointment::query()->sole();
        $this->assertSame('12.50', $appointment->price);
        $this->assertSame('25.00', $service->fresh()->price);
        Notification::assertSentOnDemand(PublicBookingConfirmed::class, fn (PublicBookingConfirmed $notification): bool => $notification->summary['price'] === '12.50');
    }

    public function test_tenant_created_appointment_snapshots_the_enabled_override(): void
    {
        [$shop, $barber, $service] = $this->bookingContext('17.25');
        $shop->update(['barbers_can_edit_service_prices' => true]);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);

        $this->actingAs($owner)->post(route('tenant.appointments.store', $shop, false), [
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'starts_at' => '2026-10-05T10:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'barbershop_id' => $shop->id,
            'barber_id' => $barber->id,
            'service_id' => $service->id,
            'price' => '17.25',
        ]);
    }

    public function test_tenant_scheduler_uses_the_effective_price_and_zero_override_is_valid(): void
    {
        [$shop, $barber, $service] = $this->bookingContext('0.00');
        $shop->update(['barbers_can_edit_service_prices' => true]);

        $appointment = app(AppointmentScheduler::class)->schedule(
            barbershop: $shop,
            barber: $barber,
            service: $service,
            customer: null,
            startsAt: Carbon::parse('2026-10-05 10:00:00 America/Mexico_City'),
        );

        $this->assertSame('0.00', $appointment->price);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'price' => '0.00']);
    }

    public function test_public_service_listing_reads_all_barber_overrides_in_one_pivot_query(): void
    {
        [$shop, $barber] = $this->bookingContext('12.50');
        $barber->services()->syncWithoutDetaching([
            Service::factory()->for($shop)->create(['price' => '30.00'])->id => ['price_override' => '22.00'],
            Service::factory()->for($shop)->create(['price' => '35.00'])->id => ['price_override' => '27.00'],
        ]);
        $shop->update(['barbers_can_edit_service_prices' => true]);
        $pivotQueries = [];
        DB::listen(function (QueryExecuted $query) use (&$pivotQueries): void {
            if (str_contains(strtolower($query->sql), 'barber_service')) {
                $pivotQueries[] = $query->sql;
            }
        });

        $this->getJson(route('public.booking.create', ['barbershop' => $shop, 'barber_id' => $barber->id]))
            ->assertOk()->assertJsonCount(3, 'services');

        $this->assertLessThanOrEqual(2, count($pivotQueries));
    }

    public function test_disabling_prices_uses_the_base_and_reenabling_restores_the_saved_override(): void
    {
        [$shop, $barber, $service] = $this->bookingContext('12.50');
        $shop->update(['barbers_can_edit_service_prices' => true]);

        $this->getJson(route('public.booking.create', ['barbershop' => $shop, 'barber_id' => $barber->id]))
            ->assertJsonPath('services.0.price', '12.50');
        $shop->update(['barbers_can_edit_service_prices' => false]);
        $this->getJson(route('public.booking.create', ['barbershop' => $shop, 'barber_id' => $barber->id]))
            ->assertJsonPath('services.0.price', '25.00');
        $this->assertSame('12.50', number_format((float) $barber->services()->whereKey($service->id)->firstOrFail()->pivot->price_override, 2, '.', ''));

        $shop->update(['barbers_can_edit_service_prices' => true]);
        $this->getJson(route('public.booking.create', ['barbershop' => $shop, 'barber_id' => $barber->id]))
            ->assertJsonPath('services.0.price', '12.50');
        $barber->services()->updateExistingPivot($service->id, ['price_override' => null]);
        $this->getJson(route('public.booking.create', ['barbershop' => $shop, 'barber_id' => $barber->id]))
            ->assertJsonPath('services.0.price', '25.00');
    }

    public function test_toggle_drift_rejects_public_confirmation_without_creating_an_appointment(): void
    {
        [$shop, $barber, $service] = $this->bookingContext('12.50');
        $shop->update(['barbers_can_edit_service_prices' => true]);
        $user = User::factory()->create();
        $this->actingAs($user);
        $summary = $this->postJson(route('public.booking.summary', $shop), [
            'service_id' => $service->id,
            'slot' => $barber->id.'|2026-10-05T10:00',
            'name' => 'Cliente',
            'email' => $user->email,
        ])->assertOk();
        $cookie = $summary->getCookie(config('session.cookie'));
        $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());
        $shop->update(['barbers_can_edit_service_prices' => false]);

        $this->postJson(route('public.booking.store', $shop), ['draft_id' => $summary->json('draft_id')])
            ->assertUnprocessable()->assertJsonValidationErrors('slot');

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_public_confirmation_rejects_override_drift_without_creating_an_appointment(): void
    {
        [$shop, $barber, $service] = $this->bookingContext('12.50');
        $shop->update(['barbers_can_edit_service_prices' => true]);
        $user = User::factory()->create();
        $this->actingAs($user);
        $summary = $this->postJson(route('public.booking.summary', $shop), [
            'service_id' => $service->id,
            'slot' => $barber->id.'|2026-10-05T10:00',
            'name' => 'Cliente',
            'email' => $user->email,
        ])->assertOk();
        $cookie = $summary->getCookie(config('session.cookie'));
        $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());
        $barber->services()->updateExistingPivot($service->id, ['price_override' => '18.75']);

        $this->postJson(route('public.booking.store', $shop), ['draft_id' => $summary->json('draft_id')])
            ->assertUnprocessable()->assertJsonValidationErrors('slot');

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    /** @return array{Barbershop, Barber, Service} */
    private function bookingContext(string $override): array
    {
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $service = Service::factory()->for($shop)->create(['price' => '25.00', 'duration_minutes' => 30, 'active' => true]);
        $barber = Barber::factory()->for($shop)->create(['active' => true]);
        $barber->services()->sync([$service->id => ['price_override' => $override]]);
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

        return [$shop, $barber, $service];
    }
}
