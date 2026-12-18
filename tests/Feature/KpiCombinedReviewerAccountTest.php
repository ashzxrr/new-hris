<?php

namespace Tests\Feature;

use App\Models\AuthUser;
use App\Models\User;
use App\Http\Controllers\KpiAccountController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class KpiCombinedReviewerAccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('auth_users');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('nip')->nullable();
            $table->string('pin')->nullable();
            $table->string('job_title')->nullable();
            $table->string('job_level')->nullable();
            $table->string('bagian')->nullable();
            $table->unsignedBigInteger('tl_id')->nullable();
            $table->unsignedBigInteger('atasan_id')->nullable();
            $table->unsignedBigInteger('atasan_auth_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('auth_users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable()->unique();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('password');
            $table->string('role');
            $table->boolean('can_review_kpi')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('auth_users');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_existing_department_account_replaces_and_disables_duplicate_reviewer_login(): void
    {
        $karyawanId = DB::table('users')->insertGetId([
            'nama' => 'KIDUNG ALFIANI SIDIQ',
            'nip' => 'LMG-2024-321',
            'is_active' => true,
        ]);
        DB::table('users')->insert([
            'nama' => 'Bawahan',
            'atasan_id' => $karyawanId,
            'is_active' => true,
        ]);

        $oldAccount = AuthUser::create([
            'name' => 'KIDUNG ALFIANI SIDIQ',
            'username' => 'old-reviewer-'.Str::uuid(),
            'password' => 'password',
            'role' => 'penilai',
            'karyawan_id' => $karyawanId,
            'is_active' => true,
        ]);
        DB::table('users')->insert([
            'nama' => 'Bawahan Auth',
            'atasan_auth_id' => $oldAccount->id,
            'is_active' => true,
        ]);
        $departmentAccount = AuthUser::create([
            'name' => 'HRD',
            'username' => 'hrd-'.Str::uuid(),
            'password' => 'password',
            'role' => 'hrd',
            'is_active' => true,
        ]);

        Auth::guard('admin')->setUser($departmentAccount);
        $request = Request::create('/kpi/akun/karyawan/'.$karyawanId.'/tautkan', 'POST', [
            'auth_user_id' => $departmentAccount->id,
        ]);
        app(KpiAccountController::class)->linkExisting($request, User::query()->findOrFail($karyawanId));

        $this->assertDatabaseHas('auth_users', [
            'id' => $departmentAccount->id,
            'name' => 'KIDUNG ALFIANI SIDIQ',
            'karyawan_id' => $karyawanId,
            'role' => 'hrd',
            'can_review_kpi' => true,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('auth_users', [
            'id' => $oldAccount->id,
            'karyawan_id' => null,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('users', [
            'nama' => 'Bawahan Auth',
            'atasan_auth_id' => $departmentAccount->id,
        ]);
        $this->assertTrue($departmentAccount->fresh()->canReviewKpi());
        $this->assertTrue($departmentAccount->fresh()->can('kpi.akses'));
    }

    public function test_vp_can_access_kpi_as_assessor_without_kpi_management_access(): void
    {
        $karyawanId = DB::table('users')->insertGetId([
            'nama' => 'EDRIC WIJAYA',
            'pin' => '897',
            'job_title' => 'Vice President',
            'is_active' => true,
        ]);
        DB::table('users')->insert([
            'nama' => 'Bawahan VP',
            'atasan_id' => $karyawanId,
            'is_active' => true,
        ]);

        $vp = AuthUser::create([
            'name' => 'EDRIC WIJAYA',
            'username' => 'vp-'.Str::uuid(),
            'password' => 'password',
            'role' => 'vp',
            'can_review_kpi' => true,
            'karyawan_id' => $karyawanId,
            'is_active' => true,
        ]);

        $this->assertTrue($vp->can('kpi.akses'));
        $this->assertFalse($vp->can('kpi.kelola'));
    }
}
