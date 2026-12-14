<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class PasswordSetupNotification extends ResetPassword
{
    protected function buildMailMessage($url): MailMessage
    {
        $appName = config('app.name', 'Turnoges');
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject("Restablecer contraseña — {$appName}")
            ->greeting('¡Hola!')
            ->line("Has solicitado configurar o restablecer tu contraseña de acceso a {$appName}.")
            ->line("Pulsa en el botón inferior para elegir tu contraseña. Este enlace caduca en {$minutes} minutos y es de un solo uso.")
            ->action('Establecer contraseña', $url)
            ->line('Si no has solicitado este cambio, puedes ignorar este correo.')
            ->salutation("Un saludo,\n{$appName}");
    }
}
