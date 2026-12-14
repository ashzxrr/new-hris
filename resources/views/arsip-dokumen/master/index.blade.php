@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-page-header
        title="Master Arsip Dokumen"
        subtitle="Kelola lemari, rak, dan kategori dokumen."
        :breadcrumb="[
            ['label' => 'Arsip Dokumen', 'url' => route('arsip-dokumen.master.index', ['jenis' => 'lokasi'])],
            ['label' => $title],
        ]"
    />

    <div class="flex flex-wrap gap-2 mb-5">
        @foreach(['lokasi' => 'Lokasi Lemari', 'rak' => 'Rak Arsip', 'kategori' => 'Kategori Dokumen'] as $tab => $label)
            <a href="{{ route('arsip-dokumen.master.index', ['jenis' => $tab]) }}"
                class="pbtn pbtn-sm {{ $jenis === $tab ? 'pbtn-primary' : 'pbtn-secondary' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 mb-5 text-sm text-red-700">
            <p class="font-medium mb-1">Periksa kembali data yang dimasukkan.</p>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl border border-[#E5E7EB] p-5 h-fit">
            <h2 class="text-sm font-semibold text-slate-800 mb-4">
                {{ $editing ? 'Ubah' : 'Tambah' }} {{ $title }}
            </h2>

            <form method="POST"
                action="{{ $editing
                    ? route('arsip-dokumen.master.update', ['jenis' => $jenis, 'id' => $editing->id])
                    : route('arsip-dokumen.master.store', ['jenis' => $jenis]) }}"
                class="space-y-3">
                @csrf
                @if($editing)
                    @method('PUT')
                @endif

                @if($jenis === 'rak')
                    <div>
                        <label for="lokasi_arsip_id" class="text-xs text-slate-500 mb-1 block">Lemari</label>
                        <select id="lokasi_arsip_id" name="lokasi_arsip_id" required
                            class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                            <option value="">Pilih lemari</option>
                            @foreach($locations as $location)
                                <option value="{{ $location->id }}" @selected(old('lokasi_arsip_id', $editing?->lokasi_arsip_id) == $location->id)>
                                    {{ $location->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('lokasi_arsip_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="no_rak" class="text-xs text-slate-500 mb-1 block">Nomor Rak</label>
                        <input id="no_rak" type="text" name="no_rak" value="{{ old('no_rak', $editing?->no_rak) }}" required
                            class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                        @error('no_rak') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div>
                        <label for="kode" class="text-xs text-slate-500 mb-1 block">Kode</label>
                        <input id="kode" type="text" name="kode" value="{{ old('kode', $editing?->kode) }}" required
                            class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                        @error('kode') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nama" class="text-xs text-slate-500 mb-1 block">Nama</label>
                        <input id="nama" type="text" name="nama" value="{{ old('nama', $editing?->nama) }}" required
                            class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                        @error('nama') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if($jenis !== 'kategori')
                    <div>
                        <label for="keterangan" class="text-xs text-slate-500 mb-1 block">Keterangan (opsional)</label>
                        <textarea id="keterangan" name="keterangan" rows="3"
                            class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">{{ old('keterangan', $editing?->keterangan) }}</textarea>
                        @error('keterangan') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="flex gap-2 pt-1">
                    <button type="submit" class="pbtn pbtn-primary">
                        {{ $editing ? 'Simpan Perubahan' : 'Tambah' }}
                    </button>
                    @if($editing)
                        <a href="{{ route('arsip-dokumen.master.index', ['jenis' => $jenis]) }}" class="pbtn pbtn-secondary">Batal</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="xl:col-span-2 bg-white rounded-2xl border border-[#E5E7EB] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-[12.5px] text-[#2F4156]">
                    <thead class="bg-[#EAF1F6] border-b border-[#C8D9E6]">
                        <tr>
                            @if($jenis === 'lokasi')
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Kode</th>
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Nama Lemari</th>
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Jumlah Rak</th>
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Keterangan</th>
                            @elseif($jenis === 'rak')
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Lemari</th>
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Nomor Rak</th>
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Jumlah Dokumen</th>
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Keterangan</th>
                            @else
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Kode</th>
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Nama Kategori</th>
                                <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Jumlah Dokumen</th>
                            @endif
                            <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="border-t border-[#EAF1F6]">
                        @forelse($rows as $row)
                            <tr class="border-b border-[#EAF1F6] last:border-0 hover:bg-[#F9FBFD] transition-colors">
                                @if($jenis === 'lokasi')
                                    <td class="px-4 py-3 font-mono text-[11px]">{{ $row->kode }}</td>
                                    <td class="px-4 py-3 font-medium">{{ $row->nama }}</td>
                                    <td class="px-4 py-3">{{ $row->rak_count }}</td>
                                    <td class="px-4 py-3 text-[#567C8D]">{{ $row->keterangan ?: '-' }}</td>
                                @elseif($jenis === 'rak')
                                    <td class="px-4 py-3">{{ $row->lokasiArsip->nama }}</td>
                                    <td class="px-4 py-3 font-medium">{{ $row->no_rak }}</td>
                                    <td class="px-4 py-3">{{ $row->dokumen_count }}</td>
                                    <td class="px-4 py-3 text-[#567C8D]">{{ $row->keterangan ?: '-' }}</td>
                                @else
                                    <td class="px-4 py-3 font-mono text-[11px]">{{ $row->kode }}</td>
                                    <td class="px-4 py-3 font-medium">{{ $row->nama }}</td>
                                    <td class="px-4 py-3">{{ $row->dokumen_count }}</td>
                                @endif
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('arsip-dokumen.master.edit', ['jenis' => $jenis, 'id' => $row->id]) }}"
                                            class="pbtn pbtn-secondary pbtn-sm">Edit</a>
                                        <form method="POST"
                                            action="{{ route('arsip-dokumen.master.destroy', ['jenis' => $jenis, 'id' => $row->id]) }}"
                                            onsubmit="return confirm('Hapus data master ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="pbtn pbtn-danger pbtn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $jenis === 'kategori' ? 4 : 5 }}" class="px-4 py-8 text-center text-sm text-slate-400">
                                    Belum ada {{ strtolower($title) }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($rows->hasPages())
                <div class="p-4 border-t border-[#EAF1F6]">{{ $rows->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
