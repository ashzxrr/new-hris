@extends('layouts.app')

@section('content')
<div class="w-full">
    <x-page-header
        :title="$dokumen->judul"
        subtitle="Detail arsip dokumen."
        :breadcrumb="[
            ['label' => 'Arsip Dokumen', 'url' => route('arsip-dokumen.index')],
            ['label' => $dokumen->judul],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('arsip-dokumen.index') }}" class="pbtn pbtn-secondary">Kembali</a>
            <a href="{{ route('arsip-dokumen.edit', $dokumen->id) }}" class="pbtn pbtn-primary">Ubah Dokumen</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        <section class="bg-white rounded-2xl border border-[#E5E7EB] p-5">
            <h2 class="text-sm font-semibold text-slate-800 mb-4">Informasi Dokumen</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">
                <div>
                    <dt class="text-xs text-slate-400 mb-1">Nomor Dokumen</dt>
                    <dd class="text-sm text-slate-700">{{ $dokumen->no_dokumen ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400 mb-1">Kategori</dt>
                    <dd class="text-sm text-slate-700">{{ $dokumen->kategori->nama }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400 mb-1">Tanggal Dokumen</dt>
                    <dd class="text-sm text-slate-700">{{ $dokumen->tanggal_dokumen?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400 mb-1">Tanggal Kadaluarsa</dt>
                    <dd class="text-sm text-slate-700">{{ $dokumen->tanggal_kadaluarsa?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400 mb-1">Penerbit</dt>
                    <dd class="text-sm text-slate-700">{{ $dokumen->penerbit ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400 mb-1">Dibuat Oleh</dt>
                    <dd class="text-sm text-slate-700">{{ $dokumen->creator->name }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-400 mb-1">Lokasi Hardcopy</dt>
                    <dd class="text-sm text-slate-700">
                        @if($dokumen->ada_hardcopy && $dokumen->rak)
                            {{ $dokumen->rak->lokasiArsip->nama }} / Rak {{ $dokumen->rak->no_rak }}{{ $dokumen->no_map ? ' / Map '.$dokumen->no_map : '' }}
                        @elseif($dokumen->ada_hardcopy)
                            Lokasi belum ditentukan
                        @else
                            Tidak ada
                        @endif
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-400 mb-1">Keterangan</dt>
                    <dd class="text-sm text-slate-700 whitespace-pre-line">{{ $dokumen->keterangan ?: '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-400 mb-1">Dibuat</dt>
                    <dd class="text-sm text-slate-700">{{ $dokumen->created_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                </div>
            </dl>
        </section>

        <section class="bg-white rounded-2xl border border-[#E5E7EB] p-5">
            <h2 class="text-sm font-semibold text-slate-800 mb-4">File Softcopy</h2>
            @forelse($dokumen->files as $file)
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EAF1F6] last:border-0 py-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-700 truncate">{{ $file->nama_file }}</p>
                        <p class="text-[11px] text-slate-400">
                            {{ number_format($file->ukuran / 1024, 1) }} KB ·
                            Diunggah {{ $file->created_at?->format('d/m/Y H:i') ?? '-' }} oleh {{ $file->uploader->name }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <a target="_blank" rel="noopener"
                            href="{{ route('arsip-dokumen.files.preview', ['dokumen' => $dokumen->id, 'file' => $file->id]) }}"
                            class="pbtn pbtn-secondary pbtn-sm">Preview</a>
                        <a href="{{ route('arsip-dokumen.files.download', ['dokumen' => $dokumen->id, 'file' => $file->id]) }}"
                            class="pbtn pbtn-secondary pbtn-sm">Download</a>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-400">Belum ada file softcopy.</p>
            @endforelse
        </section>

        <section class="xl:col-span-2 bg-white rounded-2xl border border-[#E5E7EB] p-5">
            <h2 class="text-sm font-semibold text-slate-800 mb-4">Riwayat Dokumen</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-[12.5px] text-[#2F4156]">
                    <thead class="bg-[#EAF1F6] border-b border-[#C8D9E6]">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Waktu</th>
                            <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Pengguna</th>
                            <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Aksi</th>
                            <th class="px-4 py-3 text-left text-[11px] font-medium text-[#567C8D] uppercase tracking-wide">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="border-t border-[#EAF1F6]">
                        @forelse($dokumen->logs as $log)
                            <tr class="border-b border-[#EAF1F6] last:border-0">
                                <td class="px-4 py-3">{{ $log->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $log->user->name }}</td>
                                <td class="px-4 py-3">
                                    <span class="text-[10px] bg-[#EAF1F6] text-[#2F4156] px-2 py-0.5 rounded-full font-medium">
                                        {{ ucfirst($log->aksi) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-[#567C8D]">{{ $log->keterangan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-sm text-slate-400">Belum ada riwayat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection
