@extends('layouts.app')

@section('content')
<div class="max-w-3xl">
    <div class="mb-5">
        <h1 class="text-xl font-semibold text-[#2F4156]">{{ $periode ? 'Ubah Periode KPI' : 'Tambah Periode KPI' }}</h1>
        <p class="text-xs text-[#567C8D] mt-1">Lengkapi nama dan rentang tanggal periode.</p>
    </div>

    <form method="POST" action="{{ $periode ? route('kpi.periode.update', $periode) : route('kpi.periode.store') }}" class="form-card">
        @csrf
        @if($periode)
            @method('PUT')
        @endif

        @if($errors->any())
            <div class="mb-5 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="form-group">
            <label for="nama">Nama Periode</label>
            <input id="nama" type="text" name="nama" value="{{ old('nama', $periode?->nama) }}" maxlength="100" required placeholder="Contoh: KPI Semester 1 2026">
            @error('nama') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="form-group">
                <label for="tanggal_mulai">Tanggal Mulai</label>
                <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $periode?->tanggal_mulai?->format('Y-m-d')) }}" required>
                @error('tanggal_mulai') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-group">
                <label for="tanggal_selesai">Tanggal Selesai</label>
                <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $periode?->tanggal_selesai?->format('Y-m-d')) }}" required>
                @error('tanggal_selesai') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-[#EAF1F6] pt-4">
            <a href="{{ route('kpi.periode.index') }}" class="pbtn pbtn-secondary">Batal</a>
            <button type="submit" class="pbtn pbtn-primary">{{ $periode ? 'Simpan Perubahan' : 'Simpan Periode' }}</button>
        </div>
    </form>
</div>
@endsection
