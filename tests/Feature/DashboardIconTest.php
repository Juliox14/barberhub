<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Tests\TestCase;

class DashboardIconTest extends TestCase
{
    public function test_icons_render_local_assets_decoratively_with_inherited_color(): void
    {
        $html = Blade::render('<x-ui.icon name="calendar" class="h-6 w-6 text-barvelio-gold" />');

        $this->assertStringContainsString('images/icons/dashboard-calendar.png', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('bg-current', $html);
        $this->assertStringContainsString('mask-image:', $html);
        $this->assertStringContainsString('h-6 w-6 text-barvelio-gold', $html);
        $this->assertStringNotContainsString('img.icons8.com', $html);
    }

    public function test_meaningful_icons_can_expose_an_accessible_label(): void
    {
        $html = Blade::render('<x-ui.icon name="refresh" label="Actualizar agenda" />');

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('aria-label="Actualizar agenda"', $html);
        $this->assertStringNotContainsString('aria-hidden="true"', $html);
    }

    public function test_registered_semantic_names_use_existing_local_icons_from_one_family(): void
    {
        $this->assertSame('ios7', config('dashboard-icons.pack'));
        $icons = config('dashboard-icons.icons');
        $this->assertIsArray($icons);

        foreach (['calendar', 'completed', 'pending', 'stale', 'occupancy', 'hours', 'team', 'clients', 'services', 'income', 'availability', 'alert', 'profile', 'refresh', 'add', 'next', 'finished', 'day-off', 'empty', 'arrow-right', 'home', 'menu', 'close', 'status'] as $name) {
            $this->assertArrayHasKey($name, $icons);
            $this->assertStringStartsWith('images/icons/', $icons[$name]);
            $this->assertStringNotContainsString('..', $icons[$name]);
            $dimensions = getimagesize(public_path($icons[$name]));
            $this->assertIsArray($dimensions);
            $this->assertSame(IMAGETYPE_PNG, $dimensions[2]);
            $this->assertStringContainsString('aria-hidden="true"', Blade::render('<x-ui.icon :name="$name" />', ['name' => $name]));
        }
    }

    public function test_unknown_names_cannot_select_an_arbitrary_file(): void
    {
        $this->expectException(ViewException::class);

        Blade::render('<x-ui.icon name="../../.env" />');
    }
}
