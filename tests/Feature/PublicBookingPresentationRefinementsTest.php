<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBookingPresentationRefinementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-10-05 08:00:00 UTC');
    }

    public function test_booking_markup_prefixes_visible_prices_while_service_api_keeps_numeric_strings(): void
    {
        $shop = Barbershop::factory()->create();
        $barber = Barber::factory()->for($shop)->create();
        $service = Service::factory()->for($shop)->create(['price' => '0.00']);
        $barber->services()->sync([$service->id]);

        $page = $this->get(route('public.booking.create', [$shop, 'barber_id' => $barber->id, 'service_id' => $service->id]))->assertOk();
        $page->assertSee('$0.00')->assertSee('data-service-price="0.00"', false)
            ->assertSee('data-service-loading', false)
            ->assertSee('data-service-list', false);
        $html = new \DOMDocument;
        $html->loadHTML($page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $prices = (new \DOMXPath($html))->query('//*[@data-booking-price]');
        $this->assertSame(3, $prices->length);
        foreach ($prices as $price) {
            $this->assertSame('$0.00', trim($price->textContent));
        }

        $anyBarberPage = $this->get(route('public.booking.create', [$shop, 'barber_id' => 'any', 'service_id' => $service->id]))->assertOk();
        $anyBarberPage->assertSee('Desde $0.00')->assertDontSee('$Desde');

        $this->getJson(route('public.booking.create', [$shop, 'barber_id' => $barber->id]))
            ->assertOk()
            ->assertJsonPath('services.0.price', '0.00');
    }
}
