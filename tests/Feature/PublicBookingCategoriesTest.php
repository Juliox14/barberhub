<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBookingCategoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-10-05 08:00:00 UTC');
    }

    public function test_public_booking_groups_services_by_category_order_and_stable_category_id(): void
    {
        $shop = Barbershop::factory()->create();
        $barber = Barber::factory()->for($shop)->create();
        $later = ServiceCategory::factory()->for($shop)->create(['name' => 'Tratamientos', 'sort_order' => 4]);
        $firstTied = ServiceCategory::factory()->for($shop)->create(['name' => 'Cortes', 'sort_order' => 1]);
        $secondTied = ServiceCategory::factory()->for($shop)->create(['name' => 'Barba', 'sort_order' => 1]);
        ServiceCategory::factory()->for($shop)->create(['name' => 'Vacía', 'sort_order' => 0]);
        $services = collect([
            Service::factory()->for($shop)->create(['name' => 'Tinte', 'service_category_id' => $later->id]),
            Service::factory()->for($shop)->create(['name' => 'Corte', 'service_category_id' => $firstTied->id]),
            Service::factory()->for($shop)->create(['name' => 'Perfilado', 'service_category_id' => $secondTied->id]),
            Service::factory()->for($shop)->create(['name' => 'Sin categoría']),
        ]);
        $barber->services()->sync($services->pluck('id'));

        $response = $this->get(route('public.booking.create', [$shop, 'barber_id' => $barber->id]));

        $html = $response->assertOk()->getContent();
        $document = new \DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $headings = (new \DOMXPath($document))->query('//*[@data-service-list]/h3');
        $this->assertSame(['Cortes', 'Barba', 'Tratamientos', 'Otros servicios'], array_map(
            static fn (\DOMElement $heading): string => $heading->textContent,
            iterator_to_array($headings),
        ));
        $this->assertStringNotContainsString('Vacía', $html);
    }

    public function test_public_booking_json_keeps_service_fields_and_adds_category_metadata_for_only_active_offerings(): void
    {
        $shop = Barbershop::factory()->create();
        $barber = Barber::factory()->for($shop)->create();
        $category = ServiceCategory::factory()->for($shop)->create(['name' => 'Cortes', 'sort_order' => 3]);
        $earlierCategory = ServiceCategory::factory()->for($shop)->create(['name' => 'Barba', 'sort_order' => 1]);
        $offered = Service::factory()->for($shop)->create(['name' => 'Corte disponible', 'service_category_id' => $category->id]);
        $earlierOffered = Service::factory()->for($shop)->create(['name' => 'Zeta barba', 'service_category_id' => $earlierCategory->id]);
        $uncategorized = Service::factory()->for($shop)->create(['name' => 'Otro servicio']);
        $inactive = Service::factory()->for($shop)->create(['name' => 'Corte inactivo', 'active' => false, 'service_category_id' => $category->id]);
        $notOffered = Service::factory()->for($shop)->create(['name' => 'No ofrecido']);
        $barber->services()->sync([$offered->id, $earlierOffered->id, $uncategorized->id, $inactive->id]);

        $response = $this->getJson(route('public.booking.create', [$shop, 'barber_id' => $barber->id]));

        $response->assertOk()
            ->assertJsonPath('services.0.id', $earlierOffered->id)
            ->assertJsonPath('services.0.name', 'Zeta barba')
            ->assertJsonPath('services.0.category_id', $earlierCategory->id)
            ->assertJsonPath('services.0.category_name', 'Barba')
            ->assertJsonPath('services.1.id', $offered->id)
            ->assertJsonPath('services.1.name', 'Corte disponible')
            ->assertJsonPath('services.1.description', $offered->description)
            ->assertJsonPath('services.1.price', $offered->price)
            ->assertJsonPath('services.1.duration_minutes', $offered->duration_minutes)
            ->assertJsonPath('services.1.category_id', $category->id)
            ->assertJsonPath('services.1.category_name', 'Cortes')
            ->assertJsonPath('services.2.id', $uncategorized->id)
            ->assertJsonPath('services.2.category_id', null)
            ->assertJsonPath('services.2.category_name', null)
            ->assertJsonMissing(['id' => $inactive->id])
            ->assertJsonMissing(['id' => $notOffered->id]);
    }

    public function test_public_booking_escapes_category_names_in_initial_html(): void
    {
        $shop = Barbershop::factory()->create();
        $barber = Barber::factory()->for($shop)->create();
        $category = ServiceCategory::factory()->for($shop)->create(['name' => '<script>bad()</script>']);
        $service = Service::factory()->for($shop)->create(['service_category_id' => $category->id]);
        $barber->services()->sync([$service->id]);

        $html = $this->get(route('public.booking.create', [$shop, 'barber_id' => $barber->id]))->assertOk()->getContent();

        $this->assertStringContainsString('&lt;script&gt;bad()&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>bad()</script>', $html);
    }

    public function test_booking_flow_keeps_professional_first_and_does_not_add_category_selection(): void
    {
        $shop = Barbershop::factory()->create();
        $barber = Barber::factory()->for($shop)->create();
        $category = ServiceCategory::factory()->for($shop)->create(['name' => 'Cortes']);
        $service = Service::factory()->for($shop)->create(['service_category_id' => $category->id]);
        $barber->services()->sync([$service->id]);

        $response = $this->get(route('public.booking.create', [$shop, 'barber_id' => $barber->id, 'service_id' => $service->id]));
        $html = $response->assertOk()->getContent();
        $this->assertStringContainsString('data-step-panel="1"', $html);
        $this->assertStringContainsString('data-step-panel="2"', $html);
        $this->assertStringContainsString('data-step-panel="3"', $html);
        $this->assertStringContainsString('name="service_id"', $html);
        $document = new \DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertSame(1, (new \DOMXPath($document))->query('//input[@name="service_id" and @value="'.$service->id.'" and @checked]')->length);
        $this->assertStringNotContainsString('name="category_id"', $html);
        $this->assertStringNotContainsString('name="category"', $html);
    }
}
