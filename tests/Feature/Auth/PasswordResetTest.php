<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\AccountEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_supports_a_legacy_raw_email_without_rewriting_it(): void
    {
        Notification::fake();
        $rawEmail = '  Legacy.Reset@Example.test  ';
        $userId = DB::table('users')->insertGetId(User::factory()->raw(['email' => $rawEmail]));
        $user = User::query()->findOrFail($userId);

        $this->assertSame($rawEmail, DB::table('users')->where('id', $userId)->value('email'));
        $this->post('/forgot-password', ['email' => AccountEmail::normalize($rawEmail)])
            ->assertSessionHas('status', __('passwords.sent'));

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($rawEmail, $user, $userId): bool {
            $this->get('/reset-password/'.$notification->token.'?email='.urlencode($rawEmail))->assertOk();
            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => AccountEmail::normalize($rawEmail),
                'password' => 'LegacyResetPassword123!',
                'password_confirmation' => 'LegacyResetPassword123!',
            ])->assertRedirect(route('login'))->assertSessionHasNoErrors();

            $this->assertSame($rawEmail, DB::table('users')->where('id', $userId)->value('email'));
            $this->assertTrue(Hash::check('LegacyResetPassword123!', $user->fresh()->password));

            return true;
        });
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        $user->forceFill([
            'active_session_id' => 'previous-owner-token',
            'active_session_at' => now(),
            'security_session_version' => 8,
        ])->save();
        $previousRememberToken = $user->getRememberToken();

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user, $previousRememberToken) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'ResetPassword123!',
                'password_confirmation' => 'ResetPassword123!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            $updatedUser = $user->fresh();
            $this->assertNull($updatedUser->active_session_id);
            $this->assertNull($updatedUser->active_session_at);
            $this->assertSame(9, (int) $updatedUser->security_session_version);
            $this->assertNotSame($previousRememberToken, $updatedUser->getRememberToken());

            return true;
        });
    }
}
