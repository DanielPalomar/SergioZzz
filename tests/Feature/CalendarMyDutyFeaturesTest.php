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
}
