<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\CustomerPreference;
use App\Models\Membership;
use App\Models\Service;
use App\Models\User;
use App\Support\ModuleContainment;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_verified_customer_sees_only_own_completed_visits_in_tenant_time_and_can_update_preferences(): void
    {
        $shop = Barbershop::factory()->create([
            'timezone' => 'America/Mexico_City',
            'brand_primary_color' => '#225588',
        ]);
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create([
            'created_at' => '2024-02-03 12:00:00',
        ]);
        $barber = Barber::factory()->for($shop)->create(['display_name' => 'Barbero local']);
        $service = Service::factory()->for($shop)->create(['name' => 'Corte local']);
        $inactiveBarber = Barber::factory()->for($shop)->create(['active' => false]);
        $inactiveService = Service::factory()->for($shop)->create(['active' => false]);
        $foreignShop = Barbershop::factory()->create();
        $foreignBarber = Barber::factory()->for($foreignShop)->create();
        $foreignService = Service::factory()->for($foreignShop)->create();
        $completed = Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->completed()->create([
            'starts_at' => '2026-10-05 02:00:00',
        ]);
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->create([
            'status' => Appointment::STATUS_SCHEDULED,
            'starts_at' => '2026-10-06 10:00:00',
        ]);
        Appointment::factory()->for($shop)->for($barber)->for($service)->create([
            'customer_id' => null,
            'status' => Appointment::STATUS_COMPLETED,
        ]);
        Appointment::factory()->for($foreignShop)->for($foreignBarber)->for($foreignService)->completed()->create([
            'customer_id' => $customer->id,
        ]);
        CustomerPreference::factory()->for($customer)->create(['preferences' => [
            'preferred_barber_id' => $barber->id,
            'preferred_service_id' => $service->id,
            'notes' => 'Dejar volumen arriba.',
            'reminder_frequency' => 'monthly',
        ]]);

        $this->actingAs($user)->get(route('customer.profile.show', $shop))
            ->assertOk()
            ->assertDontSee('bh-profile-alert', false)
            ->assertSee('#225588')
            ->assertSee('4 de octubre de 2026')
            ->assertSee('8:00 p. m.')
            ->assertSee('Corte local')
            ->assertSee('Barbero local')
            ->assertSee('Cliente desde febrero de 2024')
            ->assertSee('1 visita')
            ->assertDontSee('Cita futura')
            ->assertViewHas('appointments', fn ($appointments): bool => $appointments->total() === 1
                && $appointments->first()->is($completed))
            ->assertViewHas('barbers', fn ($barbers): bool => $barbers->contains('id', $barber->id)
                && ! $barbers->contains('id', $inactiveBarber->id))
            ->assertViewHas('services', fn ($services): bool => $services->contains('id', $service->id)
                && ! $services->contains('id', $inactiveService->id));

        $this->actingAs($user)->followingRedirects()->put(route('customer.profile.preferences.update', $shop), [
            'preferred_barber_id' => $barber->id,
            'preferred_service_id' => $service->id,
            'notes' => 'Dejar un poco de largo arriba.',
        ])->assertOk()
            ->assertSee('Tus preferencias se guardaron.')
            ->assertSee('role="status"', false)
            ->assertSee('bh-profile-alert', false)
            ->assertDontSee('bh-profile-success');

        $this->assertSame([
            'preferred_barber_id' => $barber->id,
            'preferred_service_id' => $service->id,
            'notes' => 'Dejar un poco de largo arriba.',
            'reminder_frequency' => 'monthly',
        ], $customer->preference()->firstOrFail()->preferences);
    }

    public function test_profile_lists_all_upcoming_customer_appointments_in_tenant_order(): void
    {
        $this->travelTo('2026-10-01 12:00:00 UTC');
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create();
        $barber = Barber::factory()->for($shop)->create(['display_name' => 'Barbero próximo']);
        $service = Service::factory()->for($shop)->create(['name' => 'Servicio próximo']);
        $upcomingAppointments = collect();

        for ($appointmentNumber = 0; $appointmentNumber < 11; $appointmentNumber++) {
            $upcomingAppointments->push(Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->create([
                'starts_at' => now('UTC')->addDays(2 + $appointmentNumber),
            ]));
        }
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->cancelled()->create([
            'starts_at' => now('UTC')->addDays(1),
        ]);
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->completed()->create([
            'starts_at' => now('UTC')->addDays(1),
        ]);
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->create([
            'status' => Appointment::STATUS_SCHEDULED,
            'starts_at' => now('UTC')->subMinute(),
        ]);
        $otherCustomer = Customer::factory()->for($shop)->create();
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($otherCustomer)->create([
            'starts_at' => now('UTC')->addDay(),
        ]);
        $foreignShop = Barbershop::factory()->create();
        Appointment::factory()->for($foreignShop)
            ->for(Barber::factory()->for($foreignShop)->create())
            ->for(Service::factory()->for($foreignShop)->create())
            ->create([
                'customer_id' => $customer->id,
                'starts_at' => now('UTC')->addDay(),
            ]);

        $response = $this->actingAs($user)->get(route('customer.profile.show', $shop));

        $response->assertOk()
            ->assertSee('Próximas citas')
            ->assertSee('Servicio próximo')
            ->assertSee('Barbero próximo')
            ->assertViewHas('upcomingAppointments', fn ($appointments): bool => $appointments->pluck('id')->all() === $upcomingAppointments
                ->sortBy('starts_at')->pluck('id')->all());
    }

    public function test_profile_renders_manageable_upcoming_appointments_with_signed_actions_and_confirmation(): void
    {
        $this->travelTo('2026-10-01 12:00:00 UTC');
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create();
        $barber = Barber::factory()->for($shop)->create(['display_name' => 'Barbero próximo']);
        $service = Service::factory()->for($shop)->create(['name' => 'Servicio próximo']);
        $appointments = collect();

        foreach ([3, 2, 1] as $daysAhead) {
            $appointments->push(Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->create([
                'starts_at' => now('UTC')->addDays($daysAhead),
            ]));
        }

        $response = $this->actingAs($user)->get(route('customer.profile.show', $shop));

        $response->assertOk()
            ->assertSee('Próximas citas')
            ->assertSee('Servicio próximo')
            ->assertSee('Barbero próximo')
            ->assertSee('Programada')
            ->assertSee('viernes 2 de octubre de 2026 · 6:00 a. m.')
            ->assertSee('Reagendar')
            ->assertSee('Cancelar')
            ->assertSee('¿Cancelar esta cita?')
            ->assertSee('viernes 2 de octubre de 2026 · 6:00 a. m.')
            ->assertViewHas('upcomingAppointments', fn ($upcomingAppointments): bool => $upcomingAppointments->modelKeys() === $appointments
                ->sortBy('starts_at')->pluck('id')->all());

        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $cancelForms = $xpath->query('//*[@data-upcoming-cancel-form]');
        $this->assertSame(3, $cancelForms->length);
        foreach ($cancelForms as $form) {
            $this->assertTrue(URL::hasValidSignature(Request::create($form->getAttribute('action'))));
            $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);
        }
        foreach ($xpath->query('//section[@id="upcoming-appointments"]//a[contains(@href, "signature=")]') as $rescheduleLink) {
            $this->assertTrue(URL::hasValidSignature(Request::create($rescheduleLink->getAttribute('href'))));
        }
        $this->assertSame(3, $xpath->query('//section[@id="upcoming-appointments"]//dialog[not(@open)]')->length);
        $this->assertSame(1, $xpath->query('//section[@id="upcoming-appointments"]/following-sibling::section[@aria-labelledby="history-heading"]')->length);
        $this->assertSame(3, $xpath->query('//section[@id="upcoming-appointments"]//a[contains(@href, "signature=")]')->length);
        $firstCancelForm = $cancelForms->item(0);

        $this->post($firstCancelForm->getAttribute('action'))->assertRedirect();
        $this->assertDatabaseHas('appointments', [
            'id' => $appointments->sortBy('starts_at')->first()->id,
            'status' => Appointment::STATUS_CANCELLED,
        ]);
    }

    public function test_profile_hides_upcoming_management_actions_when_shop_or_appointment_is_unmanageable(): void
    {
        $this->travelTo('2026-10-01 12:00:00 UTC');
        $shop = Barbershop::factory()->create(['timezone' => 'UTC']);
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create();
        $barber = Barber::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create();
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->create([
            'starts_at' => now('UTC')->addHours(12),
        ]);
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->create([
            'starts_at' => now('UTC')->addHours(12)->subSecond(),
        ]);
        $this->travelTo('2026-10-01 12:00:00 UTC');

        $this->actingAs($user)->get(route('customer.profile.show', $shop))
            ->assertOk()
            ->assertSee('Reagendar')
            ->assertSee('12 horas')
            ->assertDontSee('data-management-unavailable', false);

        $shop->update(['status' => Barbershop::STATUS_INACTIVE]);
        $this->get(route('customer.profile.show', $shop))
            ->assertOk()
            ->assertSee('data-management-unavailable', false)
            ->assertSee('gestión de citas no está disponible', false)
            ->assertDontSee('Reagendar')
            ->assertSee('Tus visitas');

        $shop->update(['status' => Barbershop::STATUS_ACTIVE]);
        app(ModuleContainment::class)->suspend($shop, 'appointments', 'Prueba de disponibilidad');
        $this->get(route('customer.profile.show', $shop))
            ->assertOk()
            ->assertSee('data-management-unavailable', false)
            ->assertDontSee('Reagendar');
    }

    public function test_profile_prioritizes_the_next_tenant_appointment_and_shows_latest_visit_outside_history_pagination(): void
    {
        $this->travelTo('2026-10-01 12:00:00');
        $shop = Barbershop::factory()->create(['timezone' => 'America/Mexico_City']);
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create();
        $barber = Barber::factory()->for($shop)->create(['display_name' => 'Barbero habitual']);
        $service = Service::factory()->for($shop)->create(['name' => 'Corte reservado']);

        for ($visit = 0; $visit < 11; $visit++) {
            Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->completed()->create([
                'starts_at' => now()->subDays($visit + 1),
            ]);
        }
        $nextAppointmentAt = '2026-10-03 10:00:00';
        $nextAppointment = Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->create([
            'status' => Appointment::STATUS_SCHEDULED,
            'starts_at' => $nextAppointmentAt,
        ]);
        $otherCustomer = Customer::factory()->for($shop)->create();
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($otherCustomer)->create([
            'status' => Appointment::STATUS_SCHEDULED,
            'starts_at' => now()->addDay()->setTime(10, 0),
        ]);

        $response = $this->actingAs($user)->get(route('customer.profile.show', $shop).'?page=2');

        $response->assertOk()
            ->assertSee('Tu próxima cita')
            ->assertSee('Corte reservado')
            ->assertSee('sábado 3 de octubre · 4:00 a. m.')
            ->assertSee('Barbero habitual')
            ->assertSee('Reservar otra cita')
            ->assertViewHas('nextAppointment', fn ($appointment): bool => $appointment?->is($nextAppointment))
            ->assertViewHas('lastVisitAt', fn ($lastVisitAt): bool => $lastVisitAt?->isSameDay(now()->subDay()));
    }

    public function test_first_visit_profile_opens_compact_preferences_and_hides_disabled_reminder_action(): void
    {
        $shop = Barbershop::factory()->create();
        $user = User::factory()->create();
        Customer::factory()->for($shop)->for($user)->create();

        $response = $this->actingAs($user)->get(route('customer.profile.show', $shop));

        $response->assertOk()
            ->assertSee('Tu primera visita')
            ->assertSee('Reservar primera cita')
            ->assertSee('data-dialog-open="preferences-dialog"', false)
            ->assertSee('data-dialog-open="reminders-dialog"', false)
            ->assertSee('id="preferences-dialog"', false)
            ->assertSee('Próximas citas')
            ->assertSee('No tienes citas próximas')
            ->assertSee('Reservar una cita')
            ->assertDontSee('Actualizar frecuencia');
        $document = new DOMDocument;
        $document->loadHTML($response->getContent());
        $disableButton = (new DOMXPath($document))->query('//*[@data-reminder-disable]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $disableButton);
        $this->assertTrue($disableButton->hasAttribute('hidden'));
    }

    public function test_returning_customer_without_future_booking_is_prompted_to_book_again(): void
    {
        $shop = Barbershop::factory()->create();
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create();
        $barber = Barber::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create();
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->completed()->create([
            'starts_at' => now()->subDays(2),
        ]);

        $this->actingAs($user)->get(route('customer.profile.show', $shop))
            ->assertOk()
            ->assertSee('Nos alegra verte de nuevo')
            ->assertSee('Reservar de nuevo')
            ->assertDontSee('Tu primera visita');
    }

    public function test_enabled_reminders_show_update_and_disable_actions(): void
    {
        $shop = Barbershop::factory()->create();
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create();
        CustomerPreference::factory()->for($customer)->create(['preferences' => [
            'customer_reminders' => ['enabled' => true, 'frequency_months' => 1, 'activated_at' => now()->subDay()->toIso8601String()],
        ]]);

        $response = $this->actingAs($user)->get(route('customer.profile.show', $shop));

        $response->assertOk()
            ->assertSee('data-reminder-disable', false)
            ->assertSee('Actualizar frecuencia')
            ->assertSee('Activos para esta barbería');
        $document = new DOMDocument;
        $document->loadHTML($response->getContent());
        $disableButton = (new DOMXPath($document))->query('//*[@data-reminder-disable]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $disableButton);
        $this->assertFalse($disableButton->hasAttribute('hidden'));
    }

    public function test_preferences_dialog_reopens_with_validation_errors_and_old_input(): void
    {
        $shop = Barbershop::factory()->create();
        $user = User::factory()->create();
        Customer::factory()->for($shop)->for($user)->create();
        $profileUrl = route('customer.profile.show', $shop);

        $this->actingAs($user)->from($profileUrl)->put(route('customer.profile.preferences.update', $shop), [
            'preferred_barber_id' => 'invalid',
            'notes' => 'Mantener esta nota',
        ])->assertRedirect($profileUrl);

        $this->get($profileUrl)
            ->assertOk()
            ->assertSee('data-open-dialog="preferences-dialog"', false)
            ->assertSee('Mantener esta nota');
    }

    public function test_profile_requires_verified_customer_ownership_and_never_links_by_email_or_membership(): void
    {
        $shop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        Customer::factory()->for($shop)->for($owner)->create(['email' => $otherUser->email]);
        Membership::factory()->for($otherUser)->for($shop)->create(['role' => Membership::ROLE_BARBER]);

        $this->get(route('customer.profile.show', $shop))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('customer.profile.show', $shop))->assertNotFound();
        $this->actingAs($otherUser)->get(route('customer.profile.show', $shop))->assertNotFound();
        $this->actingAs($owner)->get(route('customer.profile.show', Barbershop::factory()->create()))->assertNotFound();
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_invalid_cross_tenant_or_inactive_preference_ids_do_not_mutate_preferences(): void
    {
        $shop = Barbershop::factory()->create();
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create();
        $otherShop = Barbershop::factory()->create();
        $inactiveBarber = Barber::factory()->for($shop)->create(['active' => false]);
        $foreignService = Service::factory()->for($otherShop)->create();
        CustomerPreference::factory()->for($customer)->create(['preferences' => [
            'notes' => 'Original',
            'future_setting' => ['enabled' => true],
        ]]);
        $original = $customer->preference()->firstOrFail()->preferences;
        $this->actingAs($user);

        $this->followingRedirects()->from(route('customer.profile.show', $shop))
            ->put(route('customer.profile.preferences.update', $shop), [
                'preferred_barber_id' => $inactiveBarber->id,
                'preferred_service_id' => $foreignService->id,
                'notes' => 'Alterado',
            ])->assertOk()
            ->assertSee('aria-describedby="preferred-barber-error"', false)
            ->assertSee('class="bh-profile-field-error"', false)
            ->assertSee('role="alert"', false)
            ->assertDontSee('Tus preferencias se guardaron.');
        $this->assertSame($original, $customer->preference()->firstOrFail()->preferences);
    }

    public function test_completed_history_is_paginated_and_reserve_links_use_active_tenant_options(): void
    {
        $shop = Barbershop::factory()->create();
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create();
        $barber = Barber::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create();
        for ($visit = 0; $visit < 11; $visit++) {
            Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->completed()->create([
                'starts_at' => now()->subDays($visit + 1),
            ]);
        }
        Appointment::factory()->for($shop)->for($barber)->for($service)->for($customer)->cancelled()->create();

        $this->actingAs($user)->get(route('customer.profile.show', $shop))
            ->assertOk()
            ->assertSee('11 visitas')
            ->assertSee('page=2')
            ->assertDontSee('Cancelar')
            ->assertViewHas('appointments', fn ($appointments): bool => $appointments->total() === 11
                && $appointments->count() === 10);
        $this->get(route('customer.profile.show', [$shop, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('appointments', fn ($appointments): bool => $appointments->count() === 1);
    }

    public function test_inactive_shop_allows_history_and_reminder_opt_out_but_blocks_preferences_and_activation(): void
    {
        $shop = Barbershop::factory()->create(['status' => Barbershop::STATUS_INACTIVE]);
        $user = User::factory()->create();
        $customer = Customer::factory()->for($shop)->for($user)->create();
        CustomerPreference::factory()->for($customer)->create(['preferences' => [
            'notes' => 'Preferencia histórica',
            'customer_reminders' => [
                'enabled' => true,
                'frequency_months' => 1,
                'activated_at' => '2026-08-01T10:00:00Z',
            ],
        ]]);

        $this->actingAs($user)->get(route('customer.profile.show', $shop))->assertOk();
        $this->put(route('customer.profile.preferences.update', $shop), ['notes' => 'No cambiar'])->assertNotFound();
        $this->putJson(route('customer.profile.reminders.update', $shop), ['enabled' => false])
            ->assertOk()
            ->assertJsonPath('enabled', false);
        $this->putJson(route('customer.profile.reminders.update', $shop), [
            'enabled' => true,
            'frequency_months' => 1,
        ])->assertForbidden();

        $preferences = $customer->preference()->firstOrFail()->preferences;
        $this->assertSame('Preferencia histórica', $preferences['notes']);
        $this->assertFalse($preferences['customer_reminders']['enabled']);
    }

    public function test_profile_link_is_customer_only_and_booking_page_still_renders(): void
    {
        $shop = Barbershop::factory()->create();
        $user = User::factory()->create();
        Customer::factory()->for($shop)->for($user)->create();

        $this->actingAs($user)->get(route('public.booking.create', $shop))
            ->assertOk()
            ->assertSee(route('customer.profile.show', $shop))
            ->assertSee('Mi perfil')
            ->assertDontSee(route('customer.join.show', $shop));
        $this->app['auth']->forgetGuards();
        $this->get(route('public.booking.create', $shop))
            ->assertOk()
            ->assertDontSee(route('customer.profile.show', $shop))
            ->assertSee(route('customer.auth.login', $shop))
            ->assertSee(route('customer.auth.register', $shop))
            ->assertSee('Únete a '.$shop->name);
    }

    public function test_authenticated_customer_without_tenant_link_sees_contextual_join_action(): void
    {
        $shop = Barbershop::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('public.booking.create', $shop))
            ->assertOk()
            ->assertSee(route('customer.join.show', $shop))
            ->assertSee('Únete a '.$shop->name)
            ->assertDontSee(route('customer.profile.show', $shop))
            ->assertDontSee(route('login'));
    }
}
