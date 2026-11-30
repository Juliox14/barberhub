<?php

namespace Tests\Feature;

use App\Models\Barbershop;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_customer_account_uses_the_dark_account_shell_without_staff_navigation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/profile');

        $response->assertOk()
            ->assertSee('bh-topbar', false)
            ->assertSee('id="change-password"', false)
            ->assertSee('data-password-requirements data-tone="dark"', false)
            ->assertDontSee('Primary Navigation Menu', false)
            ->assertDontSee('Navegación de plataforma')
            ->assertDontSee('bh-sidebar', false);
    }

    public function test_tenant_account_keeps_its_business_navigation_on_the_profile_page(): void
    {
        $user = User::factory()->create();
        $barbershop = Barbershop::factory()->create();
        Membership::factory()->for($user)->for($barbershop)->create(['role' => Membership::ROLE_OWNER]);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertOk()
            ->assertSee('bh-sidebar', false)
            ->assertSee(route('tenant.dashboard', $barbershop), false)
            ->assertSee('id="change-password"', false)
            ->assertDontSee('Primary Navigation Menu', false);
    }

    public function test_platform_account_keeps_its_platform_navigation_on_the_profile_page(): void
    {
        $user = User::factory()->create(['is_platform_admin' => true]);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertOk()
            ->assertSee('Navegación de plataforma')
            ->assertSee(route('platform.dashboard'), false)
            ->assertSee('id="change-password"', false)
            ->assertDontSee('Primary Navigation Menu', false);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
