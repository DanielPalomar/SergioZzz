<?php

namespace Tests\Feature;

use App\Enums\ShiftType;
use App\Enums\UserRole;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CalendarMyDutyFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function makeUser(): User
    {
        $user = User::factory()->create([
            'is_active' => true,
            'password' => Hash::make('Password123!'),
        ]);
        $user->assignRole(UserRole::USER->value);

        return $user;
    }

    public function test_quick_keypad_json_upsert_and_delete_return_live_month_stats(): void
    {
        $user = $this->makeUser();

        $res = $this->actingAs($user)->postJson(route('calendar.shifts.upsert'), [
            'date' => '2026-12-01',
            'shift_type' => ShiftType::NOCHE->value,
            'view_month' => '2026-12',
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('shift.shift_type', 'noche')
            ->assertJsonPath('stats.totalHours', 10)
            ->assertJsonPath('stats.countsByType.noche', 1);

        $shiftId = $res->json('shift.id');

        $del = $this->actingAs($user)->deleteJson(route('calendar.shifts.destroy', $shiftId).'?view_month=2026-12');
        $del->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('stats.totalHours', 0);
    }

    public function test_libre_disposicion_is_recorded_as_a_zero_hour_shift(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->postJson(route('calendar.shifts.upsert'), [
                'date' => '2026-12-02',
                'shift_type' => ShiftType::LIBRE_DISPOSICION->value,
                'view_month' => '2026-12',
            ])
            ->assertOk()
            ->assertJsonPath('shift.shift_type', 'libre_disposicion')
            ->assertJsonPath('shift.shortCode', 'LD')
            ->assertJsonPath('shift.hours', 0)
            ->assertJsonPath('stats.totalShifts', 1)
            ->assertJsonPath('stats.totalHours', 0);
    }

    public function test_swap_assigns_changed_and_return_shifts_and_reports_pending_debt(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->postJson(route('calendar.shifts.upsert'), [
            'date' => '2026-12-10',
            'shift_type' => ShiftType::LIBRE_CAMBIO->value,
            'swap_partner_name' => 'María López',
            'swap_original_date' => '2026-12-14',
            'swap_original_shift_type' => ShiftType::MANANA->value,
            'swap_return_date' => '2026-12-20',
            'swap_return_shift_type' => ShiftType::NOCHE->value,
            'swap_direction' => 'owed_to_me',
        ])->assertOk();

        $swap = Shift::query()->where('user_id', $user->id)->whereDate('date', '2026-12-10')->firstOrFail();
        $changedShift = Shift::query()->where('user_id', $user->id)->whereDate('date', '2026-12-14')->firstOrFail();
        $returnShift = Shift::query()->where('user_id', $user->id)->whereDate('date', '2026-12-20')->firstOrFail();

        $this->assertTrue($swap->swap_settled);
        $this->assertSame($swap->id, $changedShift->swap_parent_id);
        $this->assertSame(ShiftType::MANANA, $changedShift->shift_type);
        $this->assertSame($swap->id, $returnShift->swap_parent_id);
        $this->assertSame(ShiftType::NOCHE, $returnShift->shift_type);

        $this->actingAs($user)
            ->get(route('calendar.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('María', false)
            ->assertSee('Día cambiado')
            ->assertSee('swap_info', false);

        $this->actingAs($user)->postJson(route('calendar.shifts.upsert'), [
            'date' => '2026-12-11',
            'shift_type' => ShiftType::LIBRE_CAMBIO->value,
            'swap_partner_name' => 'Pedro Gil',
            'swap_original_date' => '2026-12-15',
            'swap_original_shift_type' => ShiftType::TARDE->value,
            'swap_direction' => 'i_owe',
        ])->assertOk();

        $this->actingAs($user)
            ->get(route('reports.index', ['tab' => 'cambios', 'year' => 2026]))
            ->assertOk()
            ->assertSee('Turnos que debes')
            ->assertSee('Pedro Gil')
            ->assertSee('Tarde')
            ->assertSee('Turno de devolución');
    }

    public function test_assigned_swap_shift_requires_a_distinct_date(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->postJson(route('calendar.shifts.upsert'), [
                'date' => '2026-12-10',
                'shift_type' => ShiftType::LIBRE_CAMBIO->value,
                'swap_original_shift_type' => ShiftType::MANANA->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('swap_original_date');

        $this->actingAs($user)
            ->postJson(route('calendar.shifts.upsert'), [
                'date' => '2026-12-10',
                'shift_type' => ShiftType::LIBRE_CAMBIO->value,
                'swap_original_date' => '2026-12-10',
                'swap_original_shift_type' => ShiftType::MANANA->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('swap_original_date');
    }

    public function test_one_click_settle_swap_works_and_blocks_other_users(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();

        $shift = Shift::create([
            'user_id' => $owner->id,
            'date' => '2026-12-10',
            'shift_type' => ShiftType::LIBRE_CAMBIO,
            'hours' => 0.0,
            'is_swap' => true,
            'swap_partner_name' => 'María López',
            'swap_direction' => 'owed_to_me',
            'swap_settled' => false,
        ]);

        // Otro usuario recibe 403
        $this->actingAs($other)
            ->post(route('calendar.shifts.settle', $shift))
            ->assertForbidden();

        // El dueño lo marca como devuelto en 1 clic
        $this->actingAs($owner)
            ->post(route('calendar.shifts.settle', $shift))
            ->assertRedirect(route('calendar.index', ['month' => '2026-12']));

        $shift->refresh();
        $this->assertTrue($shift->swap_settled);
        $this->assertSame('settled', $shift->swap_direction);
        $this->assertNotNull($shift->swap_return_date);
    }

    public function test_calendar_marks_national_holidays_and_allows_toggling_custom_holidays(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();

        // Diciembre 2026 incluye Día de la Constitución, Inmaculada y Navidad
        $this->actingAs($owner)
            ->get(route('calendar.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Navidad')
            ->assertSee('Día de la Constitución');

        // Marcar un festivo local personalizado y poder asignar un turno ese mismo día
        $this->actingAs($owner)
            ->postJson(route('calendar.holidays.toggle'), [
                'date' => '2026-12-10',
                'is_holiday' => true,
                'name' => 'Fiesta local',
            ])
            ->assertOk()
            ->assertJsonPath('is_holiday', true)
            ->assertJsonPath('holiday_name', 'Fiesta local');

        $this->actingAs($owner)
            ->postJson(route('calendar.shifts.upsert'), [
                'date' => '2026-12-10',
                'shift_type' => ShiftType::MANANA->value,
                'view_month' => '2026-12',
            ])
            ->assertOk()
            ->assertJsonPath('shift.shift_type', ShiftType::MANANA->value);

        // El otro usuario no ve el festivo personalizado del dueño
        $this->actingAs($other)
            ->get(route('calendar.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertDontSee('Fiesta local');

        // El dueño puede desmarcar un festivo nacional (Navidad) para su calendario
        $this->actingAs($owner)
            ->postJson(route('calendar.holidays.toggle'), [
                'date' => '2026-12-25',
                'is_holiday' => false,
            ])
            ->assertOk()
            ->assertJsonPath('is_holiday', false);
    }
}
