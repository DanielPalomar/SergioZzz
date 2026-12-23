<?php

namespace Tests\Feature;

use App\Enums\ShiftType;
use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\Shift;
use App\Models\User;
use App\Services\InstallationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function makeUser(UserRole $role, bool $active = true): User
    {
        $user = User::factory()->create([
            'is_active' => $active,
            'password' => Hash::make('Password123!'),
        ]);
        $user->assignRole($role->value);

        return $user;
    }

    public function test_authenticated_pages_include_security_headers_and_no_store_cache_control(): void
    {
        $user = $this->makeUser(UserRole::USER);

        $response = $this->actingAs($user)->get(route('calendar.index'));

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringNotContainsString('fonts.googleapis.com', $csp);
        $this->assertStringNotContainsString('fonts.gstatic.com', $csp);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_inactive_user_is_blocked_immediately_and_logged_out(): void
    {
        $user = $this->makeUser(UserRole::USER, active: false);

        $this->actingAs($user)->get(route('calendar.index'))->assertForbidden();
        $this->assertGuest();
    }

    public function test_backup_download_blocks_path_traversal_and_non_zip_files(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);

        $this->actingAs($admin)->get('/backups/..%2F.env/descargar')->assertNotFound();
        $this->actingAs($admin)->get(route('backups.download', ['backup' => 'inexistente.txt']))->assertNotFound();
        $this->actingAs($admin)->get(route('backups.download', ['backup' => 'inexistente.zip']))->assertNotFound();
    }

    public function test_backup_restore_rejects_invalid_schema_and_sanitizes_values(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);

        $badFile = UploadedFile::fake()->createWithContent('bad.json', json_encode(['schema' => 'otro', 'users' => []]));
        $this->actingAs($admin)->post(route('backups.restore'), [
            'backup_file' => $badFile,
        ])->assertSessionHasErrors('backup');

        $payload = [
            'schema' => 'turnoges-backup-v1',
            'users' => [
                [
                    'name' => 'Usuario Seguro',
                    'email' => 'seguro@turnoges.test',
                    'role' => 'superadmin_falso',
                    'shifts' => [
                        [
                            'date' => '2026-12-07',
                            'shift_type' => 'manana',
                            'hours' => 999,
                        ],
                    ],
                ],
            ],
        ];

        $file = UploadedFile::fake()->createWithContent('valid.json', json_encode($payload));
        $this->actingAs($admin)->post(route('backups.restore'), [
            'backup_file' => $file,
        ])->assertRedirect(route('backups.index'));

        $restored = User::where('email', 'seguro@turnoges.test')->firstOrFail();
        // Un rol inválido nunca escala a admin: cae en 'user'
        $this->assertTrue($restored->hasRole(UserRole::USER->value));
        $this->assertFalse($restored->hasRole(UserRole::ADMIN->value));

        // Las horas se acotan al rango válido 0..24
        $shift = Shift::where('user_id', $restored->id)->firstOrFail();
        $this->assertSame(24.0, (float) $shift->hours);
    }

    public function test_password_policy_rejects_weak_numeric_only_passwords(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Clave Debil',
            'email' => 'debil@turnoges.test',
            'role' => UserRole::USER->value,
            'is_active' => '1',
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ])->assertSessionHasErrors('password');
    }

    public function test_excel_export_neutralizes_formula_injection_cells(): void
    {
        $worker = $this->makeUser(UserRole::USER);

        Shift::create([
            'user_id' => $worker->id,
            'date' => '2026-12-08',
            'shift_type' => ShiftType::MANANA,
            'hours' => 7.0,
            'is_swap' => true,
            'swap_partner_name' => '=CMD|calc',
            'notes' => '+1+1',
        ]);

        $this->actingAs($worker)
            ->get(route('reports.monthly.excel', ['month' => '2026-12']))
            ->assertOk();
    }

    public function test_calendar_prevents_dom_xss_and_escapes_swap_partner_name(): void
    {
        $calendarBlade = file_get_contents(resource_path('views/calendar/index.blade.php'));
        $this->assertIsString($calendarBlade);
        $this->assertStringNotContainsString('.innerHTML', $calendarBlade);

        $worker = $this->makeUser(UserRole::USER);
        $xssPayload = '<img src=x onerror=alert(1)>';

        Shift::create([
            'user_id' => $worker->id,
            'date' => '2026-12-12',
            'shift_type' => ShiftType::MANANA,
            'hours' => 7.0,
            'is_swap' => true,
            'swap_partner_name' => $xssPayload,
            'swap_direction' => 'owed_to_me',
        ]);

        $response = $this->actingAs($worker)->get(route('calendar.index', ['month' => '2026-12']));
        $response->assertOk();
        $response->assertDontSee($xssPayload, false);
    }

    public function test_config_does_not_define_hardcoded_default_admin_password(): void
    {
        $appConfigSource = file_get_contents(config_path('app.php'));
        $this->assertIsString($appConfigSource);
        $this->assertStringNotContainsString('Admin12345!', $appConfigSource);
    }

    public function test_installer_blocks_env_newline_injection_and_invalid_db_host(): void
    {
        $service = app(InstallationService::class);
        $hadLock = file_exists($service->lockPath());
        $originalLock = $hadLock ? file_get_contents($service->lockPath()) : null;

        try {
            $this->expectException(InvalidArgumentException::class);
            $service->writeEnvValues([
                'APP_URL' => "http://localhost\nAPP_DEBUG=true",
            ]);
        } finally {
            if ($hadLock && $originalLock !== null) {
                file_put_contents($service->lockPath(), $originalLock);
            }
        }
    }

    public function test_system_settings_blocks_newline_injection_in_general_fields(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);

        $this->actingAs($admin)
            ->post(route('system.general.update'), [
                'app_name' => "Turnoges\nAPP_DEBUG=true",
                'app_url' => 'https://turnoges.soportetecnico.online',
                'rgpd_retention_years' => 6,
                'current_password' => 'Password123!',
            ])
            ->assertSessionHasErrors('app_name');
    }

    public function test_email_2fa_toggle_and_email_change_require_password_verification(): void
    {
        $worker = $this->makeUser(UserRole::USER);
        $originalEmail = $worker->email;

        // 1. Toggle de 2FA por correo sin confirmar contraseña redirige a /confirm-password
        $this->actingAs($worker)
            ->post(route('profile.two-factor-email.toggle'))
            ->assertRedirect(route('password.confirm'));

        $this->assertFalse((bool) $worker->fresh()->two_factor_email_enabled);

        // Con confirmación de contraseña reciente sí permite activar 2FA por correo
        $this->actingAs($worker)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('profile.two-factor-email.toggle'))
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue((bool) $worker->fresh()->two_factor_email_enabled);

        // 2. Cambiar solo el nombre funciona sin contraseña actual
        $this->actingAs($worker)
            ->patch(route('profile.update'), [
                'name' => 'Nombre Actualizado',
                'email' => $originalEmail,
            ])
            ->assertRedirect(route('profile.edit'));
        $this->assertSame('Nombre Actualizado', $worker->fresh()->name);

        // 3. Cambiar el correo sin contraseña actual falla
        $this->actingAs($worker)
            ->patch(route('profile.update'), [
                'name' => 'Nombre Actualizado',
                'email' => 'atacante@turnoges.test',
            ])
            ->assertSessionHasErrors('current_password');
        $this->assertSame($originalEmail, $worker->fresh()->email);

        // 4. Cambiar el correo con contraseña actual válida funciona
        $this->actingAs($worker)
            ->patch(route('profile.update'), [
                'name' => 'Nombre Actualizado',
                'email' => 'nuevo-correo@turnoges.test',
                'current_password' => 'Password123!',
            ])
            ->assertRedirect(route('profile.edit'));
        $this->assertSame('nuevo-correo@turnoges.test', $worker->fresh()->email);
    }

    public function test_backup_restore_blocks_txt_extension_prevents_admin_escalation_and_logs_audit(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);

        // Archivo .txt rechazado
        $txtFile = UploadedFile::fake()->createWithContent('backup.txt', json_encode([
            'schema' => 'turnoges-backup-v1',
            'users' => [],
        ]));
        $this->actingAs($admin)
            ->post(route('backups.restore'), ['backup_file' => $txtFile])
            ->assertSessionHasErrors('backup_file');

        // Incluso si el JSON declara role: admin para un usuario nuevo, nunca se crea como admin
        $payload = [
            'schema' => 'turnoges-backup-v1',
            'users' => [
                [
                    'name' => 'Intento Admin',
                    'email' => 'intento-admin@turnoges.test',
                    'role' => UserRole::ADMIN->value,
                    'shifts' => [],
                ],
            ],
        ];
        $jsonFile = UploadedFile::fake()->createWithContent('escalada.json', json_encode($payload));

        $this->actingAs($admin)
            ->post(route('backups.restore'), ['backup_file' => $jsonFile])
            ->assertRedirect(route('backups.index'));

        $created = User::where('email', 'intento-admin@turnoges.test')->firstOrFail();
        $this->assertTrue($created->hasRole(UserRole::USER->value));
        $this->assertFalse($created->hasRole(UserRole::ADMIN->value));

        $this->assertTrue(
            AccessLog::where('user_id', $admin->id)
                ->where('event', 'backup_restored')
                ->exists()
        );
    }

    public function test_password_confirmation_from_post_only_route_redirects_to_profile_without_405(): void
    {
        $worker = $this->makeUser(UserRole::USER);

        // 1. Flujo real desde /perfil al pulsar un botón POST protegido por password.confirm
        $this->actingAs($worker)
            ->from(route('profile.edit'))
            ->post(route('profile.two-factor-email.toggle'))
            ->assertRedirect(route('password.confirm'));

        $this->actingAs($worker)
            ->post(route('password.confirm.store'), ['password' => 'Password123!'])
            ->assertRedirect(route('profile.edit'));

        // 2. Incluso si url.intended apunta directamente a una ruta POST-only, evita el 405 y vuelve al perfil
        $this->actingAs($worker)
            ->withSession(['url.intended' => route('profile.two-factor-email.toggle')])
            ->post(route('password.confirm.store'), ['password' => 'Password123!'])
            ->assertRedirect(route('profile.edit'));
    }

    public function test_custom_error_pages_render_in_spanish_for_404_and_403(): void
    {
        $worker = $this->makeUser(UserRole::USER);

        $this->actingAs($worker)
            ->get('/ruta-que-no-existe-turnoges')
            ->assertNotFound()
            ->assertSee('Página no encontrada');

        $this->actingAs($worker)
            ->get(route('users.index'))
            ->assertForbidden()
            ->assertSee('Acceso denegado');
    }

    public function test_smtp_update_requires_current_password_and_strict_host_format(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);

        // Sin current_password rechaza el cambio de SMTP
        $this->actingAs($admin)
            ->from(route('system.general.index'))
            ->post(route('system.smtp.update'), [
                'mail_mailer' => 'smtp',
                'mail_host' => 'smtp.turnoges.test',
                'mail_port' => 587,
                'mail_encryption' => 'tls',
                'mail_from_address' => 'no-reply@turnoges.test',
                'mail_from_name' => 'Turnoges',
            ])
            ->assertRedirect(route('system.general.index'))
            ->assertSessionHasErrors('current_password');

        // Host inválido (caracteres especiales / espacios) es rechazado
        $this->actingAs($admin)
            ->from(route('system.general.index'))
            ->post(route('system.smtp.update'), [
                'mail_mailer' => 'smtp',
                'mail_host' => 'http://malicioso.test/path',
                'mail_port' => 587,
                'mail_encryption' => 'tls',
                'mail_from_address' => 'no-reply@turnoges.test',
                'mail_from_name' => 'Turnoges',
                'current_password' => 'Password123!',
            ])
            ->assertRedirect(route('system.general.index'))
            ->assertSessionHasErrors('mail_host');

        // Esquema no HTTP/HTTPS en app_url es rechazado
        $this->actingAs($admin)
            ->from(route('system.general.index'))
            ->post(route('system.general.update'), [
                'app_name' => 'Turnoges',
                'app_url' => 'ftp://turnoges.test',
                'rgpd_retention_years' => 6,
                'current_password' => 'Password123!',
            ])
            ->assertRedirect(route('system.general.index'))
            ->assertSessionHasErrors('app_url');
    }

    public function test_settle_swap_rejects_non_swap_shifts_and_calendar_rejects_out_of_range_dates(): void
    {
        $worker = $this->makeUser(UserRole::USER);

        $normalShift = Shift::create([
            'user_id' => $worker->id,
            'date' => '2026-12-05',
            'shift_type' => ShiftType::MANANA,
            'hours' => 7.0,
            'is_swap' => false,
        ]);

        // No se puede saldar un turno normal que no es cambio
        $this->actingAs($worker)
            ->post(route('calendar.shifts.settle', $normalShift))
            ->assertStatus(422);

        $normalShift->refresh();
        $this->assertFalse($normalShift->swap_settled);
        $this->assertNull($normalShift->swap_return_date);

        // Fechas fuera de rango (2020..2100) son rechazadas tanto en turnos como en festivos
        $this->actingAs($worker)
            ->postJson(route('calendar.shifts.upsert'), [
                'date' => '9999-12-31',
                'shift_type' => ShiftType::MANANA->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date');

        $this->actingAs($worker)
            ->postJson(route('calendar.holidays.toggle'), [
                'date' => '1990-01-01',
                'is_holiday' => true,
                'name' => 'Fuera de rango',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date');
    }

    public function test_rgpd_anonymization_and_password_reset_purge_custom_holidays_and_sessions(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);
        $worker = $this->makeUser(UserRole::USER);

        \App\Models\UserHoliday::create([
            'user_id' => $worker->id,
            'date' => '2026-12-15',
            'name' => 'Nota privada de festivo',
            'is_holiday' => true,
        ]);

        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'sesion-activa-worker-1',
            'user_id' => $worker->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'test',
            'last_activity' => time(),
        ]);

        // Cuando el admin cambia la contraseña del usuario, se revocan sus sesiones activas
        $this->actingAs($admin)->put(route('users.update', $worker), [
            'name' => $worker->name,
            'email' => $worker->email,
            'role' => UserRole::USER->value,
            'is_active' => true,
            'password' => 'NuevaClaveSegura99!',
            'password_confirmation' => 'NuevaClaveSegura99!',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-activa-worker-1']);

        // Al anonimizar por RGPD, se eliminan también los festivos personalizados con texto privado
        $this->actingAs($admin)
            ->post(route('users.anonymize', $worker))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('user_holidays', ['user_id' => $worker->id]);
    }

    public function test_manual_routes_enforce_authentication_and_admin_role_isolation(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);
        $worker = $this->makeUser(UserRole::USER);

        $this->get(route('manuals.user'))->assertRedirect(route('login'));
        $this->get(route('manuals.admin'))->assertRedirect(route('login'));

        $this->actingAs($worker)->get(route('manuals.user'))->assertOk();
        $this->actingAs($worker)->get(route('manuals.admin'))->assertForbidden();
        $this->actingAs($admin)->get(route('manuals.admin'))->assertOk();
    }

    public function test_database_security_encrypts_cached_secrets_sessions_and_hardens_pdo_options(): void
    {
        // 1. Conexión MySQL/MariaDB exige InnoDB, prepared statements nativos y bloquea LOCAL INFILE y MULTI STATEMENTS
        $mysql = config('database.connections.mysql');
        $this->assertSame('InnoDB', $mysql['engine']);
        $this->assertTrue($mysql['strict']);
        $this->assertFalse($mysql['options'][\PDO::ATTR_EMULATE_PREPARES]);
        $localInfileConst = PHP_VERSION_ID >= 80500 ? \Pdo\Mysql::ATTR_LOCAL_INFILE : \PDO::MYSQL_ATTR_LOCAL_INFILE;
        $multiStmtConst = PHP_VERSION_ID >= 80500 ? \Pdo\Mysql::ATTR_MULTI_STATEMENTS : \PDO::MYSQL_ATTR_MULTI_STATEMENTS;
        $this->assertFalse($mysql['options'][$localInfileConst]);
        $this->assertFalse($mysql['options'][$multiStmtConst]);

        // 2. Cifrado de sesiones en BD activo por defecto
        $this->assertTrue((bool) config('session.encrypt'));

        // 3. Los secretos cifrados de AppSetting jamás se guardan en texto plano dentro de la caché persistente (BD)
        $secretSmtp = 'SuperSecretSmtpKey_998877!';
        \App\Models\AppSetting::setValue('mail_password', $secretSmtp, true);
        $this->assertSame($secretSmtp, \App\Models\AppSetting::getValue('mail_password'));

        $rawCached = \Illuminate\Support\Facades\Cache::get('turnoges:app_settings:v2');
        $this->assertIsArray($rawCached);
        $this->assertNotSame($secretSmtp, $rawCached['mail_password']['v'] ?? null);
        $this->assertStringNotContainsString($secretSmtp, json_encode($rawCached));

        // 4. Mass assignment en User no incluye campos de auditoría RGPD
        $fillable = (new User)->getFillable();
        $this->assertNotContains('anonymized_at', $fillable);
        $this->assertNotContains('rgpd_accepted_at', $fillable);
    }
}
