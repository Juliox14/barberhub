<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarvelioPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_guest_pages_render_the_configured_brand_safely(): void
    {
        $brand = 'Barvel <script>alert(1)</script>';
        config(['app.name' => $brand]);

        foreach (['/', '/login'] as $path) {
            $response = $this->get($path);

            $response->assertOk()
                ->assertSee($brand)
                ->assertDontSee($brand, false)
                ->assertSee('data-app-name="'.e($brand).'"', false);
        }
    }

    public function test_platform_page_uses_the_configured_brand_in_component_titles_and_copy(): void
    {
        config(['app.name' => 'Barvel Admin']);
        $platformAdmin = User::factory()->create(['is_platform_admin' => true]);

        $response = $this->actingAs($platformAdmin)->get(route('platform.dashboard', absolute: false));

        $response->assertOk()
            ->assertSee('Dashboard global · Barvel Admin')
            ->assertSee('Vista real de la plataforma Barvel Admin')
            ->assertSee('data-app-name="Barvel Admin"', false);
    }
}
