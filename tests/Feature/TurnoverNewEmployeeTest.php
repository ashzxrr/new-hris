<?php

namespace Tests\Feature;

use App\Models\AuthUser;
use App\Models\User;
use App\Services\Turnover\NewEmployeeCohortService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class TurnoverNewEmployeeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('auth_users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('password');
            $table->string('role');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('pin')->unique();
            $table->string('nip')->nullable();
            $table->string('nama');
            $table->string('bagian')->nullable();
            $table->unsignedBigInteger('tl_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_11_03_015953_add_turnover_dates_to_users_table.php');
        $migration->up();

        Carbon::setTestNow('2026-12-14 12:00:00');
        CarbonImmutable::setTestNow('2026-12-14 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_new_employee_scope_and_accessors_respect_three_month_boundaries(): void
    {
        $activeRecent = $this->createEmployee('NEW-ACTIVE', '2026-09-15');
        $this->createEmployee('ACTIVE-BOUNDARY', '2026-09-14');
        $earlyExit = $this->createEmployee('NEW-EXIT', '2026-09-14', '2026-12-13', false);
        $this->createEmployee('EXIT-BOUNDARY', '2026-09-14', '2026-12-14', false);
        $this->createEmployee('NO-START', null);

        $this->assertEqualsCanonicalizing(
            ['NEW-ACTIVE', 'NEW-EXIT'],
            User::query()->karyawanBaru()->pluck('pin')->all(),
        );
        $this->assertTrue($activeRecent->is_karyawan_baru);
        $this->assertSame(90, $activeRecent->masa_kerja_hari);
        $this->assertTrue($earlyExit->is_karyawan_baru);
        $this->assertSame(90, $earlyExit->masa_kerja_hari);
    }

    public function test_cohort_dashboard_computes_retention_and_maturity_from_dates(): void
    {
        $admin = $this->createAdmin();
        $this->createEmployee('COHORT-EXITED', '2026-10-01', '2026-10-02', false);
        $this->createEmployee('COHORT-ACTIVE', '2026-10-01');

        $this->actingAs($admin, 'admin')
            ->get(route('turnover.new-employees', [
                'group_by' => 'month',
                'from' => '2026-10-01',
                'to' => '2026-10-31',
            ]))
            ->assertOk()
            ->assertSee('Karyawan Baru')
            ->assertSee('10/2026')
            ->assertSee('50.0%')
            ->assertSee('H+90')
            ->assertSee('Early attrition');

        $cohort = app(NewEmployeeCohortService::class)->dashboardData(
            CarbonImmutable::parse('2026-10-01'),
            CarbonImmutable::parse('2026-10-31'),
            'month',
        )['cohorts'][0];

        $this->assertSame(50.0, $cohort['retention'][1]);
        $this->assertNull($cohort['retention'][90]);
        $this->assertTrue($cohort['early_attrition']);
    }

    public function test_evaluation_panel_lists_due_checkpoints_for_active_new_employees(): void
    {
        $admin = $this->createAdmin();
        $this->createEmployee('DUE-H7', '2026-12-07');
        $this->createEmployee('DUE-H30', '2026-11-14');
        $this->createEmployee('DUE-H80', '2026-09-25');

        $this->actingAs($admin, 'admin')
            ->get(route('turnover.index'))
            ->assertOk()
            ->assertSee('Evaluasi Karyawan Baru')
            ->assertSee('DUE-H7')
            ->assertSee('DUE-H30')
            ->assertSee('DUE-H80')
            ->assertSee('H+7')
            ->assertSee('H+30')
            ->assertSee('H+80');
    }

    public function test_resigning_a_new_employee_still_requires_a_reason(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee('NO-REASON', '2026-11-01');

        $this->actingAs($admin, 'admin')
            ->from(route('karyawan.index'))
            ->put(route('karyawan.resignBulk'), [
                'ids' => [$employee->id],
                'tanggal_resign' => '2026-12-14',
            ])
            ->assertRedirect(route('karyawan.index'))
            ->assertSessionHasErrors('alasan_resign');

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'is_active' => true,
            'tanggal_resign' => null,
        ]);
    }

    private function createAdmin(): AuthUser
    {
        return AuthUser::create([
            'name' => 'HR Admin',
            'username' => 'hr-'.Str::uuid(),
            'password' => 'password',
            'role' => 'ga',
        ]);
    }

    private function createEmployee(
        string $pin,
        ?string $startDate,
        ?string $resignDate = null,
        bool $isActive = true,
    ): User {
        return User::create([
            'pin' => $pin,
            'nip' => $pin,
            'nama' => $pin,
            'bagian' => 'Produksi',
            'is_active' => $isActive,
            'tanggal_masuk' => $startDate,
            'tanggal_resign' => $resignDate,
            'alasan_resign' => $resignDate ? 'Mengundurkan diri' : null,
        ]);
    }
}
