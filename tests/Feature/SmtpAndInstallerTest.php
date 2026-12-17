<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\SmtpTestMail;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\InstallationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SmtpAndInstallerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Config::set('app.installer_test_mode', false);
        parent::tearDown();
    }

    private function makeUser(UserRole $role): User
    {
        $user = User::factory()->create([
            'is_active' => true,
            'password' => Hash::make('Password123!'),
        ]);
        $user->assignRole($role->value);

        return $user;
    }

    public function test_admin_can_configure_encrypted_smtp_and_send_test_email(): void
    {
        Mail::fake();

        $admin = $this->makeUser(UserRole::ADMIN);
        $worker = $this->makeUser(UserRole::USER);

        // Usuario normal no puede acceder a SMTP
        $this->actingAs($worker)->get(route('system.smtp.index'))->assertForbidden();

        // Admin guarda configuración SMTP con contraseña cifrada
        $this->actingAs($admin)->post(route('system.smtp.update'), [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.turnoges.test',
            'mail_port' => 465,
            'mail_username' => 'no-reply@turnoges.test',
            'mail_password' => 'ClaveSmtpSuperSecreta99!',
            'mail_encryption' => 'ssl',
            'mail_from_address' => 'no-reply@turnoges.test',
            'mail_from_name' => 'Turnoges Notificaciones',
        ])->assertRedirect(route('system.smtp.index'));

        // La contraseña en BD NO se guarda en texto plano
        $rawStored = DB::table('app_settings')->where('key', 'mail_password')->value('value');
        $this->assertNotNull($rawStored);
        $this->assertNotSame('ClaveSmtpSuperSecreta99!', $rawStored);

        // Al desencriptar y aplicar a config('mail.*') coincide exactamente
        AppSetting::applyMailConfig();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('smtp.turnoges.test', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('ClaveSmtpSuperSecreta99!', config('mail.mailers.smtp.password'));

        // Envío de correo de prueba
        $this->actingAs($admin)->post(route('system.smtp.test'), [
            'test_email' => 'destino@turnoges.test',
        ])->assertRedirect(route('system.smtp.index'));

        Mail::assertSent(SmtpTestMail::class, fn (SmtpTestMail $mail) => $mail->hasTo('destino@turnoges.test'));
    }

    public function test_installer_mode_operational_lock_and_manual_pdfs_work(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);
        $worker = $this->makeUser(UserRole::USER);

        // En modo operativo (por defecto en tests): /instalar devuelve 404 y / carga la página de inicio
        $this->get('/instalar')->assertNotFound();
        $this->get('/')->assertOk()->assertSee('Turnoges');

        // Manuales PDF: usuario puede bajar el suyo pero no el de administrador
        $this->actingAs($worker)->get(route('manuals.user'))->assertOk();
        $this->actingAs($worker)->get(route('manuals.admin'))->assertForbidden();
        $this->actingAs($admin)->get(route('manuals.admin'))->assertOk();

        // Usuario normal no puede acceder a la vista de configuración del sistema
        $this->actingAs($worker)->get(route('system.general.index'))->assertForbidden();
        $this->actingAs($admin)
            ->get(route('system.general.index'))
            ->assertOk()
            ->assertSee('Configuración del sistema');

        // En modo instalación (sin installed.lock), / redirige a /instalar y probar-bd funciona
        $service = app(InstallationService::class);
        $hadLock = file_exists($service->lockPath());
        $originalLock = $hadLock ? file_get_contents($service->lockPath()) : null;

        try {
            Config::set('app.installer_test_mode', true);
            $service->markUninstalled();

            $this->get('/')->assertRedirect(route('install.index'));
            $this->get(route('install.index'))->assertOk()->assertSee('Instalar Turnoges');

            $this->postJson(route('install.test-db'), [
                'db_connection' => 'sqlite',
                'db_database' => ':memory:',
            ])->assertOk()->assertJsonPath('ok', true);

            $service->markInstalled('https://turnoges.soportetecnico.online');
            $this->get(route('install.index'))->assertNotFound();
        } finally {
            Config::set('app.installer_test_mode', false);
            if ($hadLock && $originalLock !== null) {
                file_put_contents($service->lockPath(), $originalLock);
            } else {
                $service->markUninstalled();
            }
        }
    }
}
