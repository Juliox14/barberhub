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
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingAssignmentPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-05 08:00:00 UTC');
    }

    public function test_any_barber_lists_eligible_services_from_minimum_effective_price_and_assigns_that_professional(): void
    {
        [$shop, $service, $barbers] = $this->context();
        $shop->update(['barbers_can_edit_service_prices' => true]);
        $barbers[0]->services()->updateExistingPivot($service->id, ['price_override' => '45.00']);
        $barbers[1]->services()->updateExistingPivot($service->id, ['price_override' => '35.00']);
        $ineligible = Service::factory()->for($shop)->create(['name' => 'Solo inactivo']);
        $barbers[1]->services()->syncWithoutDetaching([$ineligible->id]);
        $barbers[1]->update(['active' => false]);

        $this->getJson(route('public.booking.create', ['barbershop' => $shop, 'barber_id' => 'any']))
            ->assertOk()
            ->assertJsonPath('services.0.id', $service->id)
            ->assertJsonPath('services.0.price', '45.00');

        $barbers[1]->update(['active' => true]);
        $this->getJson(route('public.booking.create', ['barbershop' => $shop, 'barber_id' => 'any']))
            ->assertOk()
            ->assertJsonPath('services.0.price', '35.00');
        $this->get(route('public.booking.create', [
            'barbershop' => $shop,
            'barber_id' => 'any',
            'service_id' => $service->id,
            'date' => '2026-10-05',
        ]))->assertOk()->assertSee('Desde $35.00')->assertSee($barbers[1]->display_name)->assertSee('data-price="35.00"', false);

        $this->getJson(route('public.availability', [
            'barbershop' => $shop,
            'service_id' => $service->id,
            'date' => '2026-10-05',
            'barber_id' => 'any',
        ]))->assertOk()->assertJsonPath('slots.0.barber_id', $barbers[1]->id);
    }

    public function test_any_barber_least_load_policy_counts_only_active_scheduled_appointments_on_the_local_day(): void
    {
        [$shop, $service, $barbers] = $this->context();
        $shop->update(['booking_assignment_policy' => 'least_daily_appointments']);
        Appointment::factory()->for($shop)->for($barbers[0])->for($service)->create([
            'starts_at' => '2026-10-05 09:00:00',
            'status' => Appointment::STATUS_SCHEDULED,
        ]);

        $this->getJson(route('public.availability', [
            'barbershop' => $shop,
            'service_id' => $service->id,
            'date' => '2026-10-05',
            'barber_id' => 'any',
        ]))->assertOk()->assertJsonPath('slots.0.barber_id', $barbers[1]->id);
    }

    public function test_any_barber_stable_order_policy_uses_professional_id_as_the_tie_breaker(): void
    {
        [$shop, $service, $barbers] = $this->context();
        $shop->update(['booking_assignment_policy' => 'stable_order']);

        $this->getJson(route('public.availability', [
            'barbershop' => $shop,
            'service_id' => $service->id,
            'date' => '2026-10-05',
            'barber_id' => 'any',
        ]))->assertOk()->assertJsonPath('slots.0.barber_id', min($barbers[0]->id, $barbers[1]->id));
    }

    public function test_any_barber_summary_and_confirmation_keep_the_policy_assigned_professional_and_effective_price(): void
    {
        Notification::fake();
        [$shop, $service, $barbers] = $this->context();
        $shop->update(['barbers_can_edit_service_prices' => true]);
        $barbers[0]->services()->updateExistingPivot($service->id, ['price_override' => '45.00']);
        $barbers[1]->services()->updateExistingPivot($service->id, ['price_override' => '35.00']);
        $user = User::factory()->create();
        $this->actingAs($user);
        $slot = $this->getJson(route('public.availability', [
            'barbershop' => $shop,
            'service_id' => $service->id,
            'date' => '2026-10-05',
            'barber_id' => 'any',
        ]))->assertOk()->json('slots.0');

        $summaryResponse = $this->postJson(route('public.booking.summary', $shop), [
            'barber_id' => 'any',
            'service_id' => $service->id,
            'slot' => $slot['barber_id'].'|'.$slot['starts_at'],
            'name' => 'Cliente',
            'email' => $user->email,
        ])->assertOk()->assertJsonPath('summary.barber', $barbers[1]->display_name)
            ->assertJsonPath('summary.price', '35.00');
        $cookie = $summaryResponse->getCookie(config('session.cookie'));
        $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());
        $draft = $summaryResponse->json('draft_id');

        $this->postJson(route('public.booking.store', $shop), ['draft_id' => $draft])
            ->assertOk()->assertJsonPath('confirmed', true);
        $appointment = Appointment::query()->sole();
        $this->assertSame($barbers[1]->id, $appointment->barber_id);
        $this->assertSame('35.00', $appointment->price);
    }

    public function test_any_barber_store_rejects_a_filled_assigned_slot_without_reassigning(): void
    {
        [$shop, $service, $barbers] = $this->context();
        $user = User::factory()->create();
        $this->actingAs($user);
        $slot = $this->getJson(route('public.availability', [
            'barbershop' => $shop,
            'service_id' => $service->id,
            'date' => '2026-10-05',
            'barber_id' => 'any',
        ]))->assertOk()->json('slots.0');
        $summary = $this->postJson(route('public.booking.summary', $shop), [
            'barber_id' => 'any',
            'service_id' => $service->id,
            'slot' => $slot['barber_id'].'|'.$slot['starts_at'],
            'name' => 'Cliente',
            'email' => $user->email,
        ])->assertOk();
        $cookie = $summary->getCookie(config('session.cookie'));
        $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());
        Appointment::factory()->for($shop)->for($barbers[0])->for($service)->create([
            'starts_at' => '2026-10-05 10:00:00',
            'ends_at' => '2026-10-05 10:30:00',
        ]);

        $this->postJson(route('public.booking.store', $shop), ['draft_id' => $summary->json('draft_id')])
            ->assertUnprocessable()->assertJsonValidationErrors('slot');
        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_owner_can_save_assignment_policy_and_invalid_or_omitted_values_do_not_overwrite_it(): void
    {
        $shop = Barbershop::factory()->create(['booking_assignment_policy' => 'stable_order']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create([
            'role' => Membership::ROLE_OWNER,
            'status' => Membership::STATUS_ACTIVE,
        ]);
        $payload = ['brand_primary_color' => '#496C35'];

        $this->actingAs($owner)->from(route('tenant.branding.edit', $shop, false))
            ->put(route('tenant.branding.update', $shop, false), $payload)
            ->assertRedirect(route('tenant.branding.edit', $shop, false));
        $this->assertSame('stable_order', $shop->fresh()->booking_assignment_policy);

        $invalidPayload = array_merge($payload, ['brand_primary_color' => '#225588', 'booking_assignment_policy' => 'invalid']);
        $this->from(route('tenant.branding.edit', $shop, false))
            ->put(route('tenant.branding.update', $shop, false), $invalidPayload)
            ->assertSessionHasErrors('booking_assignment_policy');
        $this->assertSame('stable_order', $shop->fresh()->booking_assignment_policy);
        $this->assertSame('#496C35', $shop->fresh()->brand_primary_color);

        $this->put(route('tenant.branding.update', $shop, false), $payload + ['booking_assignment_policy' => 'least_daily_appointments'])
            ->assertRedirect(route('tenant.branding.edit', $shop, false));
        $this->assertSame('least_daily_appointments', $shop->fresh()->booking_assignment_policy);
    }

    public function test_assignment_policy_control_is_in_barbershop_settings_instead_of_branding(): void
    {
        $shop = Barbershop::factory()->create(['booking_assignment_policy' => 'stable_order']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create([
            'role' => Membership::ROLE_OWNER,
            'status' => Membership::STATUS_ACTIVE,
        ]);

        $this->actingAs($owner)->get(route('tenant.settings.edit', $shop, false))
            ->assertOk()
            ->assertSee('name="booking_assignment_policy"', false)
            ->assertSee('value="stable_order" selected', false);
        $this->get(route('tenant.branding.edit', $shop, false))
            ->assertOk()->assertDontSee('name="booking_assignment_policy"', false);
    }

    public function test_settings_saves_assignment_policy_without_changing_personal_price_toggle_behavior(): void
    {
        $shop = Barbershop::factory()->create(['booking_assignment_policy' => 'stable_order']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create([
            'role' => Membership::ROLE_OWNER,
            'status' => Membership::STATUS_ACTIVE,
        ]);
        $this->actingAs($owner);

        foreach (['lowest_price', 'least_daily_appointments', 'stable_order'] as $policy) {
            $this->put(route('tenant.settings.update', $shop, false), [
                'booking_assignment_policy' => $policy,
                'barbers_can_edit_service_prices' => '1',
            ])->assertSessionHasNoErrors()
                ->assertSessionHas('status', 'La configuración de la barbería se actualizó correctamente.')
                ->assertRedirect(route('tenant.settings.edit', $shop, false));
            $this->assertSame($policy, $shop->fresh()->booking_assignment_policy);
            $this->assertTrue($shop->fresh()->barbers_can_edit_service_prices);
        }

        $this->put(route('tenant.settings.update', $shop, false), [])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'La configuración de precios se actualizó correctamente.')
            ->assertRedirect(route('tenant.settings.edit', $shop, false));
        $this->assertSame('stable_order', $shop->fresh()->booking_assignment_policy);
        $this->assertFalse($shop->fresh()->barbers_can_edit_service_prices);
    }

    public function test_invalid_settings_policy_rejects_the_whole_update(): void
    {
        $shop = Barbershop::factory()->create([
            'booking_assignment_policy' => 'stable_order',
            'barbers_can_edit_service_prices' => true,
        ]);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create([
            'role' => Membership::ROLE_OWNER,
            'status' => Membership::STATUS_ACTIVE,
        ]);
        $this->actingAs($owner);

        foreach (['invalid', ''] as $policy) {
            $this->from(route('tenant.settings.edit', $shop, false))
                ->put(route('tenant.settings.update', $shop, false), ['booking_assignment_policy' => $policy])
                ->assertRedirect(route('tenant.settings.edit', $shop, false))
                ->assertSessionHasErrors(['booking_assignment_policy' => 'Selecciona una política de asignación válida.']);
            $this->assertSame('stable_order', $shop->fresh()->booking_assignment_policy);
            $this->assertTrue($shop->fresh()->barbers_can_edit_service_prices);
        }
    }

    public function test_any_barber_summary_rejects_a_slot_not_selected_by_the_configured_policy(): void
    {
        [$shop, $service, $barbers] = $this->context();
        $shop->update(['barbers_can_edit_service_prices' => true]);
        $barbers[0]->services()->updateExistingPivot($service->id, ['price_override' => '45.00']);
        $barbers[1]->services()->updateExistingPivot($service->id, ['price_override' => '35.00']);
        $user = User::factory()->create();
        $this->actingAs($user)->postJson(route('public.booking.summary', $shop), [
            'barber_id' => 'any',
            'service_id' => $service->id,
            'slot' => $barbers[0]->id.'|2026-10-05T10:00',
            'name' => 'Cliente',
            'email' => $user->email,
        ])->assertUnprocessable()->assertJsonValidationErrors('slot');

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    /** @return array{Barbershop, Service, array{Barber, Barber}} */
    private function context(): array
    {
        $shop = Barbershop::factory()->create();
        $service = Service::factory()->for($shop)->create(['duration_minutes' => 30, 'price' => '50.00']);
        $barbers = [
            Barber::factory()->for($shop)->create(['display_name' => 'Ana']),
            Barber::factory()->for($shop)->create(['display_name' => 'Bea']),
        ];
        BusinessHour::factory()->for($shop)->create([
            'weekday' => BusinessHour::WEEKDAY_MONDAY,
            'opens_at' => '10:00',
            'closes_at' => '11:00',
        ]);

        foreach ($barbers as $barber) {
            BarberAvailability::factory()->for($barber)->create([
                'weekday' => BusinessHour::WEEKDAY_MONDAY,
                'starts_at' => '10:00',
                'ends_at' => '11:00',
            ]);
            $barber->services()->sync([$service->id]);
        }

        return [$shop, $service, $barbers];
    }
}
