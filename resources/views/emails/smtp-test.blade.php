<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: 'Space Grotesk', Arial, sans-serif; color: #1F2A44; background: #F4F6FB; padding: 24px;">
    <div style="max-width: 520px; margin: 0 auto; background: #FFFFFF; border-radius: 14px; padding: 28px; border: 1px solid #E2E8F0;">
        <h1 style="font-size: 20px; margin: 0 0 10px; color: #1F2A44;">Correo SMTP verificado correctamente</h1>
        <p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 12px;">
            Tu servidor de correo de <strong>{{ config('app.name', 'Turnoges') }}</strong> está funcionando bien.
            Ya puedes enviar códigos de verificación en dos pasos (2FA) y enlaces de recuperación de contraseña.
        </p>
        <p style="font-size: 12px; color: #64748B; margin: 16px 0 0;">
            Prueba lanzada por: <strong>{{ $triggeredBy }}</strong> · {{ now()->format('d/m/Y H:i') }}
        </p>
    </div>
</body>
</html>
