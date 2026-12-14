@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-page-header
        title="Arsip Dokumen"
        subtitle="Pencatatan dan penyimpanan dokumen penting perusahaan."
        :breadcrumb="[['label' => 'Arsip Dokumen']]"
    >
        <x-slot:actions>
            <a href="{{ route('arsip-dokumen.export', request()->only(['search', 'kategori_dokumen_id', 'lokasi_arsip_id', 'rak_arsip_id', 'hardcopy', 'softcopy'])) }}"
                class="pbtn pbtn-secondary">
                Export Excel
            </a>
            <a href="{{ route('arsip-dokumen.master.index', ['jenis' => 'lokasi']) }}" class="pbtn pbtn-secondary">
                Master Arsip
            </a>
            <a href="{{ route('arsip-dokumen.create') }}" class="pbtn pbtn-primary">
                Tambah Dokumen
            </a>
        </x-slot:actions>
    </x-page-header>

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('arsip-dokumen.index') }}"
        class="bg-white rounded-[11px] border border-[#C8D9E6] p-4 mb-5 shadow-[0_1px_4px_rgba(47,65,86,.06)]">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 items-end">
            <div>
                <label for="filter-search">Cari judul atau nomor dokumen</label>
                <input id="filter-search" type="text" name="search" value="{{ $search }}" placeholder="Judul atau nomor">
            </div>
            <div>
                <label for="filter-kategori">Kategori</label>
                <select id="filter-kategori" name="kategori_dokumen_id">
                    <option value="">Semua Kategori</option>
                    @foreach($kategori as $item)
                        <option value="{{ $item->id }}" @selected(($filters['kategori_dokumen_id'] ?? '') == $item->id)>
                            {{ $item->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-lokasi">Lemari</label>
                <select id="filter-lokasi" name="lokasi_arsip_id">
                    <option value="">Semua Lemari</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" @selected(($filters['lokasi_arsip_id'] ?? '') == $location->id)>
                            {{ $location->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-rak">Rak</label>
                <select id="filter-rak" name="rak_arsip_id">
                    <option value="">Semua Rak</option>
                    @foreach($raks as $rak)
                        <option value="{{ $rak->id }}" @selected(($filters['rak_arsip_id'] ?? '') == $rak->id)>
                            {{ $rak->lokasiArsip->nama }} / Rak {{ $rak->no_rak }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-hardcopy">Hardcopy</label>
                <select id="filter-hardcopy" name="hardcopy">
                    <option value="">Semua</option>
                    <option value="1" @selected(($filters['hardcopy'] ?? '') === '1')>Ada hardcopy</option>
                    <option value="0" @selected(($filters['hardcopy'] ?? '') === '0')>Tidak ada hardcopy</option>
                </select>
            </div>
            <div>
                <label for="filter-softcopy">Softcopy</label>
                <select id="filter-softcopy" name="softcopy">
                    <option value="">Semua</option>
                    <option value="1" @selected(($filters['softcopy'] ?? '') === '1')>Ada softcopy</option>
                    <option value="0" @selected(($filters['softcopy'] ?? '') === '0')>Tidak ada softcopy</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="pbtn pbtn-primary pbtn-sm">Terapkan</button>
                <a href="{{ route('arsip-dokumen.index') }}" class="pbtn pbtn-secondary pbtn-sm">Reset</a>
            </div>
        </div>
    </form>

    <div class="bg-white rounded-[11px] border border-[#C8D9E6] overflow-hidden shadow-[0_1px_4px_rgba(47,65,86,.06)]">
        <div class="overflow-x-auto">
            <table class="w-full text-[12.5px] text-[#2F4156]">
                <thead class="bg-[#EAF1F6] border-b border-[#C8D9E6]">
                    <tr>
                        <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Nomor / Judul</th>
                        <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Kategori</th>
                        <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Tanggal Dokumen</th>
                        <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Tanggal Kadaluarsa</th>
                        <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Hardcopy</th>
                        <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Softcopy</th>
                        <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Aksi</th>
                    </tr>
                </thead>
                <tbody class="border-t border-[#EAF1F6]">
                    @forelse($dokumen as $item)
                        <tr class="border-b border-[#EAF1F6] last:border-0 hover:bg-[#F9FBFD] transition-colors">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $item->judul }}</div>
                                <div class="text-[11px] text-[#567C8D]">{{ $item->no_dokumen ?: 'Tanpa nomor' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-[10px] bg-[#EAF1F6] text-[#2F4156] px-2 py-0.5 rounded-full font-medium">{{ $item->kategori->nama }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $item->tanggal_dokumen?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $item->tanggal_kadaluarsa?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @if($item->ada_hardcopy && $item->rak)
                                    {{ $item->rak->lokasiArsip->nama }} / Rak {{ $item->rak->no_rak }}{{ $item->no_map ? ' / Map '.$item->no_map : '' }}
                                @elseif($item->ada_hardcopy)
                                    <span class="text-amber-700">Lokasi belum ditentukan</span>
                                @else
                                    <span class="text-slate-400">Tidak ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($item->files_count > 0)
                                    <span class="badge-success">{{ $item->files_count }} file</span>
                                @else
                                    <span class="text-slate-400">Tidak ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('arsip-dokumen.show', $item->id) }}" class="pbtn pbtn-secondary pbtn-sm">Detail</a>
                                    <a href="{{ route('arsip-dokumen.edit', $item->id) }}" class="pbtn pbtn-secondary pbtn-sm">Edit</a>
                                    <form method="POST" action="{{ route('arsip-dokumen.destroy', $item->id) }}"
                                        onsubmit="return confirm('Hapus dokumen ini? File fisik tetap disimpan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="pbtn pbtn-danger pbtn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada dokumen arsip.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($dokumen->hasPages())
            <div class="p-4 border-t border-[#EAF1F6]">{{ $dokumen->links() }}</div>
        @endif
    </div>
</div>
@endsection
