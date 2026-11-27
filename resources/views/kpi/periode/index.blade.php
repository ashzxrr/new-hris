@extends('layouts.app')

@section('content')
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div>
            <h1 class="text-xl font-semibold text-[#2F4156]">Periode KPI</h1>
            <p class="text-xs text-[#567C8D] mt-1">Atur jadwal penilaian kinerja karyawan.</p>
        </div>
        <a href="{{ route('kpi.periode.create') }}" class="pbtn pbtn-primary">
            <span class="pbtn-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            </span>
            <span>Tambah Periode</span>
        </a>
    </div>

    @if($periodes->isEmpty())
        <div class="rounded-[11px] border border-dashed border-[#C8D9E6] bg-white p-8 text-center text-sm text-[#8BAFC4]">
            Belum ada periode KPI.
        </div>
    @else
        <div class="bg-white rounded-[11px] border border-[#C8D9E6] overflow-hidden shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <div class="overflow-x-auto">
                <table class="hris-table w-full min-w-[760px]">
                    <thead>
                        <tr>
                            <th>Nama Periode</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Selesai</th>
                            <th>Status</th>
                            <th>Penilaian</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($periodes as $periode)
                            @php
                                $statusLabel = ['draft' => 'Draft', 'open' => 'Terbuka', 'closed' => 'Ditutup'][$periode->status] ?? $periode->status;
                                $statusClass = match($periode->status) {
                                    'open' => 'badge-success',
                                    'closed' => 'badge-info',
                                    default => 'badge-warning',
                                };
                            @endphp
                            <tr>
                                <td class="font-medium">{{ $periode->nama }}</td>
                                <td>{{ $periode->tanggal_mulai?->format('d/m/Y') }}</td>
                                <td>{{ $periode->tanggal_selesai?->format('d/m/Y') }}</td>
                                <td><span class="{{ $statusClass }}">{{ $statusLabel }}</span></td>
                                <td>{{ $periode->assessments_count }}</td>
                                <td>
                                    <div class="flex items-center gap-1">
                                        <a href="{{ route('kpi.periode.edit', $periode) }}" class="row-icon-btn">Ubah</a>
                                        <form method="POST" action="{{ route('kpi.periode.toggle', $periode) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="row-icon-btn {{ $periode->status === 'open' ? 'danger' : 'success' }}">
                                                {{ $periode->status === 'open' ? 'Tutup' : 'Buka' }}
                                            </button>
                                        </form>
                                        @if($periode->assessments_count === 0)
                                            <form method="POST" action="{{ route('kpi.periode.destroy', $periode) }}" onsubmit="return confirm('Hapus periode ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="row-icon-btn danger">Hapus</button>
                                            </form>
                                        @else
                                            <span class="inline-flex" title="Periode yang sudah memiliki penilaian tidak dapat dihapus.">
                                                <button type="button" class="row-icon-btn danger opacity-50 cursor-not-allowed" disabled>Hapus</button>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($periodes->hasPages())
            <div class="flex items-center justify-between gap-3 mt-4">
                <p class="text-xs text-[#8BAFC4]">Halaman {{ $periodes->currentPage() }} dari {{ $periodes->lastPage() }}</p>
                <nav class="pagination" aria-label="Navigasi halaman">
                    @if($periodes->previousPageUrl())
                        <a href="{{ $periodes->previousPageUrl() }}" class="pagination-btn">Sebelumnya</a>
                    @else
                        <span class="pagination-btn opacity-50 cursor-not-allowed">Sebelumnya</span>
                    @endif
                    @if($periodes->nextPageUrl())
                        <a href="{{ $periodes->nextPageUrl() }}" class="pagination-btn">Selanjutnya</a>
                    @else
                        <span class="pagination-btn opacity-50 cursor-not-allowed">Selanjutnya</span>
                    @endif
                </nav>
            </div>
        @endif
    @endif
</div>
@endsection
