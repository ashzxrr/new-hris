@extends('layouts.app')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div>
            <h1 class="text-xl font-semibold text-[#2F4156]">Review KPI</h1>
            <p class="text-xs text-[#567C8D] mt-1">Tinjau penilaian yang dikirim dan pantau tindak lanjut HRD.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($periode)
                <a href="{{ route('kpi.review.exportRekap', [
                    'period' => $periode->id,
                    'status' => $filters['status'] ?? 'submitted',
                    'bagian' => $filters['bagian'] ?? '',
                    'penilai' => $filters['penilai'] ?? '',
                    'q' => $filters['q'] ?? '',
                ]) }}" class="pbtn pbtn-primary">Export Rekap</a>
            @endif
            <a href="{{ route('kpi.index') }}" class="pbtn pbtn-secondary">Daftar Penilaian</a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-xl border border-[#B7DDC8] bg-[#E0F2EA] p-3 text-sm text-[#1B7A4A]">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-xl border border-[#F2C6C6] bg-[#FEE2E2] p-3 text-sm text-[#B91C1C]">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-xl border border-[#F2C6C6] bg-[#FEE2E2] p-3 text-sm text-[#B91C1C]">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($periodes->isEmpty())
        <div class="rounded-[11px] border border-dashed border-[#C8D9E6] bg-white p-8 text-center text-sm text-[#8BAFC4]">
            Belum ada periode KPI.
        </div>
    @else
        <form method="GET" action="{{ route('kpi.review') }}"
            class="mb-5 rounded-[11px] border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5 items-end">
                <div>
                    <label for="review-period">Periode</label>
                    <select id="review-period" name="period">
                        @foreach($periodes as $item)
                            <option value="{{ $item->id }}" @selected($periode?->id === $item->id)>
                                {{ $item->nama }}{{ $item->status === 'open' ? ' · Terbuka' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="review-status">Status</label>
                    <select id="review-status" name="status">
                        @foreach(['submitted' => 'Dikirim', 'returned' => 'Dikembalikan', 'final' => 'Final', 'draft' => 'Draft', 'all' => 'Semua Status'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? 'submitted') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="review-bagian">Bagian</label>
                    <select id="review-bagian" name="bagian">
                        <option value="">Semua Bagian</option>
                        @foreach($bagianList as $bagian)
                            <option value="{{ $bagian }}" @selected(($filters['bagian'] ?? '') === $bagian)>{{ $bagian }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="review-penilai">Penilai</label>
                    <select id="review-penilai" name="penilai">
                        <option value="">Semua Penilai</option>
                        @foreach($penilaiList as $penilai)
                            <option value="{{ $penilai['value'] }}" @selected(($filters['penilai'] ?? '') === $penilai['value'])>{{ $penilai['label'] ?: 'Nama tidak tersedia' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="review-q">Cari nama / NIP</label>
                    <input id="review-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama, NIP, atau PIN">
                </div>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button type="submit" class="pbtn pbtn-primary pbtn-sm min-h-[40px]">Terapkan</button>
                <a href="{{ route('kpi.review', ['period' => $periode?->id]) }}" class="pbtn pbtn-secondary pbtn-sm min-h-[40px]">Reset Filter</a>
            </div>
        </form>

        <div class="mb-5 grid grid-cols-2 gap-3 xl:grid-cols-4">
            @foreach([
                ['label' => 'Dikirim menunggu review', 'value' => $ringkasan['submitted'], 'class' => 'text-[#2F4156]'],
                ['label' => 'Dikembalikan', 'value' => $ringkasan['returned'], 'class' => 'text-[#9A6200]'],
                ['label' => 'Final', 'value' => $ringkasan['final'], 'class' => 'text-[#1B7A4A]'],
                ['label' => 'Belum dinilai', 'value' => $ringkasan['belum'], 'class' => 'text-[#567C8D]'],
            ] as $card)
                <div class="rounded-[11px] border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
                    <p class="mb-1 text-[11px] text-[#567C8D]">{{ $card['label'] }}</p>
                    <p class="text-[22px] font-medium {{ $card['class'] }}">{{ $card['value'] }}</p>
                </div>
            @endforeach
        </div>

        @if(! $periode)
            <div class="rounded-[11px] border border-dashed border-[#C8D9E6] bg-white p-8 text-center text-sm text-[#8BAFC4]">
                Tidak ada periode KPI untuk ditampilkan.
            </div>
        @elseif($assessments->isEmpty())
            <div class="rounded-[11px] border border-dashed border-[#C8D9E6] bg-white p-8 text-center text-sm text-[#8BAFC4]">
                Tidak ada penilaian yang sesuai dengan filter.
            </div>
        @else
            <div class="overflow-hidden rounded-[11px] border border-[#C8D9E6] bg-white shadow-[0_1px_4px_rgba(47,65,86,.06)]">
                <div class="overflow-x-auto">
                    <table class="hris-table w-full min-w-[1150px]">
                        <thead>
                            <tr>
                                <th>Karyawan</th>
                                <th>Jabatan / Bagian</th>
                                <th>Template</th>
                                <th>Penilai</th>
                                <th>Tanggal Kirim</th>
                                <th>Skor</th>
                                <th>Predikat</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assessments as $item)
                                @php
                                    $statusLabel = ['draft' => 'Draft', 'submitted' => 'Dikirim', 'returned' => 'Dikembalikan', 'final' => 'Final'][$item->status] ?? ucfirst($item->status);
                                    $statusClass = match($item->status) {
                                        'final' => 'badge-success',
                                        'returned' => 'badge-danger',
                                        'draft' => 'badge-warning',
                                        default => 'badge-info',
                                    };
                                    $penilaiNama = $item->atasanUser?->nama ?: $item->atasanAuth?->name ?: '-';
                                @endphp
                                <tr>
                                    <td>
                                        <p class="font-medium text-[#2F4156]">{{ $item->karyawan?->nama ?: '-' }}</p>
                                        <p class="mt-0.5 text-[10px] text-[#8BAFC4]">NIP / PIN: {{ $item->karyawan?->nip ?: ($item->karyawan?->pin ?: '-') }}</p>
                                    </td>
                                    <td>
                                        <p>{{ $item->karyawan?->job_title ?: '-' }}</p>
                                        <p class="mt-0.5 text-[10px] text-[#8BAFC4]">{{ $item->karyawan?->bagian ?: '-' }}</p>
                                    </td>
                                    <td>{{ $item->template?->nama ?: '-' }}</td>
                                    <td>{{ $penilaiNama }}</td>
                                    <td>{{ $item->submitted_at?->format('d/m/Y H:i') ?: '-' }}</td>
                                    <td>{{ $item->skor_akhir !== null ? number_format((float) $item->skor_akhir, 2, ',', '.') : '-' }}</td>
                                    <td>{{ $item->predikat ?: '-' }}</td>
                                    <td><span class="{{ $statusClass }}">{{ $statusLabel }}</span></td>
                                    <td>
                                        <a href="{{ route('kpi.review.show', $item) }}" class="pbtn pbtn-secondary !h-[32px] !min-h-0 !rounded-[6px] !px-3 !text-[11px]">
                                            Tinjau
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if($assessments->total() > 0)
                <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-[#8BAFC4]">
                        Menampilkan {{ $assessments->firstItem() }}–{{ $assessments->lastItem() }} dari {{ $assessments->total() }} penilaian
                    </p>
                    @if($assessments->hasPages())
                        <nav class="pagination" aria-label="Navigasi halaman">
                            @if($assessments->previousPageUrl())
                                <a href="{{ $assessments->previousPageUrl() }}" class="pagination-btn">Sebelumnya</a>
                            @else
                                <span class="pagination-btn opacity-50 cursor-not-allowed">Sebelumnya</span>
                            @endif
                            <span class="px-2 text-[12px] text-[#567C8D]">Halaman {{ $assessments->currentPage() }} dari {{ $assessments->lastPage() }}</span>
                            @if($assessments->nextPageUrl())
                                <a href="{{ $assessments->nextPageUrl() }}" class="pagination-btn">Selanjutnya</a>
                            @else
                                <span class="pagination-btn opacity-50 cursor-not-allowed">Selanjutnya</span>
                            @endif
                        </nav>
                    @endif
                </div>
            @endif
        @endif
    @endif
</div>
@endsection
