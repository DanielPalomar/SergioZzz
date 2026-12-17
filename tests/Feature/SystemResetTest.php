<?php

namespace Tests\Feature;

use App\Enums\ShiftType;
use App\Enums\UserRole;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SystemResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function makeUser(UserRole $role, string $password = 'Password123!'): User
    {
        $user = User::factory()->create([
            'is_active' => true,
            'password' => Hash::make($password),
        ]);
        $user->assignRole($role->value);

        return $user;
    }

    public function test_user_can_reset_own_calendar_by_year_or_completely_without_affecting_others(): void
    {
        $workerA = $this->makeUser(UserRole::USER);
        $workerB = $this->makeUser(UserRole::USER);

        Shift::create(['user_id' => $workerA->id, 'date' => '2025-06-10', 'shift_type' => ShiftType::MANANA, 'hours' => 7.0]);
        Shift::create(['user_id' => $workerA->id, 'date' => '2026-12-10', 'shift_type' => ShiftType::NOCHE, 'hours' => 10.0]);
        Shift::create(['user_id' => $workerB->id, 'date' => '2026-12-10', 'shift_type' => ShiftType::TARDE, 'hours' => 7.0]);

        // Falla si la confirmación no es RESETEAR
        $this->actingAs($workerA)->post(route('profile.calendar.reset'), [
            'scope' => 'year',
            'year' => 2026,
            'password' => 'Password123!',
            'confirmation' => 'mal',
        ])->assertSessionHasErrors('confirmation', null, 'calendarReset');

        // Vacía solo el año 2026 del usuario A
        $this->actingAs($workerA)->post(route('profile.calendar.reset'), [
            'scope' => 'year',
            'year' => 2026,
            'password' => 'Password123!',
            'confirmation' => 'RESETEAR',
        ])->assertRedirect(route('profile.edit'));

        $this->assertSame(1, $workerA->shifts()->count()); // Queda el de 2025
        $this->assertSame(1, $workerB->shifts()->count()); // Worker B intacto

        // Vacía todo su calendario
        $this->actingAs($workerA)->post(route('profile.calendar.reset'), [
            'scope' => 'all',
            'password' => 'Password123!',
            'confirmation' => 'RESETEAR',
        ])->assertRedirect(route('profile.edit'));

        $this->assertSame(0, $workerA->shifts()->count());
        $this->assertSame(1, $workerB->shifts()->count());
        $this->assertDatabaseHas('access_logs', [
            'user_id' => $workerA->id,
            'event' => 'user_calendar_reset',
        ]);
    }

    public function test_regular_user_cannot_access_admin_system_reset(): void
    {
        $worker = $this->makeUser(UserRole::USER);

        $this->actingAs($worker)->get(route('system.reset.index'))->assertForbidden();
        $this->actingAs($worker)->post(route('system.reset.execute'), [
            'scope' => 'all_shifts',
            'password' => 'Password123!',
            'confirmation' => 'RESETEAR',
        ])->assertForbidden();
    }

    public function test_admin_can_reset_single_user_shifts_all_shifts_operational_and_factory(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN);
        $workerA = $this->makeUser(UserRole::USER);
        $workerB = $this->makeUser(UserRole::USER);

        Shift::create(['user_id' => $admin->id, 'date' => '2026-12-01', 'shift_type' => ShiftType::MANANA, 'hours' => 7.0]);
        Shift::create(['user_id' => $workerA->id, 'date' => '2026-12-02', 'shift_type' => ShiftType::TARDE, 'hours' => 7.0]);
        Shift::create(['user_id' => $workerB->id, 'date' => '2026-12-03', 'shift_type' => ShiftType::NOCHE, 'hours' => 10.0]);

        // 1. Solo turnos de workerA
        $this->actingAs($admin)->post(route('system.reset.execute'), [
            'scope' => 'user_shifts',
            'target_user_id' => $workerA->id,
            'password' => 'Password123!',
            'confirmation' => 'RESETEAR',
        ])->assertRedirect(route('system.reset.index'));

        $this->assertSame(0, $workerA->shifts()->count());
        $this->assertSame(1, $workerB->shifts()->count());
        $this->assertSame(1, $admin->shifts()->count());

        // 2. Todos los turnos manteniendo usuarios
        $this->actingAs($admin)->post(route('system.reset.execute'), [
            'scope' => 'all_shifts',
            'password' => 'Password123!',
            'confirmation' => 'RESETEAR',
        ])->assertRedirect(route('system.reset.index'));

        $this->assertSame(0, Shift::count());
        $this->assertSame(3, User::count());

        // 3. Reseteo operativo (borra turnos y demás usuarios, mantiene al admin)
        Shift::create(['user_id' => $workerB->id, 'date' => '2026-12-04', 'shift_type' => ShiftType::NOCHE, 'hours' => 10.0]);

        $this->actingAs($admin)->post(route('system.reset.execute'), [
            'scope' => 'operational',
            'password' => 'Password123!',
            'confirmation' => 'RESETEAR',
        ])->assertRedirect(route('system.reset.index'));

        $this->assertSame(0, Shift::count());
        $this->assertSame(1, User::count());
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // 4. Reseteo de fábrica limpia también ajustes personalizados y registros
        \App\Models\AppSetting::setValue('app_name', 'Turnoges Personalizado');

        $this->actingAs($admin)->post(route('system.reset.execute'), [
            'scope' => 'factory',
            'password' => 'Password123!',
            'confirmation' => 'RESETEAR',
        ])->assertRedirect(route('system.reset.index'));

        $this->assertSame(0, \App\Models\AppSetting::count());
        $this->assertSame(1, User::count());
    }
}
