<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_theme_defaults_to_light_and_owner_can_persist_dark_theme(): void
    {
        $barbershop = Barbershop::factory()->create();
        $owner = $this->createOwner($barbershop);

        $this->assertSame('light', $barbershop->fresh()->booking_theme);

        $this->actingAs($owner)
            ->put(route('tenant.branding.update', $barbershop, false), [
                'brand_primary_color' => '#808080',
                'booking_theme' => 'dark',
            ])
            ->assertRedirect(route('tenant.branding.edit', $barbershop, false));

        $this->assertDatabaseHas('barbershops', [
            'id' => $barbershop->id,
            'booking_theme' => 'dark',
        ]);

        $this->actingAs($owner)
            ->put(route('tenant.branding.update', $barbershop, false), [
                'brand_primary_color' => '#808080',
            ])
            ->assertRedirect(route('tenant.branding.edit', $barbershop, false));

        $this->assertSame('dark', $barbershop->fresh()->booking_theme);
    }

    public function test_invalid_theme_or_inaccessible_primary_color_rejects_entire_branding_update(): void
    {
        $barbershop = Barbershop::factory()->create([
            'brand_primary_color' => '#808080',
            'booking_theme' => 'dark',
        ]);
        $owner = $this->createOwner($barbershop);

        foreach ([
            ['booking_theme' => 'sepia', 'brand_primary_color' => '#808080'],
            ['booking_theme' => 'light', 'brand_primary_color' => '#808080'],
        ] as $changes) {
            $this->actingAs($owner)
                ->from(route('tenant.branding.edit', $barbershop, false))
                ->put(route('tenant.branding.update', $barbershop, false), [
                    'brand_primary_color' => $changes['brand_primary_color'],
                    'booking_theme' => $changes['booking_theme'],
                ])
                ->assertRedirect(route('tenant.branding.edit', $barbershop, false))
                ->assertSessionHasErrors();

            $this->assertSame('#808080', $barbershop->fresh()->brand_primary_color);
            $this->assertSame('dark', $barbershop->fresh()->booking_theme);
        }
    }

    private function createOwner(Barbershop $barbershop): User
    {
        $owner = User::factory()->create();
        Membership::factory()->for($owner)->for($barbershop)->create([
            'role' => Membership::ROLE_OWNER,
            'status' => Membership::STATUS_ACTIVE,
        ]);

        return $owner;
    }
}
