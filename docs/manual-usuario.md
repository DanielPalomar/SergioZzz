# Manual de Usuario — Turnoges

## 1. Acceso a la aplicación
Turnoges está adaptada a móvil, tablet y ordenador.
1. Entra en la URL de la aplicación y pulsa **Iniciar sesión**.
2. Introduce tu correo electrónico y contraseña.
3. Si tienes activada la verificación en dos pasos por correo, escribe el código de 6 dígitos recibido en tu bandeja de entrada (caduca en 5 minutos).
4. Si olvidas tu contraseña, utiliza el enlace **¿La olvidaste?** en la pantalla de acceso.

> Tu calendario es privado: ningún otro usuario puede consultar ni modificar tus turnos.

## 2. Tipos de turno y cómputo de horas
| Turno | Código | Color | Horas |
| :--- | :---: | :---: | :---: |
| Mañana | `M` | `#F5A623` | 7 h |
| Tarde | `T` | `#2F80ED` | 7 h |
| Noche | `N` | `#E07A5F` | 10 h |
| Mañana tarde | `MT` | `#8E44AD` | 14 h |
| Tarde noche | `TN` | `#111111` | 17 h |
| Noche mañana | `NM` | `#7B1E3A` | 17 h |
| Libre por cambio | `LC` | `#2E9E5B` | 0 h |
| Vacaciones | `V` | `#F06292` | 0 h |

## 3. Calendario mensual
- **Asignación rápida:** haz clic en un día y selecciona el turno en el panel derecho. Con **Avance auto** activado pasa automáticamente al día siguiente.
- **Resumen del mes:** en la parte superior del calendario verás en tiempo real las horas acumuladas, días con turno, vacaciones del año y cambios pendientes.
- **Limpiar día:** selecciona el día y pulsa **Limpiar día**.

## 4. Cambios de turno
1. Selecciona el día y entra en la pestaña **Cambio / Nota**.
2. Marca **Es un cambio con compañero/a** (se activa automáticamente con *Libre por cambio*).
3. Rellena el nombre del compañero, el día cambiado y, si ya existe acuerdo, la fecha de devolución.
4. Si no tiene fecha de devolución, indica si **Me deben este turno** o **Debo devolver este turno**. Aparecerá en la tabla **Cambios pendientes de devolver**, donde podrás saldarlo pulsando **✓ Devuelto hoy**.

## 5. Informes (PDF y Excel)
En **Informes** puedes consultar y descargar en **PDF** o **Excel (`.xlsx`)**:
- **Mensual:** turnos del mes, desglose por tipo y suma total de horas.
- **Anual:** resumen mes a mes del año completo.
- **Turnos cambiados:** histórico de cambios con compañero, fechas y estado.

## 6. Perfil, 2FA y derechos RGPD
Desde **Mi cuenta y privacidad** (`/perfil`) puedes:
- Activar o desactivar la **verificación en dos pasos por correo electrónico**.
- Cambiar tu nombre, correo electrónico (requiere tu contraseña actual) o contraseña.
- Descargar una copia portable de tus datos en JSON (Art. 20 RGPD).
- Descargar este **Manual de Usuario en PDF**.
- Vaciar tu propio calendario (de un año concreto o completo) confirmando con tu contraseña y `RESETEAR`.
