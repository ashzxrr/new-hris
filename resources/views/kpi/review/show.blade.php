@extends('layouts.app')

@section('content')
@include('kpi.review.skala-styles')

@php
    $statusLabel = ['draft' => 'Draft', 'submitted' => 'Dikirim', 'returned' => 'Dikembalikan', 'final' => 'Final'][$assessment->status] ?? ucfirst($assessment->status);
    $statusClass = match($assessment->status) {
        'final' => 'badge-success',
        'returned' => 'badge-danger',
        'draft' => 'badge-warning',
        default => 'badge-info',
    };
    $penilaiNama = $assessment->atasanUser?->nama ?: $assessment->atasanAuth?->name ?: '-';
@endphp

<div>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold text-[#2F4156]">Tinjau Penilaian KPI</h1>
            <p class="mt-1 text-xs text-[#567C8D]">{{ $assessment->period?->nama ?: '-' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('kpi.review.export', $assessment) }}" class="pbtn pbtn-primary min-h-[40px]">
                Export Excel
            </a>
            <a href="{{ route('kpi.review', ['period' => $assessment->period_id]) }}" class="pbtn pbtn-secondary min-h-[40px]">
                Kembali ke Review
            </a>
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

    <div class="mb-4 rounded-[11px] border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)] sm:p-5">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Nama Karyawan</p>
                <p class="mt-0.5 text-sm font-semibold text-[#2F4156]">{{ $karyawan?->nama ?: '-' }}</p>
                <p class="mt-0.5 text-[10px] text-[#8BAFC4]">NIP / PIN: {{ $karyawan?->nip ?: ($karyawan?->pin ?: '-') }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Jabatan / Bagian</p>
                <p class="mt-0.5 text-sm text-[#2F4156]">{{ $karyawan?->job_title ?: '-' }}</p>
                <p class="mt-0.5 text-[10px] text-[#8BAFC4]">{{ $karyawan?->bagian ?: '-' }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Penilai</p>
                <p class="mt-0.5 text-sm text-[#2F4156]">{{ $penilaiNama }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Template / Periode</p>
                <p class="mt-0.5 text-sm text-[#2F4156]">{{ $template->nama }}</p>
                <p class="mt-0.5 text-[10px] text-[#8BAFC4]">{{ $assessment->period?->nama ?: '-' }}</p>
            </div>
        </div>
    </div>

    <div class="mb-4 flex flex-col gap-3 rounded-[11px] border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)] sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] text-[#567C8D]">Skor akhir</p>
            <p class="text-xl font-semibold text-[#2F4156]">{{ $skorAkhir !== null ? number_format((float) $skorAkhir, 2, ',', '.') : 'Belum tersedia' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($predikat)
                <span class="badge-info">{{ $predikat }}</span>
            @endif
            <span class="{{ $statusClass }}">{{ $statusLabel }}</span>
            @if($assessment->status === 'submitted')
                <form method="POST" action="{{ route('kpi.review.finalize', $assessment) }}" data-finalisasi-form>
                    @csrf
                    <button type="submit" class="pbtn pbtn-primary min-h-[40px]">Finalisasi</button>
                </form>
                @if($canReturnForRevision)
                    <button type="button" class="pbtn pbtn-secondary min-h-[40px]" data-buka-modal-kembali>
                        Kembalikan untuk revisi
                    </button>
                @else
                    <div class="flex flex-col items-start gap-1">
                        <button type="button" class="pbtn pbtn-secondary min-h-[40px] opacity-50 cursor-not-allowed" disabled>
                            Kembalikan untuk revisi
                        </button>
                        <span class="text-[10px] text-[#8BAFC4]">Buka kembali periode untuk mengembalikan penilaian</span>
                    </div>
                @endif
            @endif
        </div>
    </div>

    <section class="mb-4 rounded-[11px] border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
        <h2 class="mb-3 text-sm font-semibold text-[#2F4156]">Ringkasan Skor per Blok</h2>
        @if($hasil['per_blok'] === [])
            <p class="text-xs text-[#8BAFC4]">Belum ada blok penilaian.</p>
        @else
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($hasil['per_blok'] as $blok)
                    <div class="rounded-lg border border-[#EAF1F6] bg-[#F9FBFD] p-3">
                        <p class="text-xs text-[#567C8D]">{{ $blok['nama'] }}</p>
                        <p class="mt-1 text-lg font-semibold text-[#2F4156]">
                            {{ $blok['skor'] !== null ? number_format((float) $blok['skor'], 2, ',', '.') : '-' }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if($assessment->status === 'returned' && $assessment->catatan_hrd)
        <div class="mb-4 rounded-xl border border-[#E8C98F] bg-[#FFF3DC] p-4 text-sm text-[#9A6200]">
            <p class="font-semibold">Catatan HRD</p>
            <p class="mt-1 whitespace-pre-line">{{ $assessment->catatan_hrd }}</p>
        </div>
    @endif

    @foreach($template->blocks as $block)
        <section class="mb-4 overflow-hidden rounded-[11px] border border-[#C8D9E6] bg-white shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <div class="flex flex-col gap-2 border-b border-[#C8D9E6] bg-[#EAF1F6] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#2F4156]">{{ $block->nama }}</h2>
                    <p class="mt-0.5 text-[10px] text-[#567C8D]">{{ ucfirst($block->kategori) }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if($block->bobot !== null)
                        <span class="badge-info">Bobot {{ rtrim(rtrim(number_format((float) $block->bobot, 2, ',', '.'), '0'), ',') }}%</span>
                    @endif
                    @php $skorBlok = $blokScores->get($block->getKey()); @endphp
                    @if($skorBlok && $skorBlok['skor'] !== null)
                        <span class="badge-info">Skor {{ number_format((float) $skorBlok['skor'], 2, ',', '.') }}</span>
                    @endif
                </div>
            </div>

            <div class="space-y-4 p-3 sm:p-4">
                @forelse($block->groups as $group)
                    <div class="rounded-xl border border-[#EAF1F6] p-3 sm:p-4">
                        <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h3 class="text-[13px] font-semibold text-[#2F4156]">{{ $group->nama }}</h3>
                                @if($group->deskripsi)
                                    <p class="mt-1 text-xs leading-relaxed text-[#567C8D]">{{ $group->deskripsi }}</p>
                                @endif
                            </div>
                            @if($group->bobot !== null)
                                <span class="badge-info shrink-0">Bobot {{ rtrim(rtrim(number_format((float) $group->bobot, 2, ',', '.'), '0'), ',') }}%</span>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                            @forelse($group->indicators as $indicator)
                                @php
                                    $score = $scores->get($indicator->getKey());
                                    $inputName = 'review_scores_' . $assessment->getKey() . '_' . $indicator->getKey();
                                @endphp
                                <div class="rounded-lg border border-[#C8D9E6] bg-[#F9FBFD] p-2.5 sm:p-3">
                                    <div class="mb-2 flex items-start justify-between gap-2">
                                        <p class="break-words text-[12px] font-medium leading-snug text-[#2F4156]">{{ $indicator->nama }}</p>
                                        @if($template->model === 'A' && $indicator->bobot !== null)
                                            <span class="badge-info shrink-0">Bobot {{ rtrim(rtrim(number_format((float) $indicator->bobot, 2, ',', '.'), '0'), ',') }}%</span>
                                        @endif
                                    </div>
                                    @include('kpi.skala-input', [
                                        'skala' => $template->skala,
                                        'nilaiTerpilih' => $score?->nilai,
                                        'namaField' => $inputName,
                                        'readOnly' => true,
                                    ])
                                    @if($score?->catatan)
                                        <p class="mt-2 whitespace-pre-line border-t border-[#EAF1F6] pt-2 text-[11px] text-[#567C8D]">
                                            <span class="font-semibold text-[#2F4156]">Catatan indikator:</span> {{ $score->catatan }}
                                        </p>
                                    @endif
                                </div>
                            @empty
                                <p class="rounded-lg border border-dashed border-[#C8D9E6] p-3 text-xs text-[#8BAFC4]">Belum ada indikator pada grup ini.</p>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-[#C8D9E6] p-3 text-xs text-[#8BAFC4]">Belum ada grup pada blok ini.</p>
                @endforelse
            </div>
        </section>
    @endforeach

    <section class="mt-4 rounded-[11px] border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
        <h2 class="mb-3 text-sm font-semibold text-[#2F4156]">Riwayat Penilaian</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Dikirim</p>
                <p class="mt-0.5 text-xs text-[#2F4156]">{{ $assessment->submitted_at?->format('d/m/Y H:i') ?: '-' }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Difinalkan</p>
                <p class="mt-0.5 text-xs text-[#2F4156]">
                    @if($assessment->finalized_at)
                        {{ $assessment->finalized_at->format('d/m/Y H:i') }} oleh {{ $assessment->finalizedBy?->name ?: '-' }}
                    @else
                        -
                    @endif
                </p>
            </div>
            @if($assessment->catatan_hrd)
                <div class="sm:col-span-2">
                    <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Catatan HRD</p>
                    <p class="mt-0.5 whitespace-pre-line text-xs text-[#2F4156]">{{ $assessment->catatan_hrd }}</p>
                </div>
            @endif
        </div>
    </section>
</div>

@if($assessment->status === 'submitted')
    <dialog id="modal-kembalikan" class="w-[calc(100%-2rem)] max-w-lg max-h-[calc(100%-2rem)] rounded-xl border border-[#C8D9E6] p-0 text-[#2F4156]">
        <form method="POST" action="{{ route('kpi.review.return', $assessment) }}" data-kembalikan-form>
            @csrf
            <div class="border-b border-[#C8D9E6] bg-[#EAF1F6] px-4 py-3">
                <h2 class="text-sm font-semibold text-[#2F4156]">Kembalikan untuk revisi</h2>
                <p class="mt-1 text-xs text-[#567C8D]">Tuliskan catatan yang perlu diperbaiki penilai.</p>
            </div>
            <div class="p-4">
                <label for="catatan-hrd">Catatan HRD <span class="text-[#B91C1C]">*</span></label>
                <textarea id="catatan-hrd" name="catatan_hrd" rows="4" minlength="10" maxlength="2000" required
                    placeholder="Jelaskan revisi yang diperlukan (minimal 10 karakter)">{{ old('catatan_hrd') }}</textarea>
                @error('catatan_hrd')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-[#C8D9E6] p-4 sm:flex-row sm:justify-end">
                <button type="button" class="pbtn pbtn-secondary min-h-[40px]" data-tutup-modal>Kembali</button>
                <button type="submit" class="pbtn pbtn-primary min-h-[40px]">Kirim Catatan</button>
            </div>
        </form>
    </dialog>
@endif
@endsection

@push('scripts')
<script>
    const modalKembalikan = document.getElementById('modal-kembalikan');
    const tombolBukaModalKembali = document.querySelector('[data-buka-modal-kembali]');

    tombolBukaModalKembali?.addEventListener('click', () => modalKembalikan?.showModal());
    document.querySelector('[data-tutup-modal]')?.addEventListener('click', () => modalKembalikan?.close());

    @if($errors->has('catatan_hrd'))
        modalKembalikan?.showModal();
    @endif

    document.querySelector('[data-finalisasi-form]')?.addEventListener('submit', event => {
        const form = event.currentTarget;
        if (form.dataset.processing === 'true') {
            event.preventDefault();
            return;
        }

        if (!confirm('Finalisasi penilaian ini? Status final tidak dapat diubah dari halaman Review.')) {
            event.preventDefault();
            return;
        }

        form.dataset.processing = 'true';
        const button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.textContent = 'Memproses...';
        }
    });

    document.querySelector('[data-kembalikan-form]')?.addEventListener('submit', event => {
        const form = event.currentTarget;
        if (form.dataset.processing === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.processing = 'true';
        const button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.textContent = 'Mengirim...';
        }
    });
</script>
@endpush
