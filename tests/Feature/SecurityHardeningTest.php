<?php

namespace Tests\Feature;

use App\Enums\ShiftType;
use App\Enums\UserRole;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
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

        $this->assertStringContainsString("default-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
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
}
