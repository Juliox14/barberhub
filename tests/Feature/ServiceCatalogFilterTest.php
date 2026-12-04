<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Membership;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ServiceCatalogFilterTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['search', 'fade', ['Fade clásico', 'Fade pausado']])]
    #[TestWith(['search', 'toalla', ['Barba ritual']])]
    #[TestWith(['status', 'inactive', ['Fade pausado']])]
    #[TestWith(['category', 'uncategorized', ['Barba ritual']])]
    public function test_catalog_filters_services(string $filter, string $value, array $names): void
    {
        [$shop, $owner] = $this->catalog();

        $this->actingAs($owner)->get(route('tenant.services.index', ['barbershop' => $shop, $filter => $value], false))
            ->assertOk()
            ->assertViewHas('services', fn ($services) => $services->pluck('name')->sort()->values()->all() === collect($names)->sort()->values()->all());
    }

    public function test_filters_combine_with_sort_and_stay_inside_the_tenant(): void
    {
        [$shop, $owner, $category] = $this->catalog();
        Service::factory()->create(['name' => 'Fade ajeno', 'active' => true]);

        $this->actingAs($owner)->get(route('tenant.services.index', ['barbershop' => $shop, 'search' => 'fade', 'category' => $category->id, 'status' => 'active', 'sort' => 'price', 'direction' => 'desc'], false))
            ->assertOk()
            ->assertViewHas('services', fn ($services) => $services->pluck('name')->all() === ['Fade clásico']);

        $foreignCategory = ServiceCategory::factory()->create();
        $this->actingAs($owner)->get(route('tenant.services.index', ['barbershop' => $shop, 'category' => $foreignCategory->id], false))
            ->assertOk()
            ->assertViewHas('services', fn ($services) => $services->isEmpty())
            ->assertDontSee($foreignCategory->name);
    }

    public function test_empty_results_explain_how_to_clear_filters(): void
    {
        [$shop, $owner] = $this->catalog();

        $this->actingAs($owner)->get(route('tenant.services.index', ['barbershop' => $shop, 'search' => 'inexistente'], false))
            ->assertSee('No encontramos servicios')
            ->assertSee('Limpiar filtros');
    }

    private function catalog(): array
    {
        $shop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER]);
        $category = ServiceCategory::factory()->for($shop)->create(['name' => 'Cortes']);
        Service::factory()->create(['name' => 'Fade ajeno', 'description' => 'Con toalla caliente', 'active' => true]);
        Service::factory()->for($shop)->for($category, 'category')->create(['name' => 'Fade clásico', 'active' => true]);
        Service::factory()->for($shop)->for($category, 'category')->create(['name' => 'Fade pausado', 'active' => false]);
        Service::factory()->for($shop)->create(['name' => 'Barba ritual', 'description' => 'Con toalla caliente', 'service_category_id' => null, 'active' => true]);

        return [$shop, $owner, $category];
    }
}
