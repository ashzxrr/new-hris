@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-5">
    <h1 class="text-xl font-semibold text-slate-800">Data Karyawan</h1>
    <div class="flex items-center gap-2">
        <span id="selectedCount" class="text-xs text-slate-400 hidden">
            <span id="selectedNum">0</span> dipilih
        </span>
        <button type="button" id="btnEdit" onclick="submitEdit()"
            disabled
            class="pbtn pbtn-secondary disabled:opacity-50 disabled:cursor-not-allowed">
            <span class="pbtn-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </span>
            <span>Edit</span>
        </button>
        <button type="button" id="btnResign" onclick="submitResign()"
            disabled
            class="pbtn pbtn-danger disabled:opacity-50 disabled:cursor-not-allowed">
            <span class="pbtn-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </span>
            <span>Resign</span>
        </button>
        <button type="button" id="btnHapusPermanent" onclick="submitHapusPermanent()"
            disabled
            class="hidden pbtn pbtn-danger disabled:opacity-50 disabled:cursor-not-allowed">
            <span class="pbtn-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
            </span>
            <span>Hapus Permanen</span>
        </button>
        <a href="{{ route('karyawan.sync') }}"
            class="pbtn pbtn-primary">
            <span class="pbtn-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36M20.49 15a9 9 0 0 1-14.85 3.36"/></svg>
            </span>
            <span>Sinkron dari Mesin</span>
        </a>
    </div>
</div>

<div class="flex items-center gap-1 mb-4 border-b border-slate-200">
    <button type="button" id="tabAktif" onclick="switchTab('aktif')"
        class="tab-btn flex items-center gap-2 px-4 py-2 text-sm font-medium border-b-2 border-[#4F46E5] text-[#4F46E5] -mb-px">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span>Karyawan Aktif</span>
        <span id="countAktif" class="ml-1 bg-[#4F46E5] text-white text-xs px-2 py-0.5 rounded-full"></span>
    </button>
    <button type="button" id="tabResign" onclick="switchTab('resign')"
        class="tab-btn flex items-center gap-2 px-4 py-2 text-sm font-medium border-b-2 border-transparent text-slate-400 hover:text-slate-600 -mb-px">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
        <span>Karyawan Resign</span>
        <span id="countResign" class="ml-1 bg-slate-200 text-slate-600 text-xs px-2 py-0.5 rounded-full"></span>
    </button>
</div>

<div class="mt-6 space-y-4">
    <div>
        <input
            id="searchInput"
            type="text"
            placeholder="Cari nama, NIP, atau PIN..."
            class="w-72 border border-[#E5E7EB] rounded-lg px-4 py-2 text-sm"
        />
    </div>

    @php
        $bagianList = $karyawan->pluck('bagian')->filter(fn($value) => trim($value) !== '')->unique()->sort()->values();
        $kategoriList = $karyawan->pluck('kategori_gaji')->filter(fn($value) => trim($value) !== '')->unique()->sort()->values();
    @endphp

    <div class="grid grid-cols-3 gap-4">
        <div class="flex flex-col">
            <label class="text-xs text-slate-400 uppercase tracking-wide font-semibold block mb-1">Bagian</label>
            <select id="filterBagian" class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D] placeholder-[#8BAFC4] transition">
                <option value="">Semua Bagian</option>
                @foreach($bagianList as $bagian)
                    <option value="{{ $bagian }}">{{ $bagian }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col">
            <label class="text-xs text-slate-400 uppercase tracking-wide font-semibold block mb-1">TL</label>
            <div class="relative" id="tlDropdownWrapper">
                <button type="button" id="tlDropdownBtn"
                    class="w-full border border-[#E5E7EB] rounded-lg px-3 py-1.5 text-sm bg-[#F8FAFC] text-left flex items-center justify-between focus:outline-none focus:ring-2 focus:ring-slate-300">
                    <span id="tlFilterLabel" class="text-slate-500 truncate">Semua TL</span>
                    <svg class="w-4 h-4 text-slate-400 ml-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div id="tlDropdownMenu" class="hidden absolute z-30 mt-1 w-56 bg-white border border-[#E5E7EB] rounded-xl shadow-lg max-h-64 overflow-y-auto p-3">
                    <button type="button" onclick="clearTLFilter()"
                        class="w-full text-left px-3 py-1.5 text-xs text-slate-500 bg-[#F8FAFC] hover:bg-[#F8FAFC] rounded-lg mb-2">
                        Bersihkan Pilihan
                    </button>

                    <div class="mb-3">
                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide px-1 mb-1">Cabut</div>
                        @foreach([['id'=>8,'nama'=>'Karyawati'],['id'=>116,'nama'=>'Yuni Indarwati'],['id'=>2,'nama'=>'ST Nur Farokah'],['id'=>25,'nama'=>'Fhilis Sulestari'],['id'=>22,'nama'=>'Muhammad Regatana Hidayatulloh'],['id'=>119,'nama'=>'Zusita Arsdhia Indrayani'],['id'=>34,'nama'=>'Wahyu Surodo'],['id'=>30,'nama'=>'Deniko Fergian'],['id'=>109,'nama'=>'Ruliatul Fidiah']] as $tl)
                        <label class="flex items-center gap-2 px-2 py-1.5 hover:bg-[#F8FAFC] rounded-lg cursor-pointer">
                            <input type="checkbox" class="tl-filter-check accent-[#4F46E5]" value="{{ $tl['id'] }}" data-nama="{{ $tl['nama'] }}">
                            <span class="text-sm text-slate-700">{{ $tl['nama'] }}</span>
                        </label>
                        @endforeach
                    </div>

                    <div class="mb-3">
                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide px-1 mb-1">Cetak</div>
                        @foreach([['id'=>57,'nama'=>'Muhammad Tamamur Ridlwan'],['id'=>7,'nama'=>'Anita'],['id'=>74,'nama'=>'Nur Alim Zainuri'],['id'=>27,'nama'=>"Anas Ja'far"],['id'=>48,'nama'=>'M.Jamaludin'],['id'=>134,'nama'=>'M. Jamaluddin Saputra'],['id'=>99,'nama'=>'Nila Widya Sari'],['id'=>113,'nama'=>'Nurul Izzuddin'],['id'=>75,'nama'=>'Niko Yudho'],['id'=>71,'nama'=>'Tsalis Akmaludin'],['id'=>69,'nama'=>'Prayogo Dwi']] as $tl)
                        <label class="flex items-center gap-2 px-2 py-1.5 hover:bg-[#F8FAFC] rounded-lg cursor-pointer">
                            <input type="checkbox" class="tl-filter-check accent-[#4F46E5]" value="{{ $tl['id'] }}" data-nama="{{ $tl['nama'] }}">
                            <span class="text-sm text-slate-700">{{ $tl['nama'] }}</span>
                        </label>
                        @endforeach
                    </div>

                    <div class="mb-1">
                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide px-1 mb-1">Dan Lain Lain</div>
                        @foreach([['id'=>1,'nama'=>'Anik'],['id'=>98,'nama'=>'M Gaung Sidiq'],['id'=>40,'nama'=>'Cankiswan'],['id'=>118,'nama'=>'Kerinna'],['id'=>63,'nama'=>'Puput Indarwati'],['id'=>865,'nama'=>'TL CCP 1'],['id'=>871,'nama'=>'Sanitasi'],['id'=>872,'nama'=>'Checker'],['id'=>43,'nama'=>'GD Kart']] as $tl)
                        <label class="flex items-center gap-2 px-2 py-1.5 hover:bg-[#F8FAFC] rounded-lg cursor-pointer">
                            <input type="checkbox" class="tl-filter-check accent-[#4F46E5]" value="{{ $tl['id'] }}" data-nama="{{ $tl['nama'] }}">
                            <span class="text-sm text-slate-700">{{ $tl['nama'] }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-col">
            <label class="text-xs text-slate-400 uppercase tracking-wide font-semibold block mb-1">Kategori Gaji</label>
            <select id="filterKategori" class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D] placeholder-[#8BAFC4] transition">
                <option value="">Semua Kategori</option>
                @foreach($kategoriList as $kategori)
                    <option value="{{ $kategori }}">{{ $kategori }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="mt-4 bg-white rounded-xl border border-[#E5E7EB] overflow-hidden">
    <div class="overflow-auto max-h-[70vh]">
        <style>
            .karyawan-row:hover { background-color: #f0fdf4 !important; }
            .karyawan-row:hover td { background-color: #f0fdf4 !important; }
            .karyawan-row.selected { background-color: #dcfce7 !important; }
            .karyawan-row.selected td { background-color: #dcfce7 !important; }
        </style>
        <table class="w-full text-xs whitespace-nowrap min-w-[1850px]">
            <thead>
                <tr class="sticky top-0 bg-[#F8FAFC] z-20 text-[11px] font-medium text-slate-400 uppercase tracking-wide">
                    <th class="px-2 py-2 sticky left-0 bg-[#F8FAFC] z-20 border-r border-[#E5E7EB] w-8">
                        <input type="checkbox" id="checkAll" class="accent-[#4F46E5]" onclick="toggleAll(this)">
                    </th>
                    <th class="px-2 py-2 text-left sticky left-8 bg-[#F8FAFC] z-20 border-r border-[#E5E7EB] w-12">ID</th>
                    <th class="px-2 py-1.5 text-left sticky left-16 bg-[#F8FAFC] z-20 border-r border-[#E5E7EB] w-14">PIN</th>
                    <th class="px-2 py-2 text-left sticky left-28 bg-[#F8FAFC] z-20 border-r border-[#E5E7EB] min-w-[140px]">Nama (Mesin)</th>
                    <th class="px-2 py-2 text-left sticky left-[196px] bg-[#F8FAFC] z-20 border-r border-[#E5E7EB] min-w-[160px]">Nama (Database)</th>
                    <th class="px-2 py-2 text-left sticky left-[356px] bg-[#F8FAFC] z-20 border-r border-[#E5E7EB] min-w-[130px]">NIP</th>
                    <th class="px-2 py-2 text-left">NIK</th>
                    <th class="px-2 py-2 text-left">Gender</th>
                    <th class="px-2 py-2 text-left">Jabatan</th>
                    <th class="px-2 py-2 text-left">Level</th>
                    <th class="px-2 py-2 text-left">Bagian</th>
                    <th class="px-2 py-2 text-left">Departemen</th>
                    <th class="px-2 py-2 text-left">TL</th>
                    <th class="px-2 py-2 text-left">Alamat</th>
                    <th class="px-2 py-2 text-left">No. HP</th>
                    <th class="px-2 py-2 text-left">Tempat Lahir</th>
                    <th class="px-2 py-2 text-left">Tgl Lahir</th>
                    <th class="px-2 py-2 text-left">Tgl Masuk</th>
                    <th class="px-2 py-2 text-left">Tgl Resign</th>
                    <th class="px-2 py-2 text-left">Alasan Resign</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
            @forelse ($karyawan as $k)
                <tr class="karyawan-row border-t border-slate-50 cursor-pointer transition-colors duration-100 @if($k->is_active == 0) bg-red-50 @endif" onclick="toggleRow(this)" data-status="{{ $k->is_active == 0 ? 'resign' : 'aktif' }}" data-bagian="{{ $k->bagian }}" data-kategori="{{ $k->kategori_gaji }}" data-tl-id="{{ $k->tl_id }}" data-search="{{ strtolower($k->pin . ' ' . $k->nama . ' ' . $k->nip . ' ' . $k->nik . ' ' . $k->bagian . ' ' . $k->job_title . ' ' . $k->alamat . ' ' . $k->no_hp . ' ' . $k->tempat_lahir) }}">
                    <td class="px-2 py-1.5 sticky left-0 bg-white z-10 border-r border-[#E5E7EB]" onclick="event.stopPropagation()">
                        <input type="checkbox" class="karyawan-check accent-[#4F46E5]" value="{{ $k->id }}" data-pin="{{ $k->pin }}" onchange="updateSelectedCount()">
                    </td>
                    <td class="px-2 py-1.5 sticky left-8 bg-white z-10 border-r border-[#E5E7EB] text-slate-400">{{ $k->id }}</td>
                    <td class="px-2 py-1.5 sticky left-16 bg-white z-10 border-r border-[#E5E7EB] font-mono text-slate-400">{{ $k->pin }}</td>
                    <td class="px-2 py-1.5 sticky left-28 bg-white z-10 border-r border-[#E5E7EB] text-slate-600 uppercase min-w-[140px]">{{ strtoupper($machineUsers[$k->pin] ?? '-') }}</td>
                    <td class="px-2 py-1.5 sticky left-[196px] bg-white z-10 border-r border-[#E5E7EB] font-medium text-slate-800 min-w-[160px]">
                        <div class="flex items-center gap-2">
                            <span>{{ $k->nama }}</span>
                            @if($k->is_active && $k->is_karyawan_baru)
                                <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Masa Baru</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-2 py-1.5 sticky left-[356px] bg-white z-10 border-r border-[#E5E7EB] text-slate-600 min-w-[130px]">{{ $k->nip ?: '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->nik ?: '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->jk === 'L' ? 'L' : 'P' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->job_title ?: '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->job_level ?: '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->bagian ?: '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->departemen ?: '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $tlMap[$k->tl_id] ?? '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600 max-w-[200px] truncate" title="{{ $k->alamat ?? '' }}">{{ $k->alamat ?: '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->no_hp ?: '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->tempat_lahir ?: '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->tanggal_lahir ? \Carbon\Carbon::parse($k->tanggal_lahir)->format('d/m/Y') : '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->tanggal_masuk?->format('d/m/Y') ?? '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600">{{ $k->tanggal_resign?->format('d/m/Y') ?? '-' }}</td>
                    <td class="px-2 py-1.5 text-slate-600 max-w-[220px] truncate" title="{{ $k->alasan_resign ?? '' }}">{{ $k->alasan_resign ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="px-4 py-8 text-center text-sm text-slate-400" colspan="20">
                        Belum ada data karyawan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="flex items-center justify-between mt-4">
    <div class="text-xs text-slate-400" id="paginationInfo"></div>
    <div class="flex items-center gap-1" id="paginationButtons"></div>
</div>

<form id="editBulkForm" method="GET" action="{{ route('karyawan.editBulk') }}">
    <div id="editInputs"></div>
</form>

<form id="hapusForm" method="POST" action="{{ route('karyawan.destroyPermanent') }}">
    @csrf
    @method('DELETE')
    <div id="hapusInputs"></div>
</form>

<form id="resignForm" method="POST" action="{{ route('karyawan.resignBulk') }}">
    @csrf
    @method('PUT')
    <div id="resignInputs"></div>
</form>

<div id="resignModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
        <h2 class="text-base font-semibold text-slate-800">Catat Resign</h2>
        <p id="resignModalCount" class="mt-1 text-sm text-slate-500"></p>
        <div class="mt-5 space-y-4">
            <div>
                <label for="tanggalResignInput" class="mb-1 block text-xs font-medium text-slate-600">Tanggal Resign *</label>
                <input id="tanggalResignInput" type="date" max="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
            </div>
            <div>
                <label for="alasanResignInput" class="mb-1 block text-xs font-medium text-slate-600">Alasan Resign *</label>
                <textarea id="alasanResignInput" rows="3" maxlength="255" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300"></textarea>
            </div>
            <p id="resignFormError" class="hidden text-xs text-red-600"></p>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" onclick="closeResignModal()" class="pbtn pbtn-secondary">Batal</button>
            <button type="button" onclick="confirmResign()" class="pbtn pbtn-danger">Simpan Resign</button>
        </div>
    </div>
</div>

<div id="editModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl mx-4 p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-semibold text-slate-800" id="editModalTitle">Edit Karyawan</h3>
            <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="editForm" method="POST">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-3 gap-4">

                <div class="col-span-1">
                    <label class="text-xs text-slate-500 mb-1 block">PIN</label>
                    <input type="text" id="edit_pin" readonly
                        class="w-full bg-[#F8FAFC] border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm text-slate-400">
                </div>

                <div class="col-span-2">
                    <label class="text-xs text-slate-500 mb-1 block">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" id="edit_nama" required
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                </div>

                <div>
                    <label class="text-xs text-slate-500 mb-1 block">NIP</label>
                    <input type="text" name="nip" id="edit_nip"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                </div>

                <div>
                    <label class="text-xs text-slate-500 mb-1 block">NIK</label>
                    <input type="text" name="nik" id="edit_nik"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                </div>

                {{-- Tempat Lahir --}}
                <div>
                    <label class="text-xs text-slate-500 mb-1 block">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" id="edit_tempat_lahir"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                </div>
                {{-- Tanggal Lahir --}}
                <div>
                    <label class="text-xs text-slate-500 mb-1 block">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" id="edit_tanggal_lahir"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                </div>
                {{-- Alamat --}}
                <div>
                    <label class="text-xs text-slate-500 mb-1 block">Alamat</label>
                    <textarea name="alamat" id="edit_alamat" rows="2"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300"></textarea>
                </div>
                {{-- No HP --}}
                <div>
                    <label class="text-xs text-slate-500 mb-1 block">No. HP</label>
                    <input type="text" name="no_hp" id="edit_no_hp"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                </div>

                <div>
                    <label class="text-xs text-slate-500 mb-1 block">Jenis Kelamin</label>
                    <select name="jk" id="edit_jk"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <option value="">- Pilih -</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="text-xs text-slate-500 mb-1 block">Jabatan</label>
                    <select name="job_title" id="edit_job_title"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <option value="">- Pilih -</option>
                        @foreach(['TL Cuci','TL Cabut','TL Kedatangan','Operator','SPV Moulding','TL Moulding','GTL Moulding','GTL Cabut','Driver','Manager Produksi','SPV Kedatangan','Checker Cabut','Admin Produktivitas','Checker Moulding','TL Pengiriman','Admin','TL Packing','Superintenden','Ass. Superintenden','TL Cutter & Flek','SPV Packing','Security','Sanitasi','Purchasing/ Logistic','Maintenance','Finance Accounting','General Affair','HRD','Payroll','GTL Packing'] as $jt)
                        <option value="{{ $jt }}">{{ $jt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="text-xs text-slate-500 mb-1 block">Level Jabatan</label>
                    <select name="job_level" id="edit_job_level"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <option value="">- Pilih -</option>
                        @foreach(['Operator','Team Leader','Supervisor','Group Team Leader','Manager','Checker','Administrasi','Driver','Superintenden','General Manager','Security','Sanitasi','Maintenance','Finance Accounting','General Affair','HRD','Payroll'] as $jl)
                        <option value="{{ $jl }}">{{ $jl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="text-xs text-slate-500 mb-1 block">Bagian</label>
                    <select name="bagian" id="edit_bagian"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <option value="">- Pilih -</option>
                        @foreach(['-','Manager Produksi','Bahan Baku','Cabut','Dry A','Moulding','Cuci Bersih','Cuci Kotor','Admin','Rambang','Cutter & Flek','Dry B & HCR','HCR Moulding','Admin Cabut & Bahan Baku','Packing','Admin Drying & Moulding','SPV','TL Pre Cleaning','Checker Moulding','Timbang Indomie','Administrasi','Grading','Final Grading','Titil HCR','Moulding Indomie','CCP 1','Prewash','Driver','Admin Packing','Admin Cabut','Security','Sanitasi','Kasir Perusahaan','Maintenance IT','Finance Accounting','Maintenance','Borongan','Bulanan','Harian'] as $bg)
                        <option value="{{ $bg }}">{{ $bg }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="text-xs text-slate-500 mb-1 block">Departemen</label>
                    <select name="departemen" id="edit_departemen"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <option value="">- Pilih -</option>
                        <option value="Produksi">Produksi</option>
                        <option value="Support">Support</option>
                        <option value="Operation">Operation</option>
                    </select>
                </div>

                <div>
                    <label class="text-xs text-slate-500 mb-1 block">Kategori Gaji</label>
                    <select name="kategori_gaji" id="edit_kategori_gaji"
                        class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <option value="">- Pilih -</option>
                        <option value="borongan cabut">Borongan Cabut</option>
                        <option value="borongan cetak">Borongan Cetak</option>
                        <option value="harian">Harian</option>
                        <option value="bulanan">Bulanan</option>
                    </select>
                </div>

                <div class="col-span-3">
                    <label class="text-xs text-slate-500 mb-1 block">TL (Team Leader)</label>
                    <div class="col-span-3 tl-combobox" style="position:relative;">
                        <label class="text-xs text-slate-500 mb-1 block">TL (Team Leader)</label>
                        <input type="text" id="edit_tl_search" placeholder="Ketik untuk cari TL..."
                            autocomplete="off"
                            class="w-full border border-[#E5E7EB] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-300"
                            onfocus="showTLDropdown('edit')" onkeyup="filterTLDropdown('edit')" />
                        <input type="hidden" name="tl_id" id="edit_tl_id" value="" />
                        <div id="edit_tl_dropdown" class="hidden absolute z-40 w-full bg-white border border-[#E5E7EB] rounded-lg shadow-lg max-h-48 overflow-y-auto mt-1"
                            style="display:none;">
                            <div class="p-2 text-xs text-slate-400 border-b border-[#E5E7EB] cursor-pointer hover:bg-[#F8FAFC]"
                                onclick="selectTL('edit', '', '')">— Tidak Ada —</div>
                            <!-- CABUT -->
                            <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wide px-3 py-1 bg-[#F8FAFC]">CABUT</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="8" onclick="selectTL('edit', '8', 'Karyawati')">Karyawati</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="116" onclick="selectTL('edit', '116', 'Yuni Indarwati')">Yuni Indarwati</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="2" onclick="selectTL('edit', '2', 'ST Nur Farokah')">ST Nur Farokah</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="25" onclick="selectTL('edit', '25', 'Fhilis Sulestari')">Fhilis Sulestari</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="22" onclick="selectTL('edit', '22', 'Muhammad Regatana Hidayatulloh')">Muhammad Regatana Hidayatulloh</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="119" onclick="selectTL('edit', '119', 'Zusita Arsdhia Indrayani')">Zusita Arsdhia Indrayani</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="34" onclick="selectTL('edit', '34', 'Wahyu Surodo')">Wahyu Surodo</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="30" onclick="selectTL('edit', '30', 'Deniko Fergian')">Deniko Fergian</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="109" onclick="selectTL('edit', '109', 'Ruliatul Fidiah')">Ruliatul Fidiah</div>
                            <!-- CETAK -->
                            <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wide px-3 py-1 bg-[#F8FAFC]">CETAK</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="57" onclick="selectTL('edit', '57', 'Muhammad Tamamur Ridlwan')">Muhammad Tamamur Ridlwan</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="7" onclick="selectTL('edit', '7', 'Anita')">Anita</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="74" onclick="selectTL('edit', '74', 'Nur Alim Zainuri')">Nur Alim Zainuri</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="27" onclick="selectTL('edit', '27', \"Anas Ja'far\")">Anas Ja'far</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="48" onclick="selectTL('edit', '48', 'M.Jamaludin')">M.Jamaludin</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="134" onclick="selectTL('edit', '134', 'M. Jamaluddin Saputra')">M. Jamaluddin Saputra</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="99" onclick="selectTL('edit', '99', 'Nila Widya Sari')">Nila Widya Sari</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="113" onclick="selectTL('edit', '113', 'Nurul Izzuddin')">Nurul Izzuddin</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="75" onclick="selectTL('edit', '75', 'Niko Yudho')">Niko Yudho</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="71" onclick="selectTL('edit', '71', 'Tsalis Akmaludin')">Tsalis Akmaludin</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="69" onclick="selectTL('edit', '69', 'Prayoga Dwi Cahyo')">Prayoga Dwi Cahyo</div>
                            <!-- DAN LAIN LAIN -->
                            <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wide px-3 py-1 bg-[#F8FAFC]">DAN LAIN LAIN</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="1" onclick="selectTL('edit', '1', 'Anik')">Anik</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="98" onclick="selectTL('edit', '98', 'M Gaung Sidiq')">M Gaung Sidiq</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="40" onclick="selectTL('edit', '40', 'Cankiswan')">Cankiswan</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="118" onclick="selectTL('edit', '118', 'Kerinna')">Kerinna</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="865" onclick="selectTL('edit', '865', 'TL CCP 1')">TL CCP 1</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="871" onclick="selectTL('edit', '871', 'Sanitasi')">Sanitasi</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="872" onclick="selectTL('edit', '872', 'Checker')">Checker</div>
                            <div class="tl-option px-3 py-1.5 text-sm cursor-pointer hover:bg-[#EEF4FF] text-slate-700" data-id="43" onclick="selectTL('edit', '43', 'GD Kart')">GD Kart</div>
                        </div>
                    </div>
                </div>

            </div>

            <div class="flex gap-3 justify-end mt-6">
                <button type="button" onclick="closeEditModal()"
                    class="pbtn pbtn-secondary">
                    Batal
                </button>
                <button type="submit"
                    class="pbtn pbtn-primary">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const ROWS_PER_PAGE = 50;
    let currentPage = 1;
    let filteredRows = [];
    let originalRows = [];
    let currentTab = 'aktif';

    document.addEventListener('DOMContentLoaded', function() {
        originalRows = Array.from(document.querySelectorAll('.karyawan-row'));
        filteredRows = [...originalRows];
        updateTabCounts();
        switchTab('aktif');
        if (typeof renderPage === 'function') renderPage(1);
    });

    function getTLFilteredBase() {
        const checkedTLs = Array.from(document.querySelectorAll('.tl-filter-check:checked, .tl-check:checked')).map(c => c.value);

        if (checkedTLs.length === 0) return [...originalRows];

        const grouped = {};
        checkedTLs.forEach(tlId => grouped[tlId] = []);

        originalRows.forEach(row => {
            const tlId = (row.dataset.tlId || '').toString();
            if (grouped.hasOwnProperty(tlId)) {
                grouped[tlId].push(row);
            }
        });

        const result = [];
        checkedTLs.forEach(tlId => {
            grouped[tlId].forEach(r => result.push(r));
        });
        return result;
    }

    function updateTLLabel() {
        const checkedTLs = Array.from(document.querySelectorAll('.tl-filter-check:checked, .tl-check:checked'));
        const label = document.getElementById('tlFilterLabel') || document.getElementById('tlDropdownLabel');
        if (!label) return;

        if (checkedTLs.length === 0) {
            label.textContent = 'Semua TL';
            label.classList.add('text-slate-500');
            label.classList.remove('text-slate-800');
        } else if (checkedTLs.length === 1) {
            label.textContent = checkedTLs[0].dataset.nama;
            label.classList.remove('text-slate-500');
            label.classList.add('text-slate-800');
        } else {
            label.textContent = checkedTLs.length + ' TL dipilih';
            label.classList.remove('text-slate-500');
            label.classList.add('text-slate-800');
        }
    }

    function updateTabCounts() {
        const allRows = Array.from(document.querySelectorAll('.karyawan-row'));
        const aktif = allRows.filter(r => r.dataset.status === 'aktif').length;
        const resign = allRows.filter(r => r.dataset.status === 'resign').length;
        document.getElementById('countAktif').textContent = aktif;
        document.getElementById('countResign').textContent = resign;
    }

    function switchTab(tab) {
        currentTab = tab;

        document.getElementById('tabAktif').className = tab === 'aktif'
            ? 'tab-btn px-4 py-2 text-sm font-medium border-b-2 border-[#4F46E5] text-[#4F46E5] -mb-px'
            : 'tab-btn px-4 py-2 text-sm font-medium border-b-2 border-transparent text-slate-400 hover:text-slate-600 -mb-px';
        document.getElementById('tabResign').className = tab === 'resign'
            ? 'tab-btn px-4 py-2 text-sm font-medium border-b-2 border-[#4F46E5] text-[#4F46E5] -mb-px'
            : 'tab-btn px-4 py-2 text-sm font-medium border-b-2 border-transparent text-slate-400 hover:text-slate-600 -mb-px';

        const btnEdit = document.getElementById('btnEdit');
        const btnResign = document.getElementById('btnResign');
        const btnHapus = document.getElementById('btnHapusPermanent');

        btnEdit?.classList.remove('hidden');

        if (tab === 'aktif') {
            btnResign?.classList.remove('hidden');
            btnHapus?.classList.add('hidden');
        } else {
            btnResign?.classList.add('hidden');
            btnHapus?.classList.remove('hidden');
        }

        document.querySelectorAll('.karyawan-check').forEach(c => c.checked = false);
        updateSelectedCount();
        applyAllFilters();
    }

    function applyAllFilters() {
        updateTLLabel();

        const q = (document.getElementById('searchInput') || document.getElementById('searchKaryawan'))?.value.toLowerCase().trim() || '';
        const bagian = document.getElementById('filterBagian')?.value.toLowerCase() || '';
        const kategori = document.getElementById('filterKategori')?.value.toLowerCase() || '';

        const baseRows = getTLFilteredBase();

        const matched = baseRows.filter(row => {
            const matchSearch = !q || row.dataset.search?.includes(q) || row.textContent.toLowerCase().includes(q);
            const matchBagian = !bagian || (row.dataset.bagian || '').toLowerCase() === bagian;
            const matchKategori = !kategori || (row.dataset.kategori || '').toLowerCase() === kategori;
            const matchTab = row.dataset.status === currentTab;
            return matchSearch && matchBagian && matchKategori && matchTab;
        });

        const container = document.querySelector('tbody') || document.getElementById('karyawanList');
        const unmatched = originalRows.filter(r => !matched.includes(r));
        [...matched, ...unmatched].forEach(row => container.appendChild(row));

        if (typeof filteredRows !== 'undefined') {
            filteredRows = matched;
            unmatched.forEach(row => row.style.display = 'none');
            renderPage(1);
        } else {
            originalRows.forEach(row => {
                row.style.display = matched.includes(row) ? '' : 'none';
            });
            if (typeof updateSelectedCount === 'function') updateSelectedCount();
        }
    }

    function clearTLFilter() {
        document.querySelectorAll('.tl-filter-check').forEach(c => c.checked = false);
        document.querySelectorAll('.tl-check').forEach(c => c.checked = false);

        updateTLLabel();

        const container = document.querySelector('tbody') || document.getElementById('karyawanList');
        originalRows.forEach(row => container.appendChild(row));

        if (typeof filteredRows !== 'undefined') {
            filteredRows = [...originalRows];
            renderPage(1);
        } else {
            originalRows.forEach(row => {
                row.style.display = '';
            });
            if (typeof updateSelectedCount === 'function') updateSelectedCount();
            document.querySelectorAll('.tl-order-input').forEach(e => e.remove());
        }
    }

    document.querySelectorAll('.tl-filter-check, .tl-check').forEach(cb => {
        cb.addEventListener('change', function() {
            if (document.getElementById('karyawanList')) {
                document.querySelectorAll('.tl-order-input').forEach(e => e.remove());
                const checkedTLs = Array.from(document.querySelectorAll('.tl-check:checked')).map(c => c.value);
                checkedTLs.forEach(function(tlId) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'tl_order[]';
                    input.value = tlId;
                    input.classList.add('tl-order-input');
                    document.querySelector('form')?.appendChild(input);
                });
            }

            applyAllFilters();
        });
    });

    document.getElementById('filterBagian')?.addEventListener('change', applyAllFilters);
    document.getElementById('filterKategori')?.addEventListener('change', applyAllFilters);

    (document.getElementById('searchInput') || document.getElementById('searchKaryawan'))
        ?.addEventListener('input', applyAllFilters);

    document.getElementById('tlDropdownBtn')?.addEventListener('click', function(e) {
        e.stopPropagation();
        document.getElementById('tlDropdownMenu')?.classList.toggle('hidden');
    });

    document.addEventListener('click', function() {
        document.getElementById('tlDropdownMenu')?.classList.add('hidden');
    });

    document.getElementById('tlDropdownMenu')?.addEventListener('click', e => e.stopPropagation());

    function toggleRow(row) {
        const cb = row.querySelector('.karyawan-check');
        if (!cb) return;
        cb.checked = !cb.checked;
        updateRowStyle(row);
        updateSelectedCount();
    }

    function updateRowStyle(row) {
        const cb = row.querySelector('.karyawan-check');
        if (cb && cb.checked) {
            row.classList.add('selected');
        } else {
            row.classList.remove('selected');
        }
    }

    function renderPage(page) {
        currentPage = page;
        const start = (page - 1) * ROWS_PER_PAGE;
        const end = start + ROWS_PER_PAGE;

        filteredRows.forEach((row, index) => {
            row.style.display = (index >= start && index < end) ? '' : 'none';
        });

        updatePaginationInfo();
        updatePaginationButtons();
    }

    function updatePaginationInfo() {
        const total = filteredRows.length;
        const start = total === 0 ? 0 : (currentPage - 1) * ROWS_PER_PAGE + 1;
        const end = Math.min(currentPage * ROWS_PER_PAGE, total);
        document.getElementById('paginationInfo').textContent =
            'Menampilkan ' + start + '–' + end + ' dari ' + total + ' karyawan';
    }

    function updatePaginationButtons() {
        const totalPages = Math.ceil(filteredRows.length / ROWS_PER_PAGE);
        const container = document.getElementById('paginationButtons');
        container.innerHTML = '';

        if (totalPages <= 1) return;

        const prev = document.createElement('button');
        prev.textContent = '←';
        prev.disabled = currentPage === 1;
        prev.className = 'px-2 py-1 text-xs rounded border border-[#E5E7EB] text-slate-500 hover:bg-[#F8FAFC] disabled:opacity-40';
        prev.onclick = () => renderPage(currentPage - 1);
        container.appendChild(prev);

        const range = getPageRange(currentPage, totalPages);
        range.forEach(p => {
            if (p === '...') {
                const dots = document.createElement('span');
                dots.textContent = '...';
                dots.className = 'px-2 text-xs text-slate-400';
                container.appendChild(dots);
            } else {
                const btn = document.createElement('button');
                btn.textContent = p;
                btn.className = p === currentPage
                    ? 'px-2 py-1 text-xs rounded bg-[#4F46E5] text-white border border-[#4F46E5]'
                    : 'px-2 py-1 text-xs rounded border border-[#E5E7EB] text-slate-500 hover:bg-[#F8FAFC]';
                btn.onclick = () => renderPage(p);
                container.appendChild(btn);
            }
        });

        const next = document.createElement('button');
        next.textContent = '→';
        next.disabled = currentPage === totalPages;
        next.className = 'px-2 py-1 text-xs rounded border border-[#E5E7EB] text-slate-500 hover:bg-[#F8FAFC] disabled:opacity-40';
        next.onclick = () => renderPage(currentPage + 1);
        container.appendChild(next);
    }

    function getPageRange(current, total) {
        if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
        if (current <= 4) return [1, 2, 3, 4, 5, '...', total];
        if (current >= total - 3) return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
        return [1, '...', current - 1, current, current + 1, '...', total];
    }

    function updateSelectedCount() {
        const checked = document.querySelectorAll('.karyawan-check:checked');
        const count = checked.length;

        document.querySelectorAll('.karyawan-row').forEach(updateRowStyle);

        const countEl = document.getElementById('selectedNum');
        const countWrapper = document.getElementById('selectedCount');
        countEl.textContent = count;

        if (count > 0) {
            countWrapper.classList.remove('hidden');
        } else {
            countWrapper.classList.add('hidden');
        }

        const btnEdit = document.getElementById('btnEdit');
        if (count > 0) {
            btnEdit.disabled = false;
            btnEdit.className = 'text-xs px-3 py-1.5 rounded-lg border border-[#4F46E5]/30 text-[#4F46E5] hover:bg-[#4F46E5]/5 transition cursor-pointer';
        } else {
            btnEdit.disabled = true;
            btnEdit.className = 'text-xs px-3 py-1.5 rounded-lg border border-[#E5E7EB] text-slate-400 cursor-not-allowed transition';
        }

        const btnResign = document.getElementById('btnResign');
        if (count > 0) {
            btnResign.disabled = false;
            btnResign.className = 'text-xs px-3 py-1.5 rounded-lg border border-red-300 text-red-500 hover:bg-red-50 transition cursor-pointer';
        } else {
            btnResign.disabled = true;
            btnResign.className = 'text-xs px-3 py-1.5 rounded-lg border border-[#E5E7EB] text-slate-400 cursor-not-allowed transition';
        }

        const btnHapus = document.getElementById('btnHapusPermanent');
        if (btnHapus) {
            if (count > 0 && currentTab === 'resign') {
                btnHapus.disabled = false;
                btnHapus.className = 'text-xs px-3 py-1.5 rounded-lg border border-red-300 text-red-500 hover:bg-red-50 transition cursor-pointer';
            } else if (currentTab === 'resign') {
                btnHapus.disabled = true;
                btnHapus.className = 'text-xs px-3 py-1.5 rounded-lg border border-red-200 text-red-400 cursor-not-allowed transition';
            } else {
                btnHapus.disabled = true;
                btnHapus.className = 'hidden text-xs px-3 py-1.5 rounded-lg border border-red-200 text-red-400 cursor-not-allowed transition';
            }
        }
    }

    function toggleAll(master) {
        filteredRows.forEach(function(row) {
            const cb = row.querySelector('.karyawan-check');
            if (cb) cb.checked = master.checked;
        });
        document.querySelectorAll('.karyawan-row').forEach(updateRowStyle);
        updateSelectedCount();
    }

    function submitHapusPermanent() {
        const checked = document.querySelectorAll('.karyawan-check:checked');
        if (checked.length === 0) return;
        if (!confirm(checked.length + ' karyawan akan dihapus PERMANEN dari database dan mesin fingerprint. Tidak bisa dibatalkan!\n\nLanjutkan?')) return;

        const container = document.getElementById('hapusInputs');
        container.innerHTML = '';
        checked.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = cb.value;
            container.appendChild(input);
        });
        document.getElementById('hapusForm').submit();
    }

    function submitEdit() {
        const checked = document.querySelectorAll('.karyawan-check:checked');
        if (checked.length === 0) return;

        const container = document.getElementById('editInputs');
        container.innerHTML = '';
        checked.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = cb.value;
            container.appendChild(input);
        });
        document.getElementById('editBulkForm').submit();
    }

    function submitResign() {
        const checked = document.querySelectorAll('.karyawan-check:checked');
        if (checked.length === 0) return;

        const container = document.getElementById('resignInputs');
        container.innerHTML = '';
        document.getElementById('tanggalResignInput').value = '';
        document.getElementById('alasanResignInput').value = '';
        checked.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = cb.value;
            container.appendChild(input);
        });
        document.getElementById('resignModalCount').textContent = `${checked.length} karyawan akan ditandai resign.`;
        document.getElementById('resignFormError').classList.add('hidden');
        document.getElementById('resignModal').classList.remove('hidden');
    }

    function closeResignModal() {
        document.getElementById('resignModal').classList.add('hidden');
    }

    function confirmResign() {
        const tanggalResign = document.getElementById('tanggalResignInput').value;
        const alasanResign = document.getElementById('alasanResignInput').value.trim();
        const error = document.getElementById('resignFormError');

        if (!tanggalResign || !alasanResign) {
            error.textContent = 'Tanggal dan alasan resign wajib diisi.';
            error.classList.remove('hidden');
            return;
        }

        const form = document.getElementById('resignForm');
        form.querySelectorAll('[data-resign-value]').forEach(input => input.remove());
        for (const [name, value] of [['tanggal_resign', tanggalResign], ['alasan_resign', alasanResign]]) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            input.dataset.resignValue = 'true';
            form.appendChild(input);
        }

        form.submit();
    }

    function clearTLFilter() {
        document.querySelectorAll('.tl-filter-check').forEach(c => c.checked = false);
        document.getElementById('tlFilterLabel').textContent = 'Semua TL';

        // Kembalikan urutan DOM ke awal
        const tbody = document.querySelector('tbody');
        originalOrder.forEach(row => tbody.appendChild(row));

        // Reset filteredRows ke semua rows
        filteredRows = [...originalOrder];

        renderPage(1);
    }

    function openEditModal(id, nama) {
        fetch('/karyawan/' + id + '/edit')
            .then(r => r.json())
            .then(data => {
                const k = data.karyawan;
                document.getElementById('editModalTitle').textContent = 'Edit — ' + k.nama;
                document.getElementById('edit_pin').value = k.pin;
                document.getElementById('edit_nama').value = k.nama;
                document.getElementById('edit_nip').value = k.nip ?? '';
                document.getElementById('edit_nik').value = k.nik ?? '';
                document.getElementById('edit_jk').value = k.jk ?? '';
                document.getElementById('edit_job_title').value = k.job_title ?? '';
                document.getElementById('edit_job_level').value = k.job_level ?? '';
                document.getElementById('edit_bagian').value = k.bagian ?? '';
                document.getElementById('edit_departemen').value = k.departemen ?? '';
                document.getElementById('edit_kategori_gaji').value = k.kategori_gaji ?? '';
                document.getElementById('edit_tl_id').value = k.tl_id ?? '';
                document.getElementById('editForm').action = '/karyawan/' + id;
                document.getElementById('editModal').classList.remove('hidden');
            });
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

    function openEditModal(id, nama) {
    fetch('/karyawan/' + id + '/edit')
        .then(r => r.json())
        .then(data => {
            const k = data.karyawan;
            document.getElementById('editModalTitle').textContent = 'Edit — ' + k.nama;
            document.getElementById('edit_pin').value = k.pin;
            document.getElementById('edit_nama').value = k.nama;
            document.getElementById('edit_nip').value = k.nip ?? '';
            document.getElementById('edit_nik').value = k.nik ?? '';
            // Field baru
            document.getElementById('edit_tempat_lahir').value = k.tempat_lahir ?? '';
            document.getElementById('edit_tanggal_lahir').value = k.tanggal_lahir ? k.tanggal_lahir.substring(0, 10) : '';
            document.getElementById('edit_alamat').value = k.alamat ?? '';
            document.getElementById('edit_no_hp').value = k.no_hp ?? '';
            document.getElementById('edit_jk').value = k.jk ?? '';
            document.getElementById('edit_job_title').value = k.job_title ?? '';
            document.getElementById('edit_job_level').value = k.job_level ?? '';
            document.getElementById('edit_bagian').value = k.bagian ?? '';
            document.getElementById('edit_departemen').value = k.departemen ?? '';
            document.getElementById('edit_kategori_gaji').value = k.kategori_gaji ?? '';
            // TL — set searchable combobox
            if (k.tl_id) {
                const tlName = data.tlMap.find(t => t.id == k.tl_id)?.nama || '';
                document.getElementById('edit_tl_search').value = tlName;
                document.getElementById('edit_tl_id').value = k.tl_id;
            } else {
                document.getElementById('edit_tl_search').value = '';
                document.getElementById('edit_tl_id').value = '';
            }
            document.getElementById('editForm').action = '/karyawan/' + id;
            document.getElementById('editModal').classList.remove('hidden');
        });
}
</script>
@endsection
