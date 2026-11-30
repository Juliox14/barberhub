<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Membership;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_a_category_for_their_barbershop(): void
    {
        $barbershop = Barbershop::factory()->create();
        $otherBarbershop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);

        $this->actingAs($owner)
            ->post(route('tenant.service-categories.store', $barbershop, false), [
                'name' => 'Cortes',
            ])
            ->assertRedirect(route('tenant.services.index', $barbershop, false));

        $this->assertDatabaseHas('service_categories', [
            'barbershop_id' => $barbershop->id,
            'name' => 'Cortes',
            'sort_order' => 0,
        ]);

        $this->actingAs($owner)
            ->post(route('tenant.service-categories.store', $barbershop, false), ['name' => 'Cortes'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('service_categories', 1);

        $this->actingAs(User::factory()->create()->forceFill(['is_platform_admin' => true]))
            ->post(route('tenant.service-categories.store', $otherBarbershop, false), ['name' => 'Cortes'])
            ->assertRedirect(route('tenant.services.index', $otherBarbershop, false));

        $this->assertDatabaseHas('service_categories', [
            'barbershop_id' => $otherBarbershop->id,
            'name' => 'Cortes',
        ]);
    }

    public function test_service_can_be_assigned_and_reassigned_only_to_its_barbershop_category(): void
    {
        $barbershop = Barbershop::factory()->create();
        $otherBarbershop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        $category = ServiceCategory::factory()->for($barbershop)->create(['name' => 'Cortes']);
        $otherCategory = ServiceCategory::factory()->for($otherBarbershop)->create(['name' => 'Cortes']);

        $this->actingAs($owner)
            ->post(route('tenant.services.store', $barbershop, false), [
                'name' => 'Corte clásico',
                'description' => null,
                'price' => '20.00',
                'duration_minutes' => 30,
                'service_category_id' => $category->id,
            ])
            ->assertRedirect(route('tenant.services.index', $barbershop, false));

        $service = Service::query()->where('name', 'Corte clásico')->firstOrFail();
        $this->assertSame($category->id, $service->service_category_id);

        $this->actingAs($owner)
            ->get(route('tenant.services.index', $barbershop, false))
            ->assertOk()
            ->assertSee('Cortes');

        $this->actingAs($owner)
            ->post(route('tenant.services.store', $barbershop, false), [
                'name' => 'Corte ajeno',
                'description' => null,
                'price' => '20.00',
                'duration_minutes' => 30,
                'service_category_id' => $otherCategory->id,
            ])
            ->assertSessionHasErrors('service_category_id');

        $this->assertDatabaseMissing('services', ['barbershop_id' => $barbershop->id, 'name' => 'Corte ajeno']);

        $this->actingAs($owner)
            ->put(route('tenant.services.update', [$barbershop, $service], false), [
                'name' => 'Corte clásico',
                'description' => null,
                'price' => '20.00',
                'duration_minutes' => 30,
                'active' => true,
                'service_category_id' => $otherCategory->id,
            ])
            ->assertSessionHasErrors('service_category_id');

        $this->assertSame($category->id, $service->fresh()->service_category_id);

        $this->actingAs($owner)
            ->put(route('tenant.services.update', [$barbershop, $service], false), [
                'name' => 'Corte clásico',
                'description' => null,
                'price' => '20.00',
                'duration_minutes' => 30,
                'active' => true,
                'service_category_id' => null,
            ])
            ->assertRedirect(route('tenant.services.index', $barbershop, false));

        $this->assertNull($service->fresh()->service_category_id);
    }

    public function test_category_can_be_renamed_and_moved_in_manual_order(): void
    {
        $barbershop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        $first = ServiceCategory::factory()->for($barbershop)->create(['name' => 'Cortes', 'sort_order' => 0]);
        $second = ServiceCategory::factory()->for($barbershop)->create(['name' => 'Barba', 'sort_order' => 1]);

        $this->actingAs($owner)
            ->put(route('tenant.service-categories.update', [$barbershop, $first], false), ['name' => 'Cortes y estilo'])
            ->assertRedirect(route('tenant.services.index', $barbershop, false));

        $this->post(route('tenant.service-categories.move-down', [$barbershop, $first], false))
            ->assertRedirect(route('tenant.services.index', $barbershop, false));

        $this->assertDatabaseHas('service_categories', ['id' => $first->id, 'name' => 'Cortes y estilo', 'sort_order' => 1]);
        $this->assertDatabaseHas('service_categories', ['id' => $second->id, 'sort_order' => 0]);

        $this->post(route('tenant.service-categories.move-up', [$barbershop, $first], false))
            ->assertRedirect(route('tenant.services.index', $barbershop, false));

        $this->assertDatabaseHas('service_categories', ['id' => $first->id, 'sort_order' => 0]);
        $this->assertDatabaseHas('service_categories', ['id' => $second->id, 'sort_order' => 1]);
    }

    public function test_deleting_category_unassigns_services_without_deleting_services_or_appointments(): void
    {
        $barbershop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        $category = ServiceCategory::factory()->for($barbershop)->create();
        $service = Service::factory()->for($barbershop)->create(['service_category_id' => $category->id]);
        $barber = Barber::factory()->for($barbershop)->create();
        $appointment = Appointment::factory()->for($barbershop)->for($barber)->for($service)->create();

        $this->actingAs($owner)
            ->delete(route('tenant.service-categories.destroy', [$barbershop, $category], false))
            ->assertRedirect(route('tenant.services.index', $barbershop, false));

        $this->assertDatabaseMissing('service_categories', ['id' => $category->id]);
        $this->assertDatabaseHas('services', ['id' => $service->id, 'service_category_id' => null]);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'service_id' => $service->id]);
    }

    public function test_barber_cannot_manage_categories_and_cross_tenant_categories_are_not_exposed(): void
    {
        $barbershop = Barbershop::factory()->create();
        $otherBarbershop = Barbershop::factory()->create();
        $barber = User::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($barber)->for($barbershop)->create(['role' => Membership::ROLE_BARBER]);
        Membership::factory()->for($owner)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);
        $category = ServiceCategory::factory()->for($otherBarbershop)->create();

        $this->actingAs($barber)
            ->post(route('tenant.service-categories.store', $barbershop, false), ['name' => 'No permitida'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('tenant.service-categories.destroy', [$barbershop, $category], false))
            ->assertNotFound();

        $this->assertModelExists($category);
    }
}
