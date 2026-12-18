<?php

namespace App\Http\Controllers;

use App\Models\AuthUser;
use App\Models\User;
use App\Services\Kpi\PenilaiAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KpiAccountController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeKelola();

        $q = trim((string) $request->string('q'));
        $bagian = trim((string) $request->string('bagian'));
        $status = trim((string) $request->string('status'));

        $query = User::query()
            ->where('is_active', 1)
            ->whereColumn('id', '<>', 'atasan_id')
            ->whereExists(function ($subquery) {
                $subquery->selectRaw('1')
                    ->from('users as bawahan')
                    ->whereColumn('bawahan.atasan_id', 'users.id')
                    ->where('bawahan.is_active', 1)
                    ->whereColumn('bawahan.id', '<>', 'bawahan.atasan_id');
            })
            ->with(['bawahan', 'kpiTemplate'])
            ->with(['kpiTemplate'])
            ->select('users.*')
            ->with(['bawahan' => function ($relation) {
                $relation->where('is_active', 1)->select('id', 'atasan_id');
            }]);

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('nama', 'like', "%{$q}%")
                    ->orWhere('nip', 'like', "%{$q}%")
                    ->orWhere('pin', 'like', "%{$q}%");
            });
        }
        if ($bagian !== '') {
            $query->where('bagian', $bagian);
        }

        $penilaiIds = (clone $query)->pluck('id');
        $accounts = AuthUser::query()
            ->whereIn('karyawan_id', $penilaiIds)
            ->get()
            ->keyBy('karyawan_id');

        if ($status === 'punya') {
            $query->whereExists(function ($subquery) {
                $subquery->selectRaw('1')->from('auth_users')->whereColumn('auth_users.karyawan_id', 'users.id');
            });
        } elseif ($status === 'belum') {
            $query->whereNotExists(function ($subquery) {
                $subquery->selectRaw('1')->from('auth_users')->whereColumn('auth_users.karyawan_id', 'users.id');
            });
        }

        $penilai = $query->orderBy('nama')->paginate(15)->withQueryString();
        $bagianList = User::query()->where('is_active', 1)->whereNotNull('bagian')->where('bagian', '<>', '')->distinct()->orderBy('bagian')->pluck('bagian');

        $summaryBase = User::query()
            ->where('is_active', 1)
            ->whereColumn('id', '<>', 'atasan_id')
            ->whereExists(function ($subquery) {
                $subquery->selectRaw('1')->from('users as bawahan')
                    ->whereColumn('bawahan.atasan_id', 'users.id')
                    ->where('bawahan.is_active', 1)
                    ->whereColumn('bawahan.id', '<>', 'bawahan.atasan_id');
            });
        $total = (clone $summaryBase)->count();
        $punya = (clone $summaryBase)->whereExists(function ($subquery) {
            $subquery->selectRaw('1')->from('auth_users')->whereColumn('auth_users.karyawan_id', 'users.id');
        })->count();

        $tanpaKaryawan = AuthUser::query()->where('role', 'penilai')->whereNull('karyawan_id')->orderBy('name')->get();
        $availableAccounts = AuthUser::query()
            ->whereIn('role', ['admin', 'hrd', 'payroll', 'ga', 'vp'])
            ->whereNull('karyawan_id')
            ->where('is_active', 1)
            ->orderBy('name')->get();

        return view('kpi.akun', [
            'title' => 'Akun Penilai',
            'penilai' => $penilai,
            'accounts' => $accounts,
            'availableAccounts' => $availableAccounts,
            'tanpaKaryawan' => $tanpaKaryawan,
            'bagianList' => $bagianList,
            'ringkasan' => ['total' => $total, 'punya' => $punya, 'belum' => $total - $punya],
            'filters' => compact('q', 'bagian', 'status'),
        ]);
    }

    public function bulkCreate(Request $request)
    {
        $this->authorizeKelola();

        $created = [];
        DB::transaction(function () use (&$created) {
            $penilai = $this->penilaiCandidates()->get();

            foreach ($penilai as $employee) {
                if (AuthUser::query()->where('karyawan_id', $employee->id)->exists()) {
                    continue;
                }

                $base = trim((string) ($employee->nip ?: $employee->pin ?: $employee->nama));
                $username = PenilaiAccountService::generateUsername($base, fn ($candidate) => AuthUser::query()->where('username', $candidate)->exists());
                $password = PenilaiAccountService::defaultPassword();

                AuthUser::create([
                    'name' => $employee->nama,
                    'username' => $username,
                    'password' => Hash::make($password),
                    'role' => 'penilai',
                    'is_active' => 1,
                    'karyawan_id' => $employee->id,
                ]);

                $created[] = [
                    'nama' => $employee->nama,
                    'jabatan' => $employee->job_title ?: '-',
                    'bagian' => $employee->bagian ?: '-',
                    'username' => $username,
                    'password' => $password,
                ];

                $this->logAction('membuat akun penilai massal', null, $username);
            }
        });

        if ($created !== []) {
            $request->session()->put('kpi_penilai_created', $created);
        }

        return back()->with('success', count($created).' akun penilai berhasil dibuat. Password awal tersedia untuk diunduh pada hasil ini.');
    }

    public function createForEmployee(Request $request, User $karyawan)
    {
        $this->authorizeKelola();
        $this->ensurePenilaiCandidate($karyawan);

        if (AuthUser::query()->where('karyawan_id', $karyawan->id)->exists()) {
            throw ValidationException::withMessages(['karyawan' => 'Karyawan ini sudah memiliki akun.']);
        }

        $password = PenilaiAccountService::defaultPassword();
        $base = trim((string) ($karyawan->nip ?: $karyawan->pin ?: $karyawan->nama));
        $username = PenilaiAccountService::generateUsername($base, fn ($candidate) => AuthUser::query()->where('username', $candidate)->exists());

        DB::transaction(function () use ($karyawan, $username, $password) {
            AuthUser::create([
                'name' => $karyawan->nama,
                'username' => $username,
                'password' => Hash::make($password),
                'role' => 'penilai',
                'is_active' => 1,
                'karyawan_id' => $karyawan->id,
            ]);
        });

        $this->logAction('membuat akun penilai', $karyawan->id, $username);
        $request->session()->put('kpi_penilai_created', [[
            'nama' => $karyawan->nama,
            'jabatan' => $karyawan->job_title ?: '-',
            'bagian' => $karyawan->bagian ?: '-',
            'username' => $username,
            'password' => $password,
        ]]);

        return back()->with('success', 'Akun penilai berhasil dibuat. Password awal tersedia satu kali pada halaman ini.');
    }

    public function resetPassword(Request $request, AuthUser $akun)
    {
        $this->authorizeKelola();
        if ($akun->role !== 'penilai') {
            abort(403, 'Halaman ini hanya dapat mereset akun penilai.');
        }

        $password = PenilaiAccountService::defaultPassword();
        $akun->update(['password' => Hash::make($password)]);
        $this->logAction('reset password akun penilai', $akun->karyawan_id, $akun->username);

        $request->session()->flash('reset_password', ['username' => $akun->username, 'password' => $password]);

        return back()->with('success', 'Password baru akun penilai berhasil dibuat dan ditampilkan satu kali.');
    }

    public function toggle(AuthUser $akun)
    {
        $this->authorizeKelola();
        if ($akun->role !== 'penilai') {
            abort(403, 'Halaman ini hanya dapat mengubah akun penilai.');
        }

        $akun->update(['is_active' => ! $akun->is_active]);
        $this->logAction($akun->is_active ? 'mengaktifkan akun penilai' : 'menonaktifkan akun penilai', $akun->karyawan_id, $akun->username);

        return back()->with('success', 'Status akun penilai berhasil diubah.');
    }

    public function linkExisting(Request $request, User $karyawan)
    {
        $this->authorizeKelola();
        $this->ensurePenilaiCandidate($karyawan);

        $request->validate([
            'auth_user_id' => 'required|integer|exists:auth_users,id',
        ]);

        $akun = DB::transaction(function () use ($request, $karyawan): AuthUser {
            $akun = AuthUser::query()
                ->lockForUpdate()
                ->findOrFail($request->integer('auth_user_id'));

            if (
                ! in_array($akun->role, ['admin', 'hrd', 'payroll', 'ga', 'vp'], true)
                || $akun->karyawan_id !== null
                || ! $akun->is_active
            ) {
                abort(403, 'Akun tersebut tidak dapat ditautkan.');
            }

            $akunLama = AuthUser::query()
                ->where('karyawan_id', $karyawan->id)
                ->lockForUpdate()
                ->first();

            if ($akunLama && $akunLama->role !== 'penilai') {
                throw ValidationException::withMessages([
                    'karyawan' => 'Karyawan ini sudah terhubung ke akun selain akun penilai.',
                ]);
            }

            if ($akunLama) {
                DB::table('users')
                    ->where('atasan_auth_id', $akunLama->id)
                    ->update([
                        'atasan_auth_id' => $akun->id,
                        'updated_at' => now(),
                    ]);

                $akunLama->update([
                    'karyawan_id' => null,
                    'is_active' => false,
                ]);
            }

            $akun->update([
                'name' => $karyawan->nama,
                'karyawan_id' => $karyawan->id,
                'can_review_kpi' => true,
            ]);

            return $akun;
        });

        $this->logAction('menautkan akun yang sudah ada', $karyawan->id, $akun->username);

        return back()->with('success', 'Akun jabatan berhasil ditautkan sebagai penilai. Akun penilai lama dinonaktifkan bila ada.');
    }

    public function createWithoutEmployee(Request $request)
    {
        $this->authorizeKelola();
        $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:auth_users,username',
        ]);

        $password = PenilaiAccountService::defaultPassword();
        $akun = AuthUser::create([
            'name' => $request->name,
            'username' => $request->username,
            'password' => Hash::make($password),
            'role' => 'penilai',
            'is_active' => 1,
            'karyawan_id' => null,
        ]);

        $this->logAction('membuat akun penilai tanpa karyawan', null, $akun->username);
        $request->session()->put('kpi_penilai_created', [[
            'nama' => $akun->name,
            'jabatan' => '-',
            'bagian' => '-',
            'username' => $akun->username,
            'password' => $password,
        ]]);

        return back()->with('success', 'Akun penilai tanpa data karyawan berhasil dibuat.');
    }

    public function download(Request $request)
    {
        $this->authorizeKelola();
        $rows = $request->session()->get('kpi_penilai_created', []);
        $request->session()->forget('kpi_penilai_created');

        if ($rows === []) {
            return back()->with('error', 'Daftar akun yang dapat diunduh sudah tidak tersedia.');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['Nama', 'Jabatan', 'Bagian', 'Username', 'Password Awal']], null, 'A1');
        $sheet->fromArray(array_map(fn ($row) => [
            $row['nama'],
            $row['jabatan'],
            $row['bagian'],
            $row['username'],
            $row['password'],
        ], $rows), null, 'A2');

        $path = tempnam(sys_get_temp_dir(), 'kpi-akun-');
        if ($path === false) {
            throw ValidationException::withMessages(['unduh' => 'File sementara tidak dapat dibuat.']);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        $this->logAction('mengunduh daftar akun penilai', null, null);

        return response()->download($path, 'Daftar_Akun_Penilai.xlsx')->deleteFileAfterSend(true);
    }

    private function penilaiCandidates()
    {
        return User::query()
            ->where('is_active', 1)
            ->whereColumn('id', '<>', 'atasan_id')
            ->whereExists(function ($subquery) {
                $subquery->selectRaw('1')->from('users as bawahan')
                    ->whereColumn('bawahan.atasan_id', 'users.id')
                    ->where('bawahan.is_active', 1)
                    ->whereColumn('bawahan.id', '<>', 'bawahan.atasan_id');
            })
            ->orderBy('nama');
    }

    private function ensurePenilaiCandidate(User $karyawan): void
    {
        abort_unless(
            $karyawan->is_active == 1
                && $karyawan->atasan_id !== $karyawan->id
                && User::query()->where('atasan_id', $karyawan->id)->where('is_active', 1)->whereColumn('id', '<>', 'atasan_id')->exists(),
            403,
            'Karyawan tersebut bukan penilai aktif.'
        );
    }

    private function authorizeKelola(): void
    {
        abort_unless(auth('admin')->user()?->can('kpi.kelola'), 403, 'Akses ditolak.');
    }

    private function logAction(string $action, ?int $targetKaryawanId, ?string $targetUsername): void
    {
        Log::info('KPI akun penilai', [
            'actor_id' => auth('admin')->id(),
            'action' => $action,
            'target_karyawan_id' => $targetKaryawanId,
            'target_username' => $targetUsername,
        ]);
    }
}
