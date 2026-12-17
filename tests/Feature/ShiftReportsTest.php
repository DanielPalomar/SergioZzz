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

class ShiftReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createUser(UserRole $role = UserRole::USER): User
    {
        $user = User::factory()->create([
            'is_active' => true,
            'password' => Hash::make('Password123!'),
        ]);
        $user->assignRole($role->value);

        return $user;
    }

    public function test_monthly_annual_and_swaps_reports_calculate_accurately_and_isolate_users(): void
    {
        $workerA = $this->createUser();
        $workerB = $this->createUser();

        // Turnos de Worker A en 2026
        Shift::create([
            'user_id' => $workerA->id,
            'date' => '2026-01-10',
            'shift_type' => ShiftType::MANANA, // 7h
            'hours' => 7.0,
        ]);
        Shift::create([
            'user_id' => $workerA->id,
            'date' => '2026-12-01',
            'shift_type' => ShiftType::NOCHE, // 10h
            'hours' => 10.0,
        ]);
        Shift::create([
            'user_id' => $workerA->id,
            'date' => '2026-12-05',
            'shift_type' => ShiftType::TARDE_NOCHE, // 17h
            'hours' => 17.0,
        ]);
        Shift::create([
            'user_id' => $workerA->id,
            'date' => '2026-12-09',
            'shift_type' => ShiftType::LIBRE_CAMBIO,
            'hours' => 0.0,
            'is_swap' => true,
            'swap_partner_name' => 'Ana Ruiz',
            'swap_original_date' => '2026-12-09',
            'swap_direction' => 'owed_to_me',
            'swap_settled' => false,
        ]);
        Shift::create([
            'user_id' => $workerA->id,
            'date' => '2026-12-12',
            'shift_type' => ShiftType::MANANA,
            'hours' => 7.0,
            'is_swap' => true,
            'swap_partner_name' => 'Pedro Gil',
            'swap_original_date' => '2026-12-12',
            'swap_return_date' => '2026-12-20',
            'swap_direction' => 'settled',
            'swap_settled' => true,
        ]);

        // Mensual de diciembre: 10 + 17 + 0 + 7 = 34h
        $this->actingAs($workerA)
            ->get(route('reports.index', ['tab' => 'mensual', 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('34 h')
            ->assertSee('Ana Ruiz');

        // Anual 2026: 7 + 34 = 41h
        $this->actingAs($workerA)
            ->get(route('reports.index', ['tab' => 'anual', 'year' => 2026]))
            ->assertOk()
            ->assertSee('41 h')
            ->assertSee('Enero')
            ->assertSee('Diciembre');

        // Turnos cambiados: muestra balance pendiente de Ana Ruiz y devolución de Pedro Gil
        $this->actingAs($workerA)
            ->get(route('reports.index', ['tab' => 'cambios', 'year' => 2026]))
            ->assertOk()
            ->assertSee('Ana Ruiz')
            ->assertSee('Pedro Gil')
            ->assertSee('Turnos que te deben')
            ->assertSee('Turnos que debes')
            ->assertSee('20/12/2026');

        // Worker B no ve los cambios ni datos de Worker A
        $this->actingAs($workerB)
            ->get(route('reports.index', ['tab' => 'cambios', 'year' => 2026]))
            ->assertOk()
            ->assertDontSee('Ana Ruiz')
            ->assertDontSee('Pedro Gil');
    }

    public function test_all_pdf_and_excel_report_exports_work(): void
    {
        $worker = $this->createUser();

        Shift::create([
            'user_id' => $worker->id,
            'date' => '2026-12-03',
            'shift_type' => ShiftType::MANANA_TARDE,
            'hours' => 14.0,
            'is_swap' => true,
            'swap_partner_name' => 'Lucía Sanz',
            'swap_original_date' => '2026-12-03',
            'swap_direction' => 'i_owe',
            'swap_settled' => false,
        ]);

        // PDFs
        foreach ([
            route('reports.monthly.pdf', ['month' => '2026-12']),
            route('reports.annual.pdf', ['year' => 2026]),
            route('reports.swaps.pdf', ['year' => 2026]),
        ] as $pdfUrl) {
            $res = $this->actingAs($worker)->get($pdfUrl);
            $res->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }

        // Excel (.xlsx)
        foreach ([
            route('reports.monthly.excel', ['month' => '2026-12']),
            route('reports.annual.excel', ['year' => 2026]),
            route('reports.swaps.excel', ['year' => 2026]),
        ] as $xlsxUrl) {
            $res = $this->actingAs($worker)->get($xlsxUrl);
            $res->assertOk();
            $this->assertStringContainsString(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                (string) $res->headers->get('content-type')
            );
        }
    }
}
