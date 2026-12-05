<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Membership;
use App\Models\Service;
use App\Models\User;
use App\Support\BrandingBookingPreview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingBookingPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_renders_the_shared_booking_view_without_booking_scripts_or_actions(): void
    {
        $this->withoutVite();
        $barbershop = Barbershop::factory()->create([
            'brand_description' => 'Una experiencia cuidada',
        ]);

        $document = $this->app->make(BrandingBookingPreview::class)->render($barbershop);

        $this->assertStringContainsString('bh-public-wizard', $document);
        $this->assertStringContainsString('Tu próxima cita,', $document);
        $this->assertStringContainsString('Una experiencia cuidada', $document);
        $this->assertStringNotContainsString('<script', $document);
        $this->assertStringNotContainsString('data-public-booking', $document);
        $this->assertStringNotContainsString('data-availability-url=', $document);
        $this->assertStringNotContainsString('data-issue-url=', $document);
    }

    public function test_preview_uses_the_persisted_plain_text_heading_and_escapes_markup(): void
    {
        $this->withoutVite();
        $barbershop = Barbershop::factory()->create([
            'booking_heading' => '<img src=x onerror=alert(1)> Reserva ya',
        ]);

        $document = $this->app->make(BrandingBookingPreview::class)->render($barbershop);

        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt; Reserva ya', $document);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $document);
        $this->assertStringNotContainsString('Tu próxima cita,', $document);
    }

    public function test_preview_uses_the_persisted_booking_theme_and_matching_accessible_palette(): void
    {
        $this->withoutVite();
        $barbershop = Barbershop::factory()->create([
            'booking_theme' => 'dark',
            'brand_primary_color' => '#777777',
        ]);

        $document = $this->app->make(BrandingBookingPreview::class)->render($barbershop);

        $this->assertStringContainsString('data-theme="dark"', $document);
        $this->assertStringContainsString('--bh-brand-surface: #151411', $document);
        $this->assertStringContainsString('--bh-canvas: #F7F3EB', $document);
        $this->assertStringContainsString('--bh-brand-primary: #777777', $document);
    }

    public function test_preview_uses_the_default_booking_heading_for_existing_shops(): void
    {
        $this->withoutVite();
        $barbershop = Barbershop::factory()->create();

        $document = $this->app->make(BrandingBookingPreview::class)->render($barbershop);

        $this->assertStringContainsString('Tu próxima cita, a tu manera.', $document);
    }

    public function test_preview_shows_only_the_first_booking_step_and_safe_location_details(): void
    {
        $this->withoutVite();
        $barbershop = Barbershop::factory()->create([
            'city' => 'Madrid',
            'latitude' => 40.4168,
            'longitude' => -3.7038,
        ]);
        Barber::factory()->for($barbershop)->create();

        $document = $this->app->make(BrandingBookingPreview::class)->render($barbershop);

        $this->assertStringContainsString('data-initial-step="1"', $document);
        $this->assertStringContainsString('data-step-panel="1"', $document);
        $this->assertStringContainsString('data-step-panel="2"', $document);
        $this->assertStringContainsString('Iniciar sesión', $document);
        $this->assertStringContainsString('aria-disabled="true"', $document);
        $this->assertStringContainsString('Madrid', $document);
        $this->assertStringContainsString('data-map-src="https://maps.google.com/maps?q=40.4168,-3.7038', $document);
        $this->assertStringNotContainsString('<iframe', $document);
    }

    public function test_preview_selects_any_barber_and_shows_only_eligible_dummy_services_with_from_prices(): void
    {
        $this->withoutVite();
        $barbershop = Barbershop::factory()->create();
        $service = Service::factory()->for($barbershop)->create(['name' => 'Corte de muestra', 'price' => '42.00']);
        Barber::factory()->for($barbershop)->create();
        $inactiveService = Service::factory()->for($barbershop)->create(['name' => 'Servicio no elegible', 'active' => false]);

        $document = $this->app->make(BrandingBookingPreview::class)->render($barbershop);

        $this->assertStringContainsString('name="barber_id" value="any" checked', $document);
        $this->assertStringContainsString('Cualquiera', $document);
        $this->assertStringContainsString('Corte de muestra', $document);
        $this->assertStringContainsString('Desde $42.00', $document);
        $this->assertStringContainsString('data-service-price-from="42.00"', $document);
        $this->assertStringNotContainsString($inactiveService->name, $document);
    }

    public function test_preview_only_contains_the_requested_tenant_content(): void
    {
        $this->withoutVite();
        $ownedShop = Barbershop::factory()->create([
            'name' => 'Mi barbería',
            'brand_description' => 'Cortes locales',
        ]);
        Barbershop::factory()->create([
            'name' => 'Otra barbería',
            'brand_description' => 'Contenido de otro negocio',
        ]);

        $document = $this->app->make(BrandingBookingPreview::class)->render($ownedShop);

        $this->assertStringContainsString('Mi barbería', $document);
        $this->assertStringContainsString('Cortes locales', $document);
        $this->assertStringNotContainsString('Otra barbería', $document);
        $this->assertStringNotContainsString('Contenido de otro negocio', $document);
    }

    public function test_platform_location_forms_keep_their_original_fields_without_branding_editor_behavior(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $barbershop = Barbershop::factory()->create();

        $createResponse = $this->actingAs($admin)
            ->get(route('platform.barbershops.create', absolute: false))
            ->assertOk();
        $this->assertPlatformLocationFields($createResponse->getContent());

        $editResponse = $this->get(route('platform.barbershops.edit', $barbershop, false))
            ->assertOk();
        $this->assertPlatformLocationFields($editResponse->getContent());
    }

    public function test_branding_location_fields_bind_drafts_and_open_advanced_details_for_location_errors(): void
    {
        $this->withoutVite();
        $barbershop = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create([
            'role' => Membership::ROLE_OWNER,
            'status' => Membership::STATUS_ACTIVE,
        ]);

        $initialResponse = $this->actingAs($owner)
            ->get(route('tenant.branding.edit', $barbershop, false))
            ->assertOk();
        $initialHtml = $initialResponse->getContent();
        $this->assertStringContainsString('x-on:change="setDraft(\'country_code\'', $initialHtml);
        $this->assertStringContainsString('x-on:input="setDraft(\'region\'', $initialHtml);
        $this->assertStringContainsString('x-on:input="setDraft(\'city\'', $initialHtml);
        $this->assertStringContainsString('x-on:input="setDraft(\'street_address\'', $initialHtml);
        $this->assertStringContainsString('x-on:input="setDraft(\'latitude\'', $initialHtml);
        $this->assertStringContainsString('x-on:input="setDraft(\'longitude\'', $initialHtml);
        $this->assertStringContainsString('x-on:input="setDraft(\'google_maps_embed_url\'', $initialHtml);
        $this->assertAdvancedLocationDetailsOpen($initialHtml, false);

        $this->from(route('tenant.branding.edit', $barbershop, false))
            ->put(route('tenant.branding.update', $barbershop, false), [
                'brand_primary_color' => '#123456',
                'brand_accent_color' => '#654321',
                'latitude' => '91.5',
                'longitude' => '181.5',
                'google_maps_embed_url' => '<iframe src="https://example.com"></iframe>',
            ])
            ->assertRedirect(route('tenant.branding.edit', $barbershop, false))
            ->assertSessionHasErrors(['latitude', 'longitude', 'google_maps_embed_url']);

        $errorResponse = $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('tenant.branding.edit', $barbershop, false))
            ->assertOk()
            ->assertSee('Revisa los campos marcados antes de guardar. Tus cambios no se aplicaron.');
        $this->assertAdvancedLocationDetailsOpen($errorResponse->getContent(), true);
    }

    public function test_map_preview_validates_the_draft_without_persisting_it(): void
    {
        $shop = Barbershop::factory()->create(['city' => 'Guardada']);
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER, 'status' => Membership::STATUS_ACTIVE]);
        $url = '/barbershops/'.$shop->slug.'/branding/location-preview';
        $before = $shop->fresh()->getAttributes();

        $this->actingAs($owner)->postJson($url, [
            'city' => 'Borrador',
            'google_maps_embed_url' => '<iframe src="https://www.google.com/maps/embed?pb=draft" onload="alert(1)"></iframe>',
        ])->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'data-map-src="https://www.google.com/maps/embed?pb=draft"') && str_contains($html, 'Borrador') && ! str_contains($html, 'onload'));
        $this->assertSame($before, $shop->fresh()->getAttributes());

        $this->postJson($url, ['latitude' => '40.4', 'longitude' => '-3.7', 'google_maps_embed_url' => ''])
            ->assertOk()->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'https://maps.google.com/maps?q=40.4,-3.7'));
        foreach (['https://evil.test/maps', 'javascript:alert(1)', 'https://www.google.com.evil.test/maps/embed?pb=x'] as $unsafe) {
            $this->postJson($url, ['google_maps_embed_url' => $unsafe])->assertUnprocessable()->assertJsonValidationErrors('google_maps_embed_url');
        }
        $this->postJson($url, ['latitude' => '91', 'longitude' => '0'])->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $this->postJson($url, ['latitude' => '1', 'longitude' => ''])->assertUnprocessable()->assertJsonValidationErrors('longitude');
        $this->assertSame($before, $shop->fresh()->getAttributes());
    }

    public function test_map_preview_preserves_owner_and_tenant_boundaries(): void
    {
        $shop = Barbershop::factory()->create();
        $other = Barbershop::factory()->create();
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($shop)->create(['role' => Membership::ROLE_OWNER, 'status' => Membership::STATUS_ACTIVE]);
        $url = '/barbershops/'.$shop->slug.'/branding/location-preview';
        $this->postJson($url, [])->assertUnauthorized();
        $this->actingAs($owner)->postJson('/barbershops/'.$other->slug.'/branding/location-preview', [])->assertForbidden();
        $member = User::factory()->create();
        Membership::factory()->for($member)->for($shop)->create(['role' => 'barber', 'status' => Membership::STATUS_ACTIVE]);
        $this->actingAs($member)->postJson($url, [])->assertForbidden();
    }

    private function assertPlatformLocationFields(string $html): void
    {
        $document = new \DOMDocument;
        $document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $fields = [
            'country_code' => ['select', 'country_code', []],
            'region' => ['input', 'region', ['maxlength' => '255']],
            'city' => ['input', 'city', ['maxlength' => '255']],
            'street_address' => ['input', 'street_address', ['maxlength' => '1000']],
            'latitude' => ['input', 'latitude', ['type' => 'number', 'step' => '0.0000001', 'min' => '-90', 'max' => '90']],
            'longitude' => ['input', 'longitude', ['type' => 'number', 'step' => '0.0000001', 'min' => '-180', 'max' => '180']],
            'google_maps_embed_url' => ['textarea', 'google_maps_embed_url', ['rows' => '4', 'maxlength' => '10000']],
        ];

        foreach ($fields as $id => [$tagName, $name, $expectedAttributes]) {
            $nodes = $xpath->query('//*[@id="'.$id.'"]');
            $this->assertNotFalse($nodes);
            $this->assertSame(1, $nodes->length, 'Expected one platform location field: '.$id);
            $field = $nodes->item(0);
            $this->assertNotNull($field);
            $this->assertSame($tagName, $field->nodeName);
            $this->assertSame($name, $field->getAttribute('name'));
            foreach ($expectedAttributes as $attribute => $value) {
                $this->assertSame($value, $field->getAttribute($attribute), 'Unexpected baseline location attribute '.$attribute.' on '.$id);
            }

            foreach ($field->attributes as $attribute) {
                $this->assertFalse(str_starts_with($attribute->name, 'x-on:'), 'Unexpected editor event binding on platform field: '.$id);
            }

            $this->assertSame(0, $xpath->query('ancestor::details', $field)->length, 'Platform field unexpectedly inside branding disclosure: '.$id);
        }

        $this->assertStringNotContainsString('Opciones avanzadas del mapa y coordenadas', $html);
    }

    private function assertAdvancedLocationDetailsOpen(string $html, bool $isOpen): void
    {
        $document = new \DOMDocument;
        $document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $details = $xpath->query('//details[summary[contains(normalize-space(.), "Opciones avanzadas del mapa y coordenadas")]]');
        $this->assertNotFalse($details);
        $this->assertSame(1, $details->length);
        $this->assertSame($isOpen, $details->item(0)->hasAttribute('open'));
    }
}
