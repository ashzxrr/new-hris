@php
    $nilaiSkala = is_array($skala['nilai'] ?? null) ? $skala['nilai'] : [];
    $rentangSkala = is_array($skala['rentang'] ?? null) ? $skala['rentang'] : [];
    $labelSkala = is_array($skala['label'] ?? null) ? $skala['label'] : [];

    $rentangUntukNilai = static function ($nilai) use ($rentangSkala): ?array {
        foreach ($rentangSkala as $rentang) {
            if (
                is_array($rentang)
                && isset($rentang['dari'], $rentang['sampai'])
                && (float) $nilai >= (float) $rentang['dari']
                && (float) $nilai <= (float) $rentang['sampai']
            ) {
                return $rentang;
            }
        }

        return null;
    };

    $rentangTerpilih = $nilaiTerpilih === null ? null : $rentangUntukNilai($nilaiTerpilih);
    $labelNilaiTerpilih = $rentangTerpilih['label'] ?? '';
@endphp

<div class="kpi-scale-layout" data-kpi-scale style="--score-count: {{ max(count($nilaiSkala), 1) }};">
    <div class="kpi-scale-options">
        @foreach($nilaiSkala as $nilai)
            @php
                $rentang = $rentangUntukNilai($nilai);
                $rentangLabel = $rentang['label'] ?? 'Nilai ' . $nilai;
                $tingkat = strtolower((string) ($rentang['tingkat'] ?? 'sedang'));
                $tingkat = in_array($tingkat, ['rendah', 'sedang', 'tinggi'], true) ? $tingkat : 'sedang';
                $warnaToken = match($tingkat) {
                    'rendah' => 'var(--c-danger)',
                    'tinggi' => 'var(--c-success)',
                    default => 'var(--c-warn)',
                };
                $posisiRentang = $rentang && (float) $rentang['sampai'] > (float) $rentang['dari']
                    ? ((float) $nilai - (float) $rentang['dari']) / ((float) $rentang['sampai'] - (float) $rentang['dari'])
                    : 0;
                $putih = match($tingkat) {
                    'rendah' => round(28 * $posisiRentang, 2),
                    'tinggi' => round(18 * (1 - $posisiRentang), 2),
                    default => round(38 + (20 * $posisiRentang), 2),
                };
                $warnaAngka = $tingkat === 'sedang' ? 'var(--c-navy)' : 'var(--c-white)';
                $labelTooltip = $labelSkala[(string) $nilai] ?? $rentangLabel;
                $radioId = 'kpi-scale-' . md5($namaField) . '-' . $loop->index;
            @endphp
            <input id="{{ $radioId }}" type="radio" class="kpi-scale-radio"
                name="{{ $namaField }}" value="{{ $nilai }}" data-kpi-radio
                aria-label="{{ $nilai }} · {{ $labelTooltip }}"
                data-kpi-range-label="{{ $rentangLabel }}"
                @checked(is_numeric($nilaiTerpilih) && (float) $nilaiTerpilih === (float) $nilai)
                @disabled($readOnly)>
            <label for="{{ $radioId }}" title="{{ $labelTooltip }}"
                data-score-level="{{ $tingkat }}"
                class="kpi-scale-option !mb-0 !block !normal-case !tracking-normal"
                style="--score-color: color-mix(in srgb, {{ $warnaToken }} {{ number_format(100 - $putih, 2, '.', '') }}%, var(--c-white)); --score-ink: {{ $warnaAngka }};">
                <span class="kpi-scale-box">
                    {{ $nilai }}
                    <svg class="kpi-scale-check" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                        <path d="m2 6 2.5 2.5L10 3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
            </label>
        @endforeach
    </div>

    <div class="kpi-scale-meta">
        @if($rentangSkala !== [])
            <div class="kpi-scale-ranges" aria-hidden="true">
                @foreach($rentangSkala as $rentang)
                    @php
                        $tingkatRentang = strtolower((string) ($rentang['tingkat'] ?? 'sedang'));
                        $warnaRentang = match($tingkatRentang) {
                            'rendah' => 'var(--c-danger)',
                            'tinggi' => 'var(--c-success)',
                            default => 'var(--c-warn)',
                        };
                        $jumlahRentang = max(1, (int) $rentang['sampai'] - (int) $rentang['dari'] + 1);
                    @endphp
                    <span class="kpi-scale-range" title="{{ $rentang['label'] ?? '' }}"
                        style="--range-count: {{ $jumlahRentang }}; --range-color: {{ $warnaRentang }};">
                        {{ $rentang['label'] ?? '' }}
                    </span>
                @endforeach
            </div>
        @endif
        <span class="kpi-scale-selected" data-kpi-selected-label aria-live="polite">
            @if($nilaiTerpilih !== null && $nilaiTerpilih !== '')
                {{ $nilaiTerpilih }} · {{ $labelNilaiTerpilih ?: 'Nilai terpilih' }}
            @else
                Belum dipilih
            @endif
        </span>
    </div>
</div>
