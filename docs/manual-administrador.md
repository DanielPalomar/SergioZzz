# Manual de Administrador — Turnoges

## 1. Despliegue en Plesk, modo instalación y modo operativo
- **Requisitos:** PHP 8.4+, extensiones `pdo_mysql`, `mbstring`, `openssl`, `zip`, `fileinfo`, `ctype`, `json`, `gd`.
- **Document Root:** apuntar el dominio a `/httpdocs/public` con SSL/TLS activo.
- **Permisos de escritura:** `storage/`, `bootstrap/cache/` y `.env`.
- **Modo instalación (`/instalar`):** si no existe `storage/app/installed.lock`, la web redirige a `/instalar` para configurar la base de datos (MySQL/MariaDB o SQLite), probar conexión, crear la cuenta administradora inicial y definir la clave de backups ZIP.
- **Modo operativo:** al finalizar la instalación se genera `storage/app/installed.lock` y `/instalar` queda bloqueada con HTTP `404`.

## 2. Gestión de usuarios (Personas)
- El registro público está desactivado; solo el administrador crea cuentas en **Personas** (`/usuarios`).
- **Roles:** `user` (solo su propio calendario) y `admin` (acceso total).
- Protección automática: no se puede eliminar ni degradar a la única cuenta administradora activa.
- Incluye activación/desactivación de cuentas y **anonimización RGPD**.

## 3. Ajustes generales y correo SMTP (Administración → Ajustes y correo)
- **Ajustes generales:** nombre de la aplicación, URL pública, años de retención RGPD y clave AES-256 para copias ZIP (protegido con contraseña actual del administrador).
- **Servidor SMTP:** configuración de host, puerto, usuario, contraseña (cifrada con AES-256 en base de datos), cifrado (`STARTTLS 587` o `SSL 465`), remitente y botón **Enviar prueba** para validar el envío de códigos 2FA.

## 4. Copias de seguridad y restauración (Administración → Copias)
- **Copia cifrada ZIP:** respaldo completo protegido con contraseña AES-256.
- **Exportación JSON:** copia total del sistema o copia individual por usuario (`turnoges-backup-v1`).
- **Restauración web:** subida de archivo `.json` con opción de sustituir turnos existentes. Nunca crea cuentas administradoras desde archivos externos y registra cada restauración en auditoría.

## 5. Auditoría y RGPD (Administración → Actividad)
- Registro de accesos, inicios de sesión fallidos, 2FA, cambios de configuración, restauraciones y reseteos.
- Historial de cambios en usuarios y turnos.
- Cron recomendado en Plesk: `php artisan schedule:run` cada minuto.

## 6. Reseteo del sistema (Administración → Reseteo)
Protegido mediante contraseña del administrador y confirmación `RESETEAR`:
- Vaciar turnos de un usuario concreto.
- Vaciar todos los turnos manteniendo cuentas.
- Reseteo operativo (borra turnos y cuentas no administradoras).
- Reseteo de fábrica (borra turnos, otras cuentas, ajustes y registros).
