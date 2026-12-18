@extends('layouts.app')

@section('content')
<style>
    .kpi-scale-layout {
        display: block;
        width: min(100%, calc(var(--score-count) * 56px));
        max-width: 100%;
    }

    .kpi-scale-options {
        display: grid;
        width: 100%;
        max-width: 100%;
        align-items: center;
        grid-template-columns: repeat(var(--score-count), minmax(0, 1fr));
        gap: 4px;
    }

    .kpi-scale-option {
        width: 44px;
        max-width: 100%;
        justify-self: center;
    }

    .kpi-scale-radio {
        position: absolute;
        width: 1px;
        height: 1px;
        margin: -1px;
        padding: 0;
        overflow: hidden;
        opacity: 0;
        pointer-events: none;
        border: 0;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
    }

    .kpi-scale-box {
        position: relative;
        display: inline-flex;
        width: 100%;
        height: 36px;
        align-items: center;
        justify-content: center;
        border: 1px solid color-mix(in srgb, var(--score-color) 38%, var(--c-white));
        border-radius: 6px;
        background: color-mix(in srgb, var(--score-color) 14%, var(--c-white));
        color: var(--score-color);
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        line-height: 1;
        transition: background-color 150ms ease, border-color 150ms ease, box-shadow 150ms ease, transform 150ms ease;
    }

    .kpi-scale-radio:not(:disabled) + .kpi-scale-option:hover .kpi-scale-box {
        background: color-mix(in srgb, var(--score-color) 28%, var(--c-white));
    }

    .kpi-scale-radio:checked + .kpi-scale-option .kpi-scale-box {
        background-color: var(--score-color);
        border-color: var(--score-color);
        color: var(--score-ink);
        box-shadow: 0 0 0 2px var(--c-white), 0 0 0 3px var(--c-teal);
        transform: scale(1.06);
        z-index: 2;
    }

    .kpi-scale-radio:checked + .kpi-scale-option[data-score-level="sedang"] .kpi-scale-box {
        background-color: var(--c-warn-bg);
        border-color: var(--c-warn);
        color: var(--c-navy);
    }

    .kpi-scale-radio:focus-visible + .kpi-scale-option .kpi-scale-box {
        outline: 2px solid var(--c-navy);
        outline-offset: 3px;
        z-index: 3;
    }

    .kpi-scale-radio:disabled:not(:checked) + .kpi-scale-option .kpi-scale-box {
        opacity: .45;
    }

    .kpi-scale-check {
        position: absolute;
        top: 2px;
        right: 2px;
        width: 9px;
        height: 9px;
        opacity: 0;
    }

    .kpi-scale-radio:checked + .kpi-scale-option .kpi-scale-box .kpi-scale-check {
        opacity: 1;
    }

    .kpi-scale-ranges {
        display: flex;
        width: 100%;
        gap: 4px;
        margin-top: 3px;
    }

    .kpi-scale-range {
        display: flex;
        min-width: 0;
        height: 18px;
        flex: var(--range-count) 1 0%;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        border-radius: 3px;
        background: color-mix(in srgb, var(--range-color) 14%, var(--c-white));
        color: var(--range-color);
        font-size: 9px;
        line-height: 1;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .kpi-scale-meta {
        display: block;
        margin-top: 2px;
    }

    .kpi-scale-selected {
        display: block;
        color: var(--text-secondary);
        font-size: 10px;
        line-height: 1.2;
        margin-top: 3px;
        white-space: nowrap;
    }

    .kpi-note-summary {
        min-height: 32px;
    }

    .kpi-indicator-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    @media (max-width: 640px) {
        .kpi-scale-layout {
            width: 100%;
        }

        .kpi-scale-options {
            display: grid;
            width: 100%;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 4px;
        }

        .kpi-scale-option {
            width: 100%;
            max-width: 44px;
        }

        .kpi-scale-box {
            width: 100%;
            height: 44px;
        }

        .kpi-scale-ranges {
            display: none;
        }

        .kpi-scale-meta {
            margin-top: 0;
        }

        .kpi-scale-selected {
            white-space: normal;
        }

        .kpi-note-summary {
            min-height: 40px;
        }

        .kpi-indicator-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>
<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div>
            <h1 class="text-xl font-semibold text-[#2F4156]">Penilaian KPI</h1>
            <p class="text-xs text-[#567C8D] mt-1">{{ $periode->nama }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($assessment && (! $dapatKelola || $penilaiLangsung))
                <a href="{{ route('kpi.nilai.export', ['period' => $periode->id, 'karyawan' => $karyawan->id]) }}"
                    class="pbtn pbtn-primary pbtn-sm min-h-[44px]">
                    Export Excel
                </a>
            @endif
            <a href="{{ route('kpi.index', ['period' => $periode->id]) }}" class="pbtn pbtn-secondary pbtn-sm min-h-[44px]">
                Kembali ke daftar
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-xl border border-[#B7DDC8] bg-[#E0F2EA] p-4 text-sm text-[#1B7A4A]">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-xl border border-[#F2C6C6] bg-[#FEE2E2] p-4 text-sm text-[#B91C1C]">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-[11px] border border-[#C8D9E6] p-4 sm:p-5 mb-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Nama Karyawan</p>
                <p class="text-sm font-semibold text-[#2F4156] mt-0.5">{{ $karyawan->nama }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">NIP / PIN</p>
                <p class="text-sm text-[#2F4156] mt-0.5">{{ $karyawan->nip ?: ($karyawan->pin ?: '-') }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Jabatan</p>
                <p class="text-sm text-[#2F4156] mt-0.5">{{ $karyawan->job_title ?: '-' }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Bagian</p>
                <p class="text-sm text-[#2F4156] mt-0.5">{{ $karyawan->bagian ?: '-' }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Template KPI</p>
                <p class="text-sm text-[#2F4156] mt-0.5">{{ $template?->nama ?: 'Belum diatur' }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">Periode</p>
                <p class="text-sm text-[#2F4156] mt-0.5">
                    {{ $periode->tanggal_mulai?->format('d/m/Y') }} – {{ $periode->tanggal_selesai?->format('d/m/Y') }}
                </p>
            </div>
        </div>
    </div>

    @if($assessment?->status === 'returned')
        <div class="mb-4 rounded-xl border border-[#E8C98F] bg-[#FFF3DC] p-4 text-sm text-[#9A6200]">
            <p class="font-semibold">Penilaian dikembalikan untuk revisi.</p>
            <p class="mt-1 whitespace-pre-line">{{ $assessment->catatan_hrd ?: 'HRD belum menambahkan catatan.' }}</p>
        </div>
    @elseif($dapatKelola && ! $penilaiLangsung)
        <div class="mb-4 rounded-xl border border-[#C8D9E6] bg-[#EAF1F6] p-4 text-sm text-[#2F4156]">
            Mode lihat: akun admin dan HRD tidak dapat mengubah nilai penilaian.
        </div>
    @elseif($readOnly)
        <div class="mb-4 rounded-xl border border-[#C8D9E6] bg-[#EAF1F6] p-4 text-sm text-[#2F4156]">
            Penilaian sudah dikirim. Form ini hanya dapat dilihat.
        </div>
    @endif

    @if($template)
        @if($skorAkhir !== null)
            <div class="bg-white rounded-[11px] border border-[#C8D9E6] p-4 mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
                <div>
                    <p class="text-[11px] text-[#567C8D]">Skor akhir</p>
                    <p class="text-xl font-semibold text-[#2F4156]">{{ number_format((float) $skorAkhir, 2, ',', '.') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if($predikat)
                        <span class="badge-info">{{ $predikat }}</span>
                    @endif
                    @if($sementara)
                        <span class="badge-warning">Skor sementara</span>
                    @endif
                </div>
            </div>
        @elseif($assessment && $readOnly)
            <div class="mb-4 rounded-xl border border-[#C8D9E6] bg-white p-4 text-sm text-[#567C8D]">
                Skor akhir belum tersedia.
            </div>
        @endif

        <div class="bg-white rounded-[11px] border border-[#C8D9E6] p-4 mb-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-medium text-[#2F4156]">Progres pengisian</p>
                <p id="kpi-progress" class="text-sm font-semibold text-[#567C8D]">
                    {{ $jumlahTerisi }} dari {{ $jumlahIndikator }} indikator terisi
                </p>
            </div>
            <div class="mt-2 h-2 rounded-full bg-[#EAF1F6] overflow-hidden">
                <div id="kpi-progress-bar" class="h-full rounded-full bg-[#567C8D] transition-all"
                    style="width: {{ $jumlahIndikator > 0 ? round(($jumlahTerisi / $jumlahIndikator) * 100) : 0 }}%"></div>
            </div>
        </div>

        @if(! $readOnly)
            <form id="form-penilaian-kpi" method="POST"
                action="{{ route('kpi.nilai.simpan', ['period' => $periode->id, 'karyawan' => $karyawan->id]) }}">
                @csrf
        @endif

        @forelse($template->blocks as $block)
            <section class="bg-white rounded-[11px] border border-[#C8D9E6] overflow-hidden mb-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-[#EAF1F6] border-b border-[#C8D9E6] px-4 py-3">
                    <div>
                        <h2 class="text-sm font-semibold text-[#2F4156]">{{ $block->nama }}</h2>
                        <p class="text-[10px] text-[#567C8D] mt-0.5">{{ ucfirst($block->kategori) }}</p>
                    </div>
                    @if($block->bobot !== null)
                        <span class="badge-info">Bobot {{ rtrim(rtrim(number_format((float) $block->bobot, 2, ',', '.'), '0'), ',') }}%</span>
                    @endif
                </div>

                <div class="p-3 sm:p-4 space-y-4">
                    @forelse($block->groups as $group)
                        <div class="rounded-xl border border-[#EAF1F6] p-3 sm:p-4">
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 mb-3">
                                <div>
                                    <h3 class="text-[13px] font-semibold text-[#2F4156]">{{ $group->nama }}</h3>
                                    @if($group->deskripsi)
                                        <p class="text-xs leading-relaxed text-[#567C8D] mt-1">{{ $group->deskripsi }}</p>
                                    @endif
                                </div>
                                @if($group->bobot !== null)
                                    <span class="badge-info shrink-0">Bobot {{ rtrim(rtrim(number_format((float) $group->bobot, 2, ',', '.'), '0'), ',') }}%</span>
                                @endif
                            </div>

                            <div class="kpi-indicator-grid">
                            @forelse($group->indicators as $indicator)
                                @php
                                    $indicatorId = $indicator->getKey();
                                    $storedScore = $scores->get($indicatorId);
                                    $inputPath = 'scores.' . $indicatorId . '.nilai';
                                    $notePath = 'scores.' . $indicatorId . '.catatan';
                                    $selectedValue = old($inputPath, $storedScore?->nilai);
                                    $indicatorHasError = $errors->has($inputPath);
                                @endphp
                                <div id="indikator-{{ $indicatorId }}" data-kpi-indicator
                                    class="h-full rounded-lg border p-2.5 sm:p-3 {{ $indicatorHasError ? 'border-[#B91C1C] bg-[#FEE2E2]' : 'border-[#C8D9E6] bg-[#F9FBFD]' }}"
                                    @if($indicatorHasError) aria-invalid="true" @endif>
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-[12px] font-medium leading-snug text-[#2F4156] break-words">
                                            {{ $indicator->nama }}
                                        </p>
                                        @if($template->model === 'A' && $indicator->bobot !== null)
                                            <span class="badge-info shrink-0">Bobot {{ rtrim(rtrim(number_format((float) $indicator->bobot, 2, ',', '.'), '0'), ',') }}%</span>
                                        @endif
                                    </div>

                                    <div class="flex flex-col gap-1">
                                        @include('kpi.skala-input', [
                                            'skala' => $template->skala,
                                            'nilaiTerpilih' => $selectedValue,
                                            'namaField' => "scores[{$indicatorId}][nilai]",
                                            'readOnly' => $readOnly,
                                        ])

                                        <details class="self-end">
                                            <summary class="kpi-note-summary inline-flex items-center rounded-lg px-2 text-[10px] font-medium text-[#567C8D] hover:bg-[#EAF1F6] cursor-pointer">
                                                Catatan indikator
                                            </summary>
                                            <div class="mt-2">
                                                <textarea name="scores[{{ $indicatorId }}][catatan]" rows="2" maxlength="255"
                                                    placeholder="Catatan opsional (maksimal 255 karakter)"
                                                    @disabled($readOnly)
                                                    class="text-[12px]">{{ old($notePath, $storedScore?->catatan) }}</textarea>
                                                @error("scores.$indicatorId.catatan")
                                                    <p class="form-error">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </details>
                                    </div>

                                    @if($indicatorHasError)
                                        <p class="indicator-error mt-2 text-[11px] text-[#B91C1C]">{{ $errors->first($inputPath) }}</p>
                                    @endif
                                </div>
                            @empty
                                <p class="rounded-lg border border-dashed border-[#C8D9E6] p-3 text-xs text-[#8BAFC4]">
                                    Belum ada indikator pada grup ini.
                                </p>
                            @endforelse
                            </div>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-[#C8D9E6] p-3 text-xs text-[#8BAFC4]">
                            Belum ada grup pada blok ini.
                        </p>
                    @endforelse
                </div>
            </section>
        @empty
            <div class="bg-white rounded-[11px] border border-dashed border-[#C8D9E6] p-8 text-center text-sm text-[#8BAFC4]">
                Template ini belum memiliki blok penilaian.
            </div>
        @endforelse

        @if(! $readOnly)
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 mt-5 border-t border-[#C8D9E6] pt-4">
                <p class="text-[11px] text-[#8BAFC4]">Draft dapat dilanjutkan sebelum dikirim ke HRD.</p>
                <div class="flex flex-col sm:flex-row gap-2">
                    <button type="submit" class="pbtn pbtn-secondary min-h-[44px] justify-center">
                        Simpan Draft
                    </button>
                    <button type="submit" data-kpi-kirim
                        formaction="{{ route('kpi.nilai.kirim', ['period' => $periode->id, 'karyawan' => $karyawan->id]) }}"
                        class="pbtn pbtn-primary min-h-[44px] justify-center">
                        Kirim ke HRD
                    </button>
                </div>
            </div>
            </form>
        @endif
    @elseif($dapatKelola)
        <div class="rounded-[11px] border border-dashed border-[#C8D9E6] bg-white p-8 text-center text-sm text-[#8BAFC4]">
            Template KPI belum diatur atau tidak ditemukan, sehingga belum ada formulir untuk dilihat.
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    const kpiIndicators = Array.from(document.querySelectorAll('[data-kpi-indicator]'));
    const kpiProgress = document.getElementById('kpi-progress');
    const kpiProgressBar = document.getElementById('kpi-progress-bar');

    function updateKpiProgress() {
        const filled = kpiIndicators.filter(indicator => indicator.querySelector('[data-kpi-radio]:checked')).length;
        const total = kpiIndicators.length;

        if (kpiProgress) {
            kpiProgress.textContent = `${filled} dari ${total} indikator terisi`;
        }

        if (kpiProgressBar) {
            kpiProgressBar.style.width = `${total ? Math.round((filled / total) * 100) : 0}%`;
        }
    }

    document.querySelectorAll('[data-kpi-radio]').forEach(radio => {
        radio.addEventListener('change', () => {
            const indicator = radio.closest('[data-kpi-indicator]');
            indicator?.classList.remove('border-[#B91C1C]', 'bg-[#FEE2E2]');
            indicator?.classList.add('border-[#C8D9E6]', 'bg-[#F9FBFD]');
            indicator?.querySelector('.indicator-error')?.remove();
            indicator?.removeAttribute('aria-invalid');

            const selectedLabel = radio.closest('[data-kpi-scale]')?.querySelector('[data-kpi-selected-label]');
            if (selectedLabel) {
                selectedLabel.textContent = `${radio.value} · ${radio.dataset.kpiRangeLabel}`;
            }

            updateKpiProgress();
        });
    });

    updateKpiProgress();

    const formPenilaian = document.getElementById('form-penilaian-kpi');
    formPenilaian?.addEventListener('submit', event => {
        const submitter = event.submitter;
        if (!submitter?.matches('[data-kpi-kirim]')) {
            return;
        }

        event.preventDefault();
        if (submitter.dataset.processing === 'true') {
            return;
        }

        if (!confirm('Kirim penilaian ini ke HRD? Setelah dikirim, nilai tidak dapat diubah kecuali dikembalikan.')) {
            return;
        }

        submitter.dataset.processing = 'true';
        submitter.disabled = true;
        submitter.textContent = 'Mengirim...';
        formPenilaian.action = submitter.formAction;
        formPenilaian.submit();
    });
</script>
@endpush
