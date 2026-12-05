<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Customer;
use App\Models\User;
use App\Support\CustomerAuthContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingCustomerAuthModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_exposes_one_accessible_modal_and_existing_tenant_branded_actions(): void
    {
        $barbershop = Barbershop::factory()->create(['name' => 'Corte Azul', 'brand_primary_color' => '#243c84']);

        $response = $this->get(route('public.booking.create', $barbershop))->assertOk();

        $response->assertSee('data-booking-auth-dialog', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('bh-booking-auth-action--ghost', false)
            ->assertSee('bh-booking-auth-action--primary', false)
            ->assertSee(route('customer.auth.login', $barbershop), false)
            ->assertSee(route('customer.auth.register', $barbershop), false)
            ->assertSee('--bh-brand-primary: #243C84', false);
        $this->assertSame(1, substr_count($response->getContent(), '<dialog '));
        $this->assertSame(2, substr_count($response->getContent(), 'data-booking-auth-open'));
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_direct_customer_forms_use_the_booking_visual_language_without_changing_staff_login(): void
    {
        $barbershop = Barbershop::factory()->create(['name' => 'Corte Azul']);

        foreach (['customer.auth.login', 'customer.auth.register', 'customer.auth.password.request'] as $route) {
            $this->get(route($route, $barbershop))->assertOk()
                ->assertSee('data-customer-auth-page', false)
                ->assertSee('Corte Azul')
                ->assertSee('bh-customer-auth', false)
                ->assertDontSee('Interior de una barbería')
                ->assertDontSee('Tu barbería,<br>', false)
                ->assertDontSee('images/isotipo.png', false);
        }

        $this->get(route('login'))->assertOk()
            ->assertSee('Bienvenido de nuevo')
            ->assertDontSee('data-customer-auth-page', false);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_verification_and_explicit_join_remain_contextual_and_do_not_join_on_get(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->unverified()->create();
        $contexts = app(CustomerAuthContext::class);
        $context = $contexts->issue($barbershop, CustomerAuthContext::VERIFICATION);
        $contexts->bindUser($context, $barbershop, $user);

        $this->get(route('customer.auth.verification.notice', ['barbershop' => $barbershop, 'context' => $context]))
            ->assertOk()->assertSee('data-customer-auth-page', false)->assertSee('Código de verificación');
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertDatabaseCount('customers', 0);

        $user->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($user)->get(route('customer.join.show', $barbershop))
            ->assertOk()->assertSee('data-customer-auth-page', false)->assertSee('Confirmar que quiero unirme');
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_booking_navigation_reflects_actual_customer_link_not_authentication_alone(): void
    {
        $barbershop = Barbershop::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('public.booking.create', $barbershop))->assertOk()
            ->assertSee('data-customer-state="unlinked"', false)->assertSee('data-booking-auth-open', false);
        $this->assertDatabaseCount('customers', 0);

        Customer::factory()->for($barbershop)->for($user)->create();
        $response = $this->get(route('public.booking.create', $barbershop))->assertOk()
            ->assertSee('data-customer-state="linked"', false)->assertSee('Mi perfil');
        $this->assertSame(0, substr_count($response->getContent(), 'data-booking-auth-open'));
    }
}
