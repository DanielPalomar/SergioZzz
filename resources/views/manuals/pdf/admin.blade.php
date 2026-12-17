<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Manual de Administrador — {{ $appName }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1F2A44; font-size: 11px; line-height: 1.55; margin: 0; }
        .header { background: #1F2A44; color: #FFFFFF; padding: 20px 24px; margin-bottom: 18px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; }
        .header p { margin: 0; font-size: 10px; color: #CBD5E1; }
        .content { padding: 0 24px 20px; }
        h2 { font-size: 13px; color: #1F2A44; border-bottom: 2px solid #2F80ED; padding-bottom: 4px; margin: 18px 0 8px; }
        p { margin: 0 0 8px; }
        ul, ol { margin: 0 0 10px; padding-left: 18px; }
        li { margin-bottom: 4px; }
        .note { background: #F8FAFC; border-left: 3px solid #F5A623; padding: 8px 10px; margin: 10px 0; font-size: 10px; }
        .footer { margin-top: 20px; padding-top: 8px; border-top: 1px solid #E2E8F0; font-size: 9px; color: #64748B; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Manual de Administrador · {{ $appName }}</h1>
        <p>Guía de instalación, gestión de usuarios, correo SMTP, copias de seguridad, reseteo y cumplimiento RGPD · {{ $appUrl }}</p>
    </div>

    <div class="content">
        <h2>1. Modo instalación y modo operativo</h2>
        <p>Turnoges cuenta con dos estados controlados por el archivo <code>storage/app/installed.lock</code>:</p>
        <ol>
            <li><strong>Modo instalación (<code>/instalar</code>):</strong> en un servidor nuevo (sin <code>installed.lock</code>), cualquier visita redirige a <code>/instalar</code>. Desde esa URL se introducen el motor y credenciales de base de datos (MySQL/MariaDB en Plesk o SQLite local), se prueba la conexión, se crea la cuenta administradora inicial y opcionalmente la clave de cifrado para backups ZIP.</li>
            <li><strong>Modo operativo:</strong> al completar la instalación se ejecutan las migraciones, se crea <code>installed.lock</code> y la ruta <code>/instalar</code> queda bloqueada con HTTP 404.</li>
        </ol>
        <div class="note">Requisitos de servidor en Plesk: PHP 8.4+, Document Root apuntando a <code>/httpdocs/public</code>, SSL/TLS activo y permisos de escritura en <code>storage/</code>, <code>bootstrap/cache/</code> y <code>.env</code>.</div>

        <h2>2. Gestión de usuarios y roles (Personas)</h2>
        <ul>
            <li>El registro público está desactivado: únicamente el administrador crea cuentas desde <strong>Personas</strong> (<code>/usuarios</code>).</li>
            <li>Roles disponibles: <strong>Usuario</strong> (acceso exclusivo a su calendario, informes y perfil) y <strong>Administrador</strong> (gestión completa).</li>
            <li>El sistema impide eliminar o quitar el rol a la última cuenta administradora activa.</li>
            <li>Puedes desactivar una cuenta temporalmente o <strong>anonimizar</strong> sus datos personales para ejercer el derecho de supresión (RGPD).</li>
        </ul>

        <h2>3. Configuración general y servidor SMTP (Administración → Ajustes y correo)</h2>
        <ul>
            <li><strong>Ajustes generales:</strong> permite actualizar el nombre de la app, URL pública, años de conservación RGPD y la clave AES-256 para backups ZIP (exige contraseña actual del administrador).</li>
            <li><strong>Correo saliente (SMTP):</strong> configura host, puerto, usuario, contraseña (almacenada cifrada con AES-256 en base de datos), tipo de cifrado (<code>STARTTLS 587</code> o <code>SSL 465</code>) y remitente.</li>
            <li>Usa el botón <strong>Enviar prueba</strong> para comprobar que el servidor entrega correctamente los códigos 2FA por correo.</li>
        </ul>

        <h2>4. Copias de seguridad y restauración (Administración → Copias)</h2>
        <ul>
            <li><strong>Copia cifrada ZIP:</strong> genera una copia completa protegida con contraseña AES-256 descargable desde el panel.</li>
            <li><strong>Copia total JSON:</strong> exporta todos los usuarios y turnos en formato portable <code>turnoges-backup-v1</code>.</li>
            <li><strong>Copia individual por usuario:</strong> descarga en JSON los turnos de una sola persona.</li>
            <li><strong>Restauración web:</strong> sube cualquier JSON válido (total o individual) con opción de sustituir turnos existentes. Por seguridad, la restauración nunca crea cuentas con rol administrador desde archivos externos y registra el evento en auditoría.</li>
        </ul>

        <h2>5. Auditoría y cumplimiento RGPD (Administración → Actividad)</h2>
        <ul>
            <li>Registra accesos (inicios de sesión, intentos fallidos, 2FA, cambios de configuración, reseteos y restauraciones) con fecha e IP.</li>
            <li>Registra cambios en cuentas y turnos (quién, qué y cuándo).</li>
            <li>Tarea programada recomendada en Plesk (Cron): <code>php artisan schedule:run</code> cada minuto para ejecutar backups y depuración RGPD.</li>
        </ul>

        <h2>6. Reseteo del sistema (Administración → Reseteo)</h2>
        <p>Requiere contraseña actual del administrador y escribir <code>RESETEAR</code>:</p>
        <ul>
            <li><strong>Calendario de una persona:</strong> borra solo los turnos del usuario elegido.</li>
            <li><strong>Todos los turnos:</strong> vacía todos los calendarios conservando las cuentas.</li>
            <li><strong>Reseteo operativo:</strong> elimina todos los turnos y todas las cuentas excepto la del administrador actual.</li>
            <li><strong>Reseteo de fábrica:</strong> borra turnos, otras cuentas, ajustes personalizados y registros de actividad.</li>
        </ul>

        <div class="footer">
            {{ $appName }} · Manual de Administrador · {{ date('Y') }}
        </div>
    </div>
</body>
</html>
