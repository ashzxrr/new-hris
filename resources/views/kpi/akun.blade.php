@extends('layouts.app')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div>
            <h1 class="text-xl font-semibold text-[#2F4156]">Akun Penilai</h1>
            <p class="text-xs text-[#567C8D] mt-1">Kelola akun penilaian bagi karyawan yang memiliki bawahan aktif.</p>
        </div>
        <form method="POST" action="{{ route('kpi.akun.bulk') }}" onsubmit="return confirm('Buat akun otomatis untuk semua penilai yang belum memiliki akun?')">
            @csrf
            <button type="submit" class="pbtn pbtn-primary">Buat Akun Otomatis</button>
        </form>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg border border-[#B7DDC8] bg-[#E0F2EA] p-3 text-sm text-[#1B7A4A]">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-lg border border-[#F2C6C6] bg-[#FEE2E2] p-3 text-sm text-[#B91C1C]">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-lg border border-[#F2C6C6] bg-[#FEE2E2] p-3 text-sm text-[#B91C1C]">
            <ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if(session('reset_password'))
        <div class="mb-4 rounded-lg border border-[#C8D9E6] bg-white p-4 text-sm text-[#2F4156]">
            <strong>Password baru (ditampilkan sekali):</strong>
            {{ session('reset_password.username') }} / {{ session('reset_password.password') }}
        </div>
    @endif

    @if(session()->has('kpi_penilai_created'))
        <div class="mb-5 rounded-[11px] border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-[#2F4156]"><strong>{{ count(session('kpi_penilai_created')) }}</strong> akun dibuat. Password awal hanya tersedia sampai file diunduh atau halaman ditutup.</p>
                <a href="{{ route('kpi.akun.download') }}" class="pbtn pbtn-primary pbtn-sm">Unduh Daftar Akun (Excel)</a>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">
        @foreach([['Total Penilai', $ringkasan['total']], ['Sudah Punya Akun', $ringkasan['punya']], ['Belum Punya Akun', $ringkasan['belum']]] as $card)
            <div class="bg-white rounded-[11px] border border-[#C8D9E6] p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
                <p class="text-[11px] text-[#567C8D] mb-1">{{ $card[0] }}</p>
                <p class="text-[22px] font-medium text-[#2F4156]">{{ $card[1] }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('kpi.akun') }}" class="mb-5 rounded-[11px] border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 items-end">
            <div><label for="akun-q">Pencarian</label><input id="akun-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nama, NIP, atau PIN"></div>
            <div><label for="akun-bagian">Bagian</label><select id="akun-bagian" name="bagian"><option value="">Semua Bagian</option>@foreach($bagianList as $item)<option value="{{ $item }}" @selected($filters['bagian'] === $item)>{{ $item }}</option>@endforeach</select></div>
            <div><label for="akun-status">Status Akun</label><select id="akun-status" name="status"><option value="">Semua Status</option><option value="punya" @selected($filters['status'] === 'punya')>Sudah punya akun</option><option value="belum" @selected($filters['status'] === 'belum')>Belum punya akun</option></select></div>
            <div class="flex gap-2"><button type="submit" class="pbtn pbtn-primary pbtn-sm">Terapkan</button><a href="{{ route('kpi.akun') }}" class="pbtn pbtn-secondary pbtn-sm">Reset</a></div>
        </div>
    </form>

    <div class="bg-white rounded-[11px] border border-[#C8D9E6] overflow-hidden shadow-[0_1px_4px_rgba(47,65,86,.06)] mb-6">
        <div class="overflow-x-auto">
            <table class="hris-table w-full min-w-[980px]"><thead><tr><th>Nama</th><th>NIP / PIN</th><th>Jabatan</th><th>Bagian</th><th>Status Akun</th><th>Aksi</th></tr></thead><tbody>
            @forelse($penilai as $employee)
                @php $akun = $accounts->get($employee->id); @endphp
                <tr>
                    <td>{{ $employee->nama }}</td><td>{{ $employee->nip ?: $employee->pin ?: '-' }}</td><td>{{ $employee->job_title ?: '-' }}</td><td>{{ $employee->bagian ?: '-' }}</td>
                    <td>
                        @if($akun)
                            <span class="badge {{ $akun->is_active ? 'badge-success' : 'badge-danger' }}">Akun: {{ $akun->username }} ({{ $akun->role }}, {{ $akun->is_active ? 'aktif' : 'nonaktif' }})</span>
                            @if($akun->canReviewKpi())
                                <span class="badge badge-success">Penilai</span>
                            @endif
                        @else
                            <span class="badge badge-warning">Belum punya akun</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex flex-wrap gap-2">
                            @if(!$akun)
                                <form method="POST" action="{{ route('kpi.akun.buat', $employee) }}">@csrf<button class="pbtn pbtn-primary pbtn-sm">Buat Akun</button></form>
                            @endif
                            @if((!$akun || $akun->role === 'penilai') && $availableAccounts->isNotEmpty())
                                <form method="POST" action="{{ route('kpi.akun.tautkan', $employee) }}" class="flex gap-1" @if($akun) onsubmit="return confirm('Gunakan akun jabatan ini dan nonaktifkan akun penilai lama?')" @endif>
                                    @csrf
                                    <select name="auth_user_id" required class="min-w-[180px]"><option value="">Pilih akun jabatan</option>@foreach($availableAccounts as $existing)<option value="{{ $existing->id }}">{{ $existing->name }} ({{ $existing->username }}, {{ $existing->role }})</option>@endforeach</select>
                                    <button class="pbtn pbtn-secondary pbtn-sm">{{ $akun ? 'Gabungkan akun' : 'Pakai akun ini' }}</button>
                                </form>
                            @endif
                            @if($akun && $akun->role === 'penilai')
                                <form method="POST" action="{{ route('kpi.akun.reset', $akun) }}" onsubmit="return confirm('Reset password akun ini menjadi waj123?')">@csrf<button class="pbtn pbtn-secondary pbtn-sm">Reset Password</button></form>
                                <form method="POST" action="{{ route('kpi.akun.toggle', $akun) }}">@csrf @method('PATCH')<button class="pbtn pbtn-secondary pbtn-sm" onclick="return confirm('{{ $akun->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">{{ $akun->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-slate-500 py-8">Tidak ada penilai yang sesuai filter.</td></tr>
            @endforelse
            </tbody></table>
        </div>
        @if($penilai->hasPages())<div class="p-4">{{ $penilai->links() }}</div>@endif
    </div>

    <div class="bg-white rounded-[11px] border border-[#C8D9E6] p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
        <h2 class="text-sm font-semibold text-[#2F4156] mb-3">Akun Penilai Tanpa Data Karyawan</h2>
        <form method="POST" action="{{ route('kpi.akun.tanpa-karyawan') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
            @csrf
            <div><label for="akun-name">Nama</label><input id="akun-name" type="text" name="name" required maxlength="100"></div>
            <div><label for="akun-username">Username</label><input id="akun-username" type="text" name="username" required maxlength="50"></div>
            <div class="flex items-end"><button type="submit" class="pbtn pbtn-primary">Buat Akun Penilai</button></div>
        </form>
        <div class="overflow-x-auto"><table class="hris-table w-full"><thead><tr><th>Nama</th><th>Username</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @forelse($tanpaKaryawan as $akun)
            <tr><td>{{ $akun->name }}</td><td>{{ $akun->username }}</td><td><span class="badge {{ $akun->is_active ? 'badge-success' : 'badge-danger' }}">{{ $akun->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td><div class="flex gap-2"><form method="POST" action="{{ route('kpi.akun.reset', $akun) }}" onsubmit="return confirm('Reset password akun ini menjadi waj123?')">@csrf<button class="pbtn pbtn-secondary pbtn-sm">Reset Password</button></form><form method="POST" action="{{ route('kpi.akun.toggle', $akun) }}">@csrf @method('PATCH')<button class="pbtn pbtn-secondary pbtn-sm" onclick="return confirm('{{ $akun->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">{{ $akun->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></div></td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-slate-500 py-6">Belum ada akun penilai tanpa data karyawan.</td></tr>
        @endforelse
        </tbody></table></div>
    </div>
</div>
@endsection
