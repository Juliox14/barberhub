<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CustomerAccountEmailCode extends Notification
{
    public function __construct(
        #[\SensitiveParameter] public readonly string $code,
        public readonly string $barbershopName,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifica tu correo para '.$this->barbershopName)
            ->greeting('Hola')
            ->line('Usa este código para verificar el correo de tu cuenta de Barvel: '.$this->code)
            ->line('El código vence en 10 minutos. Si no solicitaste esta verificación, puedes ignorar este mensaje.');
    }
}
