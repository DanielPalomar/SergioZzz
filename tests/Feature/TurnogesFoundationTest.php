<?php

namespace Tests\Feature;

use App\Enums\ShiftType;
use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\Shift;
use App\Models\User;
use App\Notifications\TwoFactorEmailCodeNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TurnogesFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createUserWithRole(UserRole $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'is_active' => true,
            'password' => Hash::make('Password123!'),
        ], $attributes));

        $user->assignRole($role->value);

        return $user;
    }

    public function test_roles_and_access_control_restrict_admin_routes(): void
    {
        $admin = $this->createUserWithRole(UserRole::ADMIN);
        $regularUser = $this->createUserWithRole(UserRole::USER);

        $this->assertTrue($admin->can('calendar.view.own'));
        $this->assertTrue($admin->can('users.manage'));
        $this->assertTrue($admin->can('backups.manage'));
        $this->assertTrue($admin->can('audit.view'));
        $this->assertTrue($admin->can('reports.view.all'));
        $this->assertTrue($admin->can('settings.manage'));
        $this->assertTrue($admin->can('system.reset'));

        $this->assertTrue($regularUser->can('calendar.view.own'));
        $this->assertTrue($regularUser->can('shifts.manage.own'));
        $this->assertTrue($regularUser->can('swaps.manage.own'));
        $this->assertTrue($regularUser->can('reports.view.own'));
        $this->assertFalse($regularUser->can('reports.view.all'));
        $this->assertFalse($regularUser->can('users.manage'));
        $this->assertFalse($regularUser->can('backups.manage'));
        $this->assertFalse($regularUser->can('audit.view'));
        $this->assertFalse($regularUser->can('settings.manage'));
        $this->assertFalse($regularUser->can('system.reset'));

        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $this->actingAs($admin)->get(route('backups.index'))->assertOk();
        $this->actingAs($admin)->get(route('audit.index'))->assertOk();

        $this->actingAs($regularUser)->get(route('calendar.index'))->assertOk();
        $this->actingAs($regularUser)->get(route('users.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('backups.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('audit.index'))->assertForbidden();
    }

    public function test_admin_can_create_user_with_role_and_cannot_demote_last_admin(): void
    {
        $admin = $this->createUserWithRole(UserRole::ADMIN);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Elena Turnos',
            'email' => 'elena@turnoges.test',
            'role' => UserRole::USER->value,
            'is_active' => '1',
            'two_factor_email_enabled' => '1',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])->assertRedirect(route('users.index'));

        $created = User::where('email', 'elena@turnoges.test')->firstOrFail();
        $this->assertTrue($created->hasRole(UserRole::USER->value));
        $this->assertTrue($created->two_factor_email_enabled);

        // No puede quitar el rol admin al único administrador activo
        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => UserRole::USER->value,
            'is_active' => '1',
        ])->assertSessionHasErrors('role');
    }

    public function test_public_registration_creates_a_regular_user_and_login_links_to_it(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('register'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Crear cuenta');

        $this->post(route('register'), [
            'name' => 'Nueva Persona',
            'email' => 'nueva@turnoges.test',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'role' => UserRole::ADMIN->value,
        ])->assertRedirect(route('calendar.index'));

        $user = User::where('email', 'nueva@turnoges.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole(UserRole::USER->value));
        $this->assertFalse($user->hasRole(UserRole::ADMIN->value));
        $this->get(route('calendar.index'))->assertOk();
        $this->assertDatabaseHas('access_logs', [
            'user_id' => $user->id,
            'event' => 'register',
        ]);
    }

    public function test_public_registration_requires_matching_password_confirmation(): void
    {
        $this->post(route('register'), [
            'name' => 'Nueva Persona',
            'email' => 'nueva@turnoges.test',
            'password' => 'Secret123!',
            'password_confirmation' => 'Different123!',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', [
            'email' => 'nueva@turnoges.test',
        ]);
    }

    public function test_calendar_computes_hours_and_enforces_strict_user_isolation(): void
    {
        $userA = $this->createUserWithRole(UserRole::USER);
        $userB = $this->createUserWithRole(UserRole::USER);

        $this->actingAs($userA)->post(route('calendar.shifts.upsert'), [
            'date' => '2026-12-01',
            'shift_type' => ShiftType::MANANA->value, // 7h
        ])->assertRedirect();

        $this->actingAs($userA)->post(route('calendar.shifts.upsert'), [
            'date' => '2026-12-02',
            'shift_type' => ShiftType::NOCHE->value, // 10h
        ])->assertRedirect();

        $this->actingAs($userA)->post(route('calendar.shifts.upsert'), [
            'date' => '2026-12-03',
            'shift_type' => ShiftType::MANANA_TARDE->value, // 14h
        ])->assertRedirect();

        $this->actingAs($userA)->post(route('calendar.shifts.upsert'), [
            'date' => '2026-12-04',
            'shift_type' => ShiftType::LIBRE_CAMBIO->value, // 0h
            'swap_partner_name' => 'Carlos Pérez',
            'swap_original_date' => '2026-12-04',
            'swap_direction' => 'owed_to_me',
        ])->assertRedirect();

        $this->assertEquals(31.0, (float) $userA->shifts()->sum('hours'));

        $shiftOfA = Shift::where('user_id', $userA->id)->firstOrFail();

        // User B no ve los turnos de User A ni puede borrarlos
        $this->actingAs($userB)
            ->get(route('calendar.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertDontSee('Carlos Pérez');

        $this->actingAs($userB)
            ->delete(route('calendar.shifts.destroy', $shiftOfA))
            ->assertForbidden();
    }

    public function test_email_two_factor_login_flow_works(): void
    {
        Notification::fake();

        $user = $this->createUserWithRole(UserRole::USER, [
            'two_factor_email_enabled' => true,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        Notification::assertSentTo($user, TwoFactorEmailCodeNotification::class);

        // Colocamos un código conocido en caché para probar la verificación
        Cache::put("two_factor_email_otp:{$user->id}", [
            'hash' => Hash::make('654321'),
            'attempts' => 0,
        ], now()->addMinutes(5));

        $this->post(route('two-factor.login.store'), [
            'code' => '654321',
        ])->assertRedirect(route('calendar.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('access_logs', [
            'user_id' => $user->id,
            'event' => 'login_2fa',
        ]);
    }

    public function test_admin_can_export_per_user_backup_and_restore_it(): void
    {
        $admin = $this->createUserWithRole(UserRole::ADMIN);
        $worker = $this->createUserWithRole(UserRole::USER, [
            'name' => 'Marta Turnos',
            'email' => 'marta@turnoges.test',
        ]);

        Shift::create([
            'user_id' => $worker->id,
            'date' => '2026-12-10',
            'shift_type' => ShiftType::TARDE_NOCHE,
            'hours' => 17.0,
            'notes' => 'Turno doble de guardia',
        ]);

        $exportResponse = $this->actingAs($admin)->get(route('backups.export-user', $worker));
        $exportResponse->assertOk();
        $json = $exportResponse->streamedContent();
        $decoded = json_decode($json, true);

        $this->assertSame('turnoges-backup-v1', $decoded['schema']);
        $this->assertSame('user', $decoded['scope']);
        $this->assertCount(1, $decoded['users']);
        $this->assertSame('tarde_noche', $decoded['users'][0]['shifts'][0]['shift_type']);

        // Borramos el turno y restauramos desde el archivo exportado
        $worker->shifts()->delete();
        $this->assertSame(0, $worker->shifts()->count());

        $file = UploadedFile::fake()->createWithContent('backup-marta.json', $json);

        $this->actingAs($admin)->post(route('backups.restore'), [
            'backup_file' => $file,
            'replace_existing_shifts' => '1',
        ])->assertRedirect(route('backups.index'));

        $this->assertDatabaseHas('shifts', [
            'user_id' => $worker->id,
            'date' => '2026-12-10 00:00:00',
            'shift_type' => ShiftType::TARDE_NOCHE->value,
        ]);
    }

    public function test_rgpd_privacy_portability_and_anonymization_work(): void
    {
        $admin = $this->createUserWithRole(UserRole::ADMIN);
        $worker = $this->createUserWithRole(UserRole::USER, [
            'name' => 'Luis Privacidad',
            'email' => 'luis@turnoges.test',
        ]);

        $this->get(route('privacy'))->assertOk()->assertSee('Política de Privacidad');

        $portabilityResponse = $this->actingAs($worker)->get(route('profile.export-data'));
        $portabilityResponse->assertOk();
        $payload = json_decode($portabilityResponse->streamedContent(), true);
        $this->assertSame('luis@turnoges.test', $payload['profile']['email']);

        $this->actingAs($admin)
            ->post(route('users.anonymize', $worker))
            ->assertRedirect(route('users.index'));

        $worker->refresh();
        $this->assertFalse($worker->is_active);
        $this->assertNotNull($worker->anonymized_at);
        $this->assertStringStartsWith('anonimo_', $worker->email);
        $this->assertSame(0, AccessLog::where('event', 'nonexistent')->count());
    }
}
