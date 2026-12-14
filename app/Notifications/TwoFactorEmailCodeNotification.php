<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorEmailCodeNotification extends Notification
{
    public function __construct(
        private readonly string $code,
        private readonly string $ipAddress,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appName = config('app.name', 'Turnoges');

        return (new MailMessage)
            ->subject("Código de verificación {$this->code} — {$appName}")
            ->greeting('Verificación en dos pasos')
            ->line("Tu código temporal de un solo uso para acceder a {$appName} es:")
            ->line("**{$this->code}**")
            ->line('Este código caduca en **5 minutos** y quedará invalidado en cuanto lo utilices.')
            ->line("Solicitud recibida desde la dirección IP: {$this->ipAddress}.")
            ->line('Si no has intentado iniciar sesión, cambia tu contraseña inmediatamente.')
            ->salutation("Seguridad y Accesos — {$appName}");
    }
}
