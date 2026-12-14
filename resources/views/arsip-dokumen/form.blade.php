@extends('layouts.app')

@section('content')
@php
    $selectedLocationId = old('lokasi_arsip_id', $dokumen?->rak?->lokasi_arsip_id);
    $selectedRackId = old('rak_arsip_id', $dokumen?->rak_arsip_id);
@endphp

<div class="w-full">
    <x-page-header
        :title="$dokumen ? 'Ubah Dokumen' : 'Tambah Dokumen'"
        subtitle="Lengkapi informasi dokumen dan unggah file pendukung."
        :breadcrumb="[
            ['label' => 'Arsip Dokumen', 'url' => route('arsip-dokumen.index')],
            ['label' => $dokumen ? 'Ubah Dokumen' : 'Tambah Dokumen'],
        ]"
    />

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

    <div class="bg-white rounded-2xl border border-[#E5E7EB] p-6">
        <form method="POST"
            action="{{ $dokumen ? route('arsip-dokumen.update', $dokumen->id) : route('arsip-dokumen.store') }}"
            enctype="multipart/form-data">
            @csrf
            @if($dokumen)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="judul" class="text-xs text-slate-500 mb-1 block">Judul Dokumen <span class="text-red-600">*</span></label>
                    <input id="judul" type="text" name="judul" value="{{ old('judul', $dokumen?->judul) }}" required
                        class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                    @error('judul') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="no_dokumen" class="text-xs text-slate-500 mb-1 block">Nomor Dokumen (opsional)</label>
                    <input id="no_dokumen" type="text" name="no_dokumen" value="{{ old('no_dokumen', $dokumen?->no_dokumen) }}"
                        class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                    @error('no_dokumen') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="kategori_dokumen_id" class="text-xs text-slate-500 mb-1 block">Kategori <span class="text-red-600">*</span></label>
                    <select id="kategori_dokumen_id" name="kategori_dokumen_id" required
                        class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                        <option value="">Pilih kategori</option>
                        @foreach($kategori as $item)
                            <option value="{{ $item->id }}" @selected(old('kategori_dokumen_id', $dokumen?->kategori_dokumen_id) == $item->id)>
                                {{ $item->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('kategori_dokumen_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="penerbit" class="text-xs text-slate-500 mb-1 block">Penerbit (opsional)</label>
                    <input id="penerbit" type="text" name="penerbit" value="{{ old('penerbit', $dokumen?->penerbit) }}"
                        class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                    @error('penerbit') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tanggal_dokumen" class="text-xs text-slate-500 mb-1 block">Tanggal Dokumen (opsional)</label>
                    <input id="tanggal_dokumen" type="date" name="tanggal_dokumen"
                        value="{{ old('tanggal_dokumen', $dokumen?->tanggal_dokumen?->format('Y-m-d')) }}"
                        class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                    @error('tanggal_dokumen') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tanggal_kadaluarsa" class="text-xs text-slate-500 mb-1 block">Tanggal Kadaluarsa (opsional)</label>
                    <input id="tanggal_kadaluarsa" type="date" name="tanggal_kadaluarsa"
                        value="{{ old('tanggal_kadaluarsa', $dokumen?->tanggal_kadaluarsa?->format('Y-m-d')) }}"
                        class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                    @error('tanggal_kadaluarsa') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="keterangan" class="text-xs text-slate-500 mb-1 block">Keterangan (opsional)</label>
                    <textarea id="keterangan" name="keterangan" rows="3"
                        class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">{{ old('keterangan', $dokumen?->keterangan) }}</textarea>
                    @error('keterangan') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input id="ada_hardcopy" type="checkbox" name="ada_hardcopy" value="1"
                            @checked(old('ada_hardcopy', $dokumen?->ada_hardcopy))
                            class="rounded border-[#C8D9E6] text-[#2F4156] focus:ring-[#567C8D]/30">
                        <span>Ada hardcopy</span>
                    </label>
                    @error('ada_hardcopy') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                    <div id="hardcopy-fields" class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-3">
                        <div>
                            <label for="lokasi_arsip_id" class="text-xs text-slate-500 mb-1 block">Lemari</label>
                            <select id="lokasi_arsip_id" name="lokasi_arsip_id"
                                class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                                <option value="">Pilih lemari</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}" @selected($selectedLocationId == $location->id)>
                                        {{ $location->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('lokasi_arsip_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="rak_arsip_id" class="text-xs text-slate-500 mb-1 block">Rak</label>
                            <select id="rak_arsip_id" name="rak_arsip_id"
                                class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                                <option value="">Pilih rak</option>
                                @foreach($raks as $rak)
                                    <option value="{{ $rak->id }}" data-lokasi-id="{{ $rak->lokasi_arsip_id }}"
                                        @selected($selectedRackId == $rak->id)>
                                        {{ $rak->no_rak }} — {{ $rak->lokasiArsip->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('rak_arsip_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="no_map" class="text-xs text-slate-500 mb-1 block">No. Map</label>
                            <input id="no_map" type="text" name="no_map" value="{{ old('no_map', $dokumen?->no_map) }}"
                                class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                            @error('no_map') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label for="files" class="text-xs text-slate-500 mb-1 block">File Softcopy (PDF, JPG, PNG; maks. 10 MB per file)</label>
                    <input id="files" type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full px-3 py-2 text-[13px] text-[#2F4156] bg-white border border-[#C8D9E6] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#567C8D]/30 focus:border-[#567C8D]">
                    @error('files') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @error('files.*') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            @if($dokumen?->files?->isNotEmpty())
                <div class="mt-6 border-t border-[#EAF1F6] pt-4">
                    <h2 class="text-sm font-semibold text-slate-800 mb-3">File yang sudah tersimpan</h2>
                    <div class="space-y-2">
                        @foreach($dokumen->files as $file)
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[#E5E7EB] px-3 py-2">
                                <div class="min-w-0">
                                    <p class="text-sm text-slate-700 truncate">{{ $file->nama_file }}</p>
                                    <p class="text-[11px] text-slate-400">{{ number_format($file->ukuran / 1024, 1) }} KB</p>
                                </div>
                                <div class="flex gap-2">
                                    <a target="_blank" rel="noopener"
                                        href="{{ route('arsip-dokumen.files.preview', ['dokumen' => $dokumen->id, 'file' => $file->id]) }}"
                                        class="pbtn pbtn-secondary pbtn-sm">Preview</a>
                                    <a href="{{ route('arsip-dokumen.files.download', ['dokumen' => $dokumen->id, 'file' => $file->id]) }}"
                                        class="pbtn pbtn-secondary pbtn-sm">Download</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex gap-2 justify-end border-t border-[#EAF1F6] mt-6 pt-4">
                <a href="{{ route('arsip-dokumen.index') }}" class="pbtn pbtn-secondary">Batal</a>
                <button type="submit" class="pbtn pbtn-primary">
                    {{ $dokumen ? 'Simpan Perubahan' : 'Simpan Dokumen' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const hardcopyCheckbox = document.getElementById('ada_hardcopy');
        const hardcopyFields = document.getElementById('hardcopy-fields');
        const locationSelect = document.getElementById('lokasi_arsip_id');
        const rackSelect = document.getElementById('rak_arsip_id');

        function updateHardcopyFields() {
            const enabled = hardcopyCheckbox.checked;
            hardcopyFields.classList.toggle('hidden', !enabled);
            locationSelect.required = enabled;
            rackSelect.required = enabled;
            rackSelect.disabled = !enabled || !locationSelect.value;

            Array.from(rackSelect.options).forEach(function (option) {
                if (!option.value) return;
                option.hidden = option.dataset.lokasiId !== locationSelect.value;
            });

            const selectedRack = rackSelect.selectedOptions[0];
            if (selectedRack?.dataset.lokasiId !== locationSelect.value) {
                rackSelect.value = '';
            }
        }

        hardcopyCheckbox.addEventListener('change', updateHardcopyFields);
        locationSelect.addEventListener('change', updateHardcopyFields);
        updateHardcopyFields();
    });
</script>
@endpush
