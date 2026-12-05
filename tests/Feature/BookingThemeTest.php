<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Membership;
use App\Models\User;
use App\Support\BrandingBookingPreview;
use App\Support\TenantBranding;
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

    public function test_invalid_theme_rejects_entire_branding_update(): void
    {
        $barbershop = Barbershop::factory()->create([
            'brand_primary_color' => '#808080',
            'booking_theme' => 'dark',
        ]);
        $owner = $this->createOwner($barbershop);

        $this->actingAs($owner)
            ->from(route('tenant.branding.edit', $barbershop, false))
            ->put(route('tenant.branding.update', $barbershop, false), [
                'brand_primary_color' => '#808080',
                'booking_theme' => 'sepia',
            ])
            ->assertRedirect(route('tenant.branding.edit', $barbershop, false))
            ->assertSessionHasErrors('booking_theme');

        $this->assertSame('#808080', $barbershop->fresh()->brand_primary_color);
        $this->assertSame('dark', $barbershop->fresh()->booking_theme);
    }

    public function test_dark_theme_accepts_brand_colors_when_automatic_ink_and_profile_text_remain_readable(): void
    {
        $barbershop = Barbershop::factory()->create([
            'brand_primary_color' => '#496C35',
            'booking_theme' => 'light',
        ]);
        $owner = $this->createOwner($barbershop);

        $this->actingAs($owner)
            ->put(route('tenant.branding.update', $barbershop, false), [
                'brand_primary_color' => '#2E4A36',
                'booking_theme' => 'dark',
            ])
            ->assertRedirect(route('tenant.branding.edit', $barbershop, false));

        $this->assertSame('#2E4A36', $barbershop->fresh()->brand_primary_color);
        $this->assertSame('dark', $barbershop->fresh()->booking_theme);

        $tokens = TenantBranding::resolve($barbershop->fresh());
        $this->assertSame('#FFFFFF', $tokens['primary_foreground']);
        $this->assertSame('#F7F3EB', $tokens['primary_text']);
        $preview = app(BrandingBookingPreview::class)->render($barbershop->fresh());
        $this->assertStringContainsString('--bh-brand-primary-text: #F7F3EB', $preview);

        $gray = TenantBranding::resolve(Barbershop::factory()->make([
            'brand_primary_color' => '#808080',
            'booking_theme' => 'light',
        ]));
        $this->assertSame('#191814', $gray['primary_text']);
        $this->assertTrue(TenantBranding::primaryColorPassesContrast('#808080', 'light'));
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
