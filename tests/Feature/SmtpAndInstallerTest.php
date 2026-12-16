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

    public function test_public_installer_is_removed_and_admin_has_private_system_configuration_view(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);
        $worker = $this->makeUser(UserRole::USER);

        // La página pública /instalar ya no existe (404) y / redirige directamente a /login
        $this->get('/instalar')->assertNotFound();
        $this->get('/')->assertRedirect(route('login'));

        // Usuario normal no puede acceder a la vista de configuración del sistema
        $this->actingAs($worker)->get(route('system.general.index'))->assertForbidden();

        // Admin accede a su vista propia de configuración general y BD
        $this->actingAs($admin)
            ->get(route('system.general.index'))
            ->assertOk()
            ->assertSee('Configuración del sistema')
            ->assertSee('Base de datos');

        // Prueba de conexión BD desde el panel privado de admin
        $this->actingAs($admin)
            ->postJson(route('system.database.test'), [
                'db_connection' => 'sqlite',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);
    }
}
