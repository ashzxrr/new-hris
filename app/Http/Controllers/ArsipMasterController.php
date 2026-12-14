<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use App\Models\KategoriDokumen;
use App\Models\LokasiArsip;
use App\Models\RakArsip;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArsipMasterController extends Controller
{
    public function index(string $jenis): View
    {
        return $this->masterIndex($jenis);
    }

    public function edit(string $jenis, int $id): View
    {
        return $this->masterIndex($jenis, $this->findRecord($jenis, $id));
    }

    public function store(Request $request, string $jenis): RedirectResponse
    {
        $validated = $this->validateData($request, $jenis);

        match ($jenis) {
            'lokasi' => LokasiArsip::create($validated),
            'rak' => RakArsip::create($validated),
            'kategori' => KategoriDokumen::create($validated),
        };

        return $this->redirectToIndex($jenis, 'Data master berhasil ditambahkan.');
    }

    public function update(Request $request, string $jenis, int $id): RedirectResponse
    {
        $record = $this->findRecord($jenis, $id);
        $record->update($this->validateData($request, $jenis, $id));

        return $this->redirectToIndex($jenis, 'Data master berhasil diperbarui.');
    }

    public function destroy(string $jenis, int $id): RedirectResponse
    {
        $record = $this->findRecord($jenis, $id);
        $hasDependents = match ($jenis) {
            'lokasi' => RakArsip::query()->where('lokasi_arsip_id', $id)->exists(),
            'rak' => Dokumen::withTrashed()->where('rak_arsip_id', $id)->exists(),
            'kategori' => Dokumen::withTrashed()->where('kategori_dokumen_id', $id)->exists(),
        };

        if ($hasDependents) {
            return back()->with('error', 'Data tidak dapat dihapus karena masih digunakan.');
        }

        $record->delete();

        return $this->redirectToIndex($jenis, 'Data master berhasil dihapus.');
    }

    private function masterIndex(string $jenis, ?Model $editing = null): View
    {
        $this->ensureValidType($jenis);

        $rows = match ($jenis) {
            'lokasi' => LokasiArsip::query()->withCount('rak')->orderBy('nama')->paginate(15),
            'rak' => RakArsip::query()->with('lokasiArsip')->withCount('dokumen')->orderBy('no_rak')->paginate(15),
            'kategori' => KategoriDokumen::query()->withCount('dokumen')->orderBy('nama')->paginate(15),
        };

        $locations = $jenis === 'rak'
            ? LokasiArsip::query()->orderBy('nama')->get(['id', 'nama'])
            : collect();

        $title = match ($jenis) {
            'lokasi' => 'Lokasi Lemari',
            'rak' => 'Rak Arsip',
            'kategori' => 'Kategori Dokumen',
        };

        return view('arsip-dokumen.master.index', compact('jenis', 'rows', 'locations', 'editing', 'title'));
    }

    private function validateData(Request $request, string $jenis, ?int $id = null): array
    {
        $this->ensureValidType($jenis);

        return match ($jenis) {
            'lokasi' => $request->validate([
                'kode' => ['required', 'string', 'max:255', Rule::unique('lokasi_arsip', 'kode')->ignore($id)],
                'nama' => ['required', 'string', 'max:255'],
                'keterangan' => ['nullable', 'string', 'max:5000'],
            ]),
            'rak' => $request->validate([
                'lokasi_arsip_id' => ['required', 'integer', 'exists:lokasi_arsip,id'],
                'no_rak' => ['required', 'string', 'max:255'],
                'keterangan' => ['nullable', 'string', 'max:5000'],
            ]),
            'kategori' => $request->validate([
                'kode' => ['required', 'string', 'max:255'],
                'nama' => ['required', 'string', 'max:255'],
            ]),
        };
    }

    private function findRecord(string $jenis, int $id): Model
    {
        $this->ensureValidType($jenis);

        return match ($jenis) {
            'lokasi' => LokasiArsip::query()->findOrFail($id),
            'rak' => RakArsip::query()->findOrFail($id),
            'kategori' => KategoriDokumen::query()->findOrFail($id),
        };
    }

    private function ensureValidType(string $jenis): void
    {
        abort_unless(in_array($jenis, ['lokasi', 'rak', 'kategori'], true), 404);
    }

    private function redirectToIndex(string $jenis, string $message): RedirectResponse
    {
        return redirect()
            ->route('arsip-dokumen.master.index', ['jenis' => $jenis])
            ->with('success', $message);
    }
}
