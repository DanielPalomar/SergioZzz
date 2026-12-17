<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Manual de Usuario — {{ $appName }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1F2A44; font-size: 11px; line-height: 1.55; margin: 0; }
        .header { background: #1F2A44; color: #FFFFFF; padding: 20px 24px; margin-bottom: 18px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; }
        .header p { margin: 0; font-size: 10px; color: #CBD5E1; }
        .content { padding: 0 24px 20px; }
        h2 { font-size: 13px; color: #1F2A44; border-bottom: 2px solid #F5A623; padding-bottom: 4px; margin: 18px 0 8px; }
        p { margin: 0 0 8px; }
        ul, ol { margin: 0 0 10px; padding-left: 18px; }
        li { margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0 14px; font-size: 10px; }
        th, td { border: 1px solid #CBD5E1; padding: 6px 8px; text-align: left; }
        th { background: #F1F5F9; color: #1F2A44; }
        .swatch { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 6px; vertical-align: middle; }
        .note { background: #F8FAFC; border-left: 3px solid #2F80ED; padding: 8px 10px; margin: 10px 0; font-size: 10px; }
        .footer { margin-top: 20px; padding-top: 8px; border-top: 1px solid #E2E8F0; font-size: 9px; color: #64748B; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Manual de Usuario · {{ $appName }}</h1>
        <p>Guía práctica para gestionar tu calendario de turnos, horas, cambios, informes y privacidad · {{ $appUrl }}</p>
    </div>

    <div class="content">
        <h2>1. Acceso a la aplicación</h2>
        <p>Turnoges funciona desde móvil, tablet y ordenador. Para acceder:</p>
        <ol>
            <li>Entra en <strong>{{ $appUrl }}</strong> y pulsa <strong>Iniciar sesión</strong>.</li>
            <li>Introduce el correo electrónico y la contraseña facilitados por el administrador.</li>
            <li>Si tienes activa la <strong>verificación en dos pasos (2FA)</strong>, introduce el código de 6 dígitos recibido en tu correo.</li>
            <li>Si olvidas tu contraseña, usa el enlace <em>¿La olvidaste?</em> en la pantalla de acceso.</li>
        </ol>
        <div class="note">Tu calendario es estrictamente privado: ningún otro usuario puede ver ni modificar tus turnos.</div>

        <h2>2. Tipos de turno y cómputo de horas</h2>
        <table>
            <thead>
                <tr>
                    <th>Turno</th>
                    <th>Código</th>
                    <th>Color</th>
                    <th>Horas computadas</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($shiftTypes as $type)
                    <tr>
                        <td><span class="swatch" style="background: {{ $type->color() }};"></span>{{ $type->label() }}</td>
                        <td><strong>{{ $type->shortCode() }}</strong></td>
                        <td>{{ $type->color() }}</td>
                        <td>{{ rtrim(rtrim(number_format($type->defaultHours(), 1, ',', '.'), '0'), ',') }} h</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2>3. Uso del calendario mensual</h2>
        <ul>
            <li><strong>Asignación rápida:</strong> selecciona cualquier día del calendario y pulsa el turno deseado en el panel derecho. Al elegir <em>Libre por cambio</em>, se abre el formulario para completar el cambio. Si activas <em>Avance auto</em>, el cursor salta al día siguiente automáticamente.</li>
            <li><strong>Navegación:</strong> usa las flechas o el selector de mes superior para consultar cualquier mes pasado o futuro.</li>
            <li><strong>Resumen en vivo:</strong> la barra superior del calendario actualiza al instante las horas del mes, días con turno, vacaciones acumuladas en el año y cambios pendientes.</li>
            <li><strong>Limpiar día:</strong> selecciona el día y pulsa <em>Limpiar día</em> para quitar el turno asignado.</li>
        </ul>

        <h2>4. Cambios de turno con compañeros</h2>
        <ol>
            <li>Selecciona el día libre por cambio y abre la pestaña <strong>Cambio / Nota</strong>.</li>
            <li>Indica el <strong>nombre del compañero</strong>, la fecha y el turno del <strong>día cambiado</strong>. Al guardar, ese turno se asigna automáticamente en el calendario.</li>
            <li>Si ya hay acuerdo, indica también la fecha y el turno de <strong>devolución</strong>; el turno se asignará en esa fecha.</li>
            <li>Si todavía no hay devolución, elige si <em>Me deben este turno</em> o <em>Debo devolver este turno</em>. Al seleccionar cualquier día asociado al cambio verás el compañero, los turnos, las fechas y quién debe devolverlo.</li>
        </ol>

        <h2>5. Informes y descargas (PDF y Excel)</h2>
        <p>Desde la sección <strong>Informes</strong> dispones de tres vistas descargables en <strong>PDF</strong> y <strong>Excel (.xlsx)</strong>:</p>
        <ul>
            <li><strong>Mensual:</strong> detalle día a día, reparto por tipo de turno y total de horas del mes elegido.</li>
            <li><strong>Anual:</strong> resumen mes a mes de turnos y horas acumuladas durante todo el año.</li>
            <li><strong>Turnos cambiados:</strong> listado y resúmenes separados de los turnos que te deben y los que debes devolver, con compañero, turnos, fechas y estado.</li>
        </ul>

        <h2>6. Tu cuenta, 2FA por correo y privacidad (RGPD)</h2>
        <ul>
            <li><strong>Verificación en dos pasos:</strong> activa o desactiva el código de 6 dígitos al correo desde <strong>Mi cuenta</strong> (requiere confirmar contraseña).</li>
            <li><strong>Cambiar nombre, correo o contraseña:</strong> disponible en <strong>Mi cuenta</strong> (cambiar el correo exige tu contraseña actual).</li>
            <li><strong>Exportar tus datos (RGPD Art. 20):</strong> descarga en un clic un archivo JSON con tu perfil, turnos e historial de accesos.</li>
            <li><strong>Resetear tu calendario:</strong> puedes vaciar únicamente tus turnos de un año o completos escribiendo <code>RESETEAR</code> y tu contraseña.</li>
        </ul>

        <div class="footer">
            {{ $appName }} · Manual de Usuario · {{ date('Y') }}
        </div>
    </div>
</body>
</html>
