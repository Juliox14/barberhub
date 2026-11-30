<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\BarberAccountInvitation;
use App\Notifications\CustomerHistoryInvitation;
use App\Notifications\GuestBookingEmailCode;
use App\Notifications\OwnerAccountInvitation;
use App\Notifications\SecurityIncidentAlert;
use Tests\TestCase;

class BrandNotificationsTest extends TestCase
{
    public function test_notification_subjects_use_the_configured_brand_name(): void
    {
        config(['app.name' => 'Barvel Test']);
        $user = User::factory()->make(['name' => 'Test User', 'email' => 'test@example.test']);
        $notifications = [
            (new GuestBookingEmailCode('123456'))->toMail($user),
            (new BarberAccountInvitation('barber-token', 'Test Shop'))->toMail($user),
            (new OwnerAccountInvitation('owner-token', 'Test Shop'))->toMail($user),
            (new CustomerHistoryInvitation('https://example.test/invite', 'Test Shop'))->toMail($user),
            (new SecurityIncidentAlert('security.account_locked', 'Test context', 'Test reason'))->toMail($user),
        ];

        $this->assertSame([
            'Verifica tu correo para reservar en Barvel Test',
            'Invitación para unirte a Test Shop en Barvel Test',
            'Invitación para administrar Test Shop en Barvel Test',
            'Tu invitación a Test Shop en Barvel Test',
            'Alerta de seguridad · Barvel Test',
        ], array_map(static fn ($mail): ?string => $mail->subject, $notifications));
    }
}
