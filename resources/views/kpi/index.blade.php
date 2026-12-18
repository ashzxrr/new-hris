@extends('layouts.app')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div>
            <h1 class="text-xl font-semibold text-[#2F4156]">Penilaian KPI</h1>
            <p class="text-xs text-[#567C8D] mt-1">Pantau dan kelola penilaian kinerja karyawan.</p>
        </div>
        @if($dapatKelola)
            <a href="{{ route('kpi.periode.index') }}" class="pbtn pbtn-secondary">
                <span>Kelola Periode</span>
            </a>
        @endif
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($periodes->isEmpty())
        <div class="bg-white rounded-[11px] border border-[#C8D9E6] p-8 text-center shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <p class="text-sm font-medium text-[#2F4156]">Belum ada periode KPI.</p>
            <p class="text-xs text-[#567C8D] mt-1">Periode penilaian belum tersedia.</p>
            @if($dapatKelola)
                <a href="{{ route('kpi.periode.create') }}" class="inline-flex mt-4 pbtn pbtn-primary">Tambah Periode</a>
            @endif
        </div>
    @else
        <form method="GET" action="{{ route('kpi.index') }}" class="bg-white rounded-[11px] border border-[#C8D9E6] p-4 mb-5 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3 items-end">
                <div>
                    <label for="filter-period">Periode</label>
                    <select id="filter-period" name="period">
                        @foreach($periodes as $item)
                            <option value="{{ $item->id }}" @selected($periode?->id === $item->id)>
                                {{ $item->nama }}{{ $item->status === 'open' ? ' · Terbuka' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-q">Cari nama atau NIP</label>
                    <input id="filter-q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama, NIP, atau PIN">
                </div>
                <div>
                    <label for="filter-bagian">Bagian</label>
                    <select id="filter-bagian" name="bagian">
                        <option value="">Semua Bagian</option>
                        @foreach($bagianList as $bagian)
                            <option value="{{ $bagian }}" @selected(($filters['bagian'] ?? '') === $bagian)>{{ $bagian }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-status">Status</label>
                    <select id="filter-status" name="status">
                        <option value="">Semua Status</option>
                        @foreach(['belum' => 'Belum dinilai', 'draft' => 'Draft', 'submitted' => 'Dikirim', 'returned' => 'Dikembalikan', 'final' => 'Final'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="pbtn pbtn-primary pbtn-sm">Terapkan</button>
                </div>
            </div>
            @if($dapatKelola)
                <label class="mt-3 inline-flex items-center gap-2 text-[12px] normal-case tracking-normal">
                    <input type="checkbox" name="semua" value="1" class="accent-[#567C8D]" @checked($semuaKaryawan) onchange="this.form.submit()">
                    <span>Lihat semua karyawan aktif</span>
                </label>
            @endif
        </form>

        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-3 mb-5">
            @foreach([
                ['label' => $semuaKaryawan ? 'Total Karyawan' : 'Total Bawahan', 'value' => $ringkasan['total']],
                ['label' => 'Belum Dinilai', 'value' => $ringkasan['belum']],
                ['label' => 'Draft', 'value' => $ringkasan['draft']],
                ['label' => 'Dikirim', 'value' => $ringkasan['submitted']],
                ['label' => 'Final', 'value' => $ringkasan['final']],
            ] as $card)
                <div class="bg-white rounded-[11px] border border-[#C8D9E6] p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
                    <p class="text-[11px] text-[#567C8D] mb-1">{{ $card['label'] }}</p>
                    <p class="text-[22px] font-medium text-[#2F4156]">{{ $card['value'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="bg-white rounded-[11px] border border-[#C8D9E6] overflow-hidden shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <div class="overflow-x-auto">
                <table class="hris-table w-full min-w-[1050px]">
                    <thead>
                        <tr>
                            <th>Nama Karyawan</th>
                            <th>NIP / PIN</th>
                            <th>Jabatan</th>
                            <th>Bagian</th>
                            <th>Template KPI</th>
                            @if($semuaKaryawan)
                                <th>Penilai</th>
                            @endif
                            <th>Status</th>
                            <th>Skor</th>
                            <th>Predikat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employees as $employee)
                            @php
                                $statusKey = $employee->assessment_id ? ($employee->status_assessment ?? 'draft') : 'belum';
                                $statusLabel = [
                                    'belum' => 'Belum dinilai',
                                    'draft' => 'Draft',
                                    'submitted' => 'Dikirim',
                                    'returned' => 'Dikembalikan',
                                    'final' => 'Final',
                                ][$statusKey] ?? ucfirst($statusKey);
                                $statusClass = match($statusKey) {
                                    'final' => 'badge-success',
                                    'returned' => 'badge-danger',
                                    'draft' => 'badge-warning',
                                    'submitted' => 'badge-info',
                                    default => 'inline-flex px-2 py-0.5 rounded-full bg-[#F8FAFC] text-[#567C8D] text-[10px] font-medium',
                                };
                                $penilaiLangsung = $bisaMenilaiBawahan
                                    && (($akunKaryawanId !== null && (int) $employee->atasan_id === (int) $akunKaryawanId)
                                        || (int) $employee->atasan_auth_id === (int) $akunId);
                                $readOnly = ($dapatKelola && ! $penilaiLangsung)
                                    || in_array($statusKey, ['submitted', 'final'], true);
                                $aksi = $readOnly ? 'Lihat' : match($statusKey) {
                                    'draft' => 'Lanjutkan',
                                    'returned' => 'Revisi',
                                    'submitted', 'final' => 'Lihat',
                                    default => 'Nilai',
                                };
                                $alasanNonaktif = $readOnly
                                    ? null
                                    : (! $employee->template_nama
                                        ? 'Template KPI belum diatur.'
                                        : ($periode->status !== 'open' ? 'Periode belum terbuka.' : null));
                            @endphp
                            <tr>
                                <td class="font-medium">{{ $employee->nama }}</td>
                                <td>{{ $employee->nip ?: ($employee->pin ?: '-') }}</td>
                                <td>{{ $employee->job_title ?: '-' }}</td>
                                <td>{{ $employee->bagian ?: '-' }}</td>
                                <td>
                                    @if($employee->template_nama)
                                        {{ $employee->template_nama }}
                                    @else
                                        <span class="badge-warning">Belum diatur</span>
                                    @endif
                                </td>
                                @if($semuaKaryawan)
                                    <td>{{ $employee->atasan_nama ?: '-' }}</td>
                                @endif
                                <td>
                                    <span class="{{ $statusClass }}">{{ $statusLabel }}</span>
                                    @if($statusKey === 'returned' && $employee->catatan_hrd)
                                        <p class="mt-1 max-w-[220px] text-[10px] leading-snug text-[#9A6200]"
                                            title="{{ $employee->catatan_hrd }}">
                                            {{ \Illuminate\Support\Str::limit($employee->catatan_hrd, 70) }}
                                        </p>
                                    @endif
                                </td>
                                <td>{{ $employee->skor_akhir !== null ? number_format((float) $employee->skor_akhir, 2, ',', '.') : '-' }}</td>
                                <td>{{ $employee->predikat ?: '-' }}</td>
                                <td>
                                    @if($alasanNonaktif)
                                        <span class="inline-flex" title="{{ $alasanNonaktif }}">
                                            <button type="button" class="pbtn pbtn-secondary !h-[30px] !min-h-0 !rounded-[6px] !px-3 !text-[11px]" disabled>{{ $aksi }}</button>
                                        </span>
                                    @else
                                        <a href="{{ route('kpi.nilai', ['period' => $periode->id, 'karyawan' => $employee->id]) }}"
                                            class="pbtn pbtn-secondary !h-[30px] !min-h-0 !rounded-[6px] !px-3 !text-[11px]">
                                            {{ $aksi }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $semuaKaryawan ? 10 : 9 }}" class="px-4 py-8 text-center text-sm text-[#8BAFC4]">
                                    Tidak ada karyawan yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($employees->total() > 0)
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-4">
                <p class="text-xs text-[#8BAFC4]">
                    Menampilkan {{ $employees->firstItem() }}–{{ $employees->lastItem() }} dari {{ $employees->total() }} karyawan
                </p>
                @if($employees->hasPages())
                    <nav class="pagination" aria-label="Navigasi halaman">
                        @if($employees->previousPageUrl())
                            <a href="{{ $employees->previousPageUrl() }}" class="pagination-btn">Sebelumnya</a>
                        @else
                            <span class="pagination-btn opacity-50 cursor-not-allowed">Sebelumnya</span>
                        @endif
                        <span class="px-2 text-[12px] text-[#567C8D]">Halaman {{ $employees->currentPage() }} dari {{ $employees->lastPage() }}</span>
                        @if($employees->nextPageUrl())
                            <a href="{{ $employees->nextPageUrl() }}" class="pagination-btn">Selanjutnya</a>
                        @else
                            <span class="pagination-btn opacity-50 cursor-not-allowed">Selanjutnya</span>
                        @endif
                    </nav>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
