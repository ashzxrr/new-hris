@extends('layouts.app')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-[#2F4156]">Karyawan Baru</h1>
            <p class="mt-1 text-sm text-[#567C8D]">Analisis cohort karyawan berdasarkan tanggal masuk dan lama bertahan.</p>
            <nav class="mt-4 flex flex-wrap gap-2" aria-label="Navigasi Turnover">
                <a href="{{ route('turnover.index') }}" class="rounded-lg border border-[#C8D9E6] bg-white px-3 py-2 text-xs font-medium text-[#567C8D] transition hover:bg-[#F8FAFC]">Turnover</a>
                <a href="{{ route('turnover.new-employees') }}" aria-current="page" class="rounded-lg bg-[#2F4156] px-3 py-2 text-xs font-medium text-white">Karyawan Baru</a>
            </nav>
        </div>
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('turnover.new-employees') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
        <div class="flex flex-col gap-1">
            <label for="groupBy" class="text-xs font-medium text-[#567C8D]">Kelompok cohort</label>
            <select id="groupBy" name="group_by" class="rounded-lg border border-[#C8D9E6] bg-white px-3 py-2 text-sm text-[#2F4156] focus:border-[#567C8D] focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30">
                <option value="day" @selected($groupBy === 'day')>Hari</option>
                <option value="week" @selected($groupBy === 'week')>Minggu</option>
                <option value="month" @selected($groupBy === 'month')>Bulan</option>
            </select>
        </div>
        <div class="flex flex-col gap-1">
            <label for="from" class="text-xs font-medium text-[#567C8D]">Tanggal masuk dari</label>
            <input id="from" name="from" type="date" value="{{ $from }}" max="{{ now()->toDateString() }}" class="rounded-lg border border-[#C8D9E6] bg-white px-3 py-2 text-sm text-[#2F4156] focus:border-[#567C8D] focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30">
        </div>
        <div class="flex flex-col gap-1">
            <label for="to" class="text-xs font-medium text-[#567C8D]">Tanggal masuk sampai</label>
            <input id="to" name="to" type="date" value="{{ $to }}" max="{{ now()->toDateString() }}" class="rounded-lg border border-[#C8D9E6] bg-white px-3 py-2 text-sm text-[#2F4156] focus:border-[#567C8D] focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30">
        </div>
        <button type="submit" class="pbtn pbtn-primary">Tampilkan</button>
        <a href="{{ route('turnover.new-employees') }}" class="pbtn pbtn-secondary">Reset</a>
    </form>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <p class="text-xs font-medium text-[#567C8D]">Karyawan baru aktif</p>
            <p class="mt-2 text-2xl font-semibold text-[#2F4156]">{{ number_format($summary['active_new']) }}</p>
            <p class="mt-1 text-xs text-[#8BAFC4]">Masa kerja kurang dari 3 bulan</p>
        </div>
        <div class="rounded-xl border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <p class="text-xs font-medium text-[#567C8D]">Resign karyawan baru bulan ini</p>
            <p class="mt-2 text-2xl font-semibold text-[#B91C1C]">{{ number_format($summary['early_resign_this_month']) }}</p>
            <p class="mt-1 text-xs text-[#8BAFC4]">Keluar sebelum 3 bulan masa kerja</p>
        </div>
        <div class="rounded-xl border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <p class="text-xs font-medium text-[#567C8D]">Rata-rata retention H+7</p>
            <p class="mt-2 text-2xl font-semibold text-[#2F4156]">{{ $summary['retention_h7'] === null ? '-' : number_format($summary['retention_h7'], 1).'%' }}</p>
            <p class="mt-1 text-xs text-[#8BAFC4]">Dari cohort yang sudah matang</p>
        </div>
        <div class="rounded-xl border border-[#C8D9E6] bg-white p-4 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <p class="text-xs font-medium text-[#567C8D]">Rata-rata retention H+30</p>
            <p class="mt-2 text-2xl font-semibold text-[#2F4156]">{{ $summary['retention_h30'] === null ? '-' : number_format($summary['retention_h30'], 1).'%' }}</p>
            <p class="mt-1 text-xs text-[#8BAFC4]">Dari cohort yang sudah matang</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <section class="rounded-xl border border-[#C8D9E6] bg-white p-5 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <div>
                <h2 class="text-sm font-semibold text-[#2F4156]">Kurva retensi rata-rata</h2>
                <p class="mt-1 text-xs text-[#8BAFC4]">Cohort yang belum melewati hari pengukuran tidak disertakan.</p>
            </div>
            <div class="relative mt-4 h-64">
                <canvas id="newEmployeeRetentionChart"
                    data-retention="{{ json_encode($retention_curve) }}"
                    role="img"
                    aria-label="Grafik rata-rata retensi karyawan baru berdasarkan masa kerja"></canvas>
            </div>
        </section>

        <section class="rounded-xl border border-[#C8D9E6] bg-white p-5 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <div>
                <h2 class="text-sm font-semibold text-[#2F4156]">Resign karyawan baru vs total resign</h2>
                <p class="mt-1 text-xs text-[#8BAFC4]">Bulanan hingga hari ini; karyawan baru berarti keluar sebelum 3 bulan.</p>
            </div>
            <div class="relative mt-4 h-64">
                <canvas id="newEmployeeResignChart"
                    data-months="{{ json_encode($monthly_resign_trend) }}"
                    role="img"
                    aria-label="Grafik resign karyawan baru dibanding seluruh resign per bulan"></canvas>
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-xl border border-[#C8D9E6] bg-white shadow-[0_1px_4px_rgba(47,65,86,.06)]">
        <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#EAF1F6] px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-[#2F4156]">Retention per cohort</h2>
                <p class="mt-1 text-xs text-[#8BAFC4]">Periode cohort mengikuti akhir kelompok hari/minggu/bulan; retention dihitung dari tanggal resign.</p>
            </div>
            <span class="text-xs text-[#8BAFC4]">Flag early attrition: retention H+1 atau H+7 di bawah {{ number_format($threshold) }}%</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-left text-sm">
                <thead class="bg-[#F8FAFC] text-[11px] font-medium uppercase tracking-wide text-[#8BAFC4]">
                    <tr>
                        <th class="px-4 py-3">Tanggal masuk</th>
                        <th class="px-4 py-3 text-right">Masuk</th>
                        <th class="px-4 py-3 text-right">Bertahan</th>
                        <th class="px-4 py-3 text-right">Keluar</th>
                        @foreach($retentionDays as $day)
                            <th class="px-3 py-3 text-center">H+{{ $day }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EAF1F6]">
                    @forelse($cohorts as $cohort)
                        <tr class="text-[#2F4156] {{ $cohort['early_attrition'] ? 'bg-red-50/70' : '' }}">
                            <td class="whitespace-nowrap px-4 py-3 font-medium">
                                {{ $cohort['cohort_label'] }}
                                @if($cohort['early_attrition'])
                                    <span class="ml-1 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold text-red-700">Early attrition</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">{{ number_format($cohort['joined']) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($cohort['active']) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($cohort['exited']) }}</td>
                            @foreach($retentionDays as $day)
                                @php($retention = $cohort['retention'][$day])
                                <td class="px-3 py-3 text-center">
                                    <span @class([
                                        'inline-flex min-w-14 justify-center rounded px-2 py-1 text-xs font-semibold',
                                        'bg-[#F9FBFD] text-slate-400' => $retention === null,
                                        'bg-[#E0F2EA] text-[#1B7A4A]' => $retention !== null && $retention >= $threshold,
                                        'bg-[#FEE2E2] text-[#B91C1C]' => $retention !== null && $retention < $threshold,
                                    ])>{{ $retention === null ? '-' : number_format($retention, 1).'%' }}</span>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-5 py-10 text-center text-sm text-[#8BAFC4]">Tidak ada data tanggal masuk pada rentang yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="rounded-xl border border-[#C8D9E6] bg-white p-5 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <h2 class="text-sm font-semibold text-[#2F4156]">Resign baru per bagian / TL</h2>
            @if(count($section_tl_breakdown) === 0)
                <p class="mt-4 rounded-lg bg-[#F9FBFD] p-4 text-center text-xs text-[#8BAFC4]">Belum ada data.</p>
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-[10px] uppercase tracking-wide text-[#8BAFC4]">
                            <tr><th class="py-2 pr-2">Bagian</th><th class="py-2 pr-2">TL</th><th class="py-2 text-right">Jumlah</th></tr>
                        </thead>
                        <tbody class="divide-y divide-[#EAF1F6]">
                            @foreach($section_tl_breakdown as $row)
                                <tr><td class="py-2 pr-2 text-[#567C8D]">{{ $row['bagian'] }}</td><td class="py-2 pr-2 text-[#567C8D]">{{ $row['tl'] }}</td><td class="py-2 text-right font-semibold text-[#2F4156]">{{ number_format($row['total']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="rounded-xl border border-[#C8D9E6] bg-white p-5 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <h2 class="text-sm font-semibold text-[#2F4156]">Resign baru per alasan</h2>
            @if(count($reason_breakdown) === 0)
                <p class="mt-4 rounded-lg bg-[#F9FBFD] p-4 text-center text-xs text-[#8BAFC4]">Belum ada data.</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach($reason_breakdown as $row)
                        <li class="flex items-start justify-between gap-3 text-sm">
                            <span class="text-[#567C8D]">{{ $row['reason'] }}</span>
                            <span class="shrink-0 font-semibold text-[#2F4156]">{{ number_format($row['total']) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-xl border border-[#C8D9E6] bg-white p-5 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
            <h2 class="text-sm font-semibold text-[#2F4156]">Lama bertahan sebelum resign</h2>
            @php($maxTenure = max(collect($tenure_distribution)->max('total') ?? 0, 1))
            <ul class="mt-4 space-y-4">
                @foreach($tenure_distribution as $bucket)
                    <li>
                        <div class="flex justify-between gap-3 text-xs">
                            <span class="text-[#567C8D]">{{ $bucket['label'] }}</span>
                            <span class="font-semibold text-[#2F4156]">{{ number_format($bucket['total']) }}</span>
                        </div>
                        <div class="mt-1.5 h-1.5 rounded-full bg-[#EAF1F6]">
                            <div class="h-full rounded-full bg-[#B91C1C]" style="width: {{ $bucket['total'] / $maxTenure * 100 }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>
@endsection

@push('scripts')
@vite('resources/js/turnover.js')
@endpush
