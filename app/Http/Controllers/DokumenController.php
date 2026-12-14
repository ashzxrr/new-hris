<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use App\Models\DokumenFile;
use App\Models\DokumenLog;
use App\Models\KategoriDokumen;
use App\Models\LokasiArsip;
use App\Models\RakArsip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DokumenController extends Controller
{
    public function index(Request $request): View
    {
        [$query, $filters, $search] = $this->filteredDocumentsQuery($request);

        $dokumen = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $kategori = KategoriDokumen::query()->orderBy('nama')->get();
        $locations = LokasiArsip::query()->orderBy('nama')->get();
        $raks = RakArsip::query()->with('lokasiArsip')->orderBy('lokasi_arsip_id')->orderBy('no_rak')->get();

        return view('arsip-dokumen.index', compact('dokumen', 'kategori', 'locations', 'raks', 'filters', 'search'));
    }

    public function export(Request $request): StreamedResponse
    {
        [$query] = $this->filteredDocumentsQuery($request);
        $records = $query->orderByDesc('created_at')->get();

        $headings = [
            'Nomor Dokumen',
            'Judul',
            'Kategori',
            'Tanggal Dokumen',
            'Tanggal Kadaluarsa',
            'Penerbit',
            'Keterangan',
            'Ada Hardcopy',
            'Lokasi Hardcopy',
            'No. Map',
            'Ada Softcopy',
            'Jumlah File',
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Arsip Dokumen');
        $lastColumn = Coordinate::stringFromColumnIndex(count($headings));

        foreach ($headings as $index => $heading) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValueExplicit("{$column}1", $heading, DataType::TYPE_STRING);
        }

        foreach ($records as $rowIndex => $item) {
            $lokasiHardcopy = '-';
            if ($item->ada_hardcopy && $item->rak) {
                $lokasiHardcopy = $item->rak->lokasiArsip->nama.' / Rak '.$item->rak->no_rak;
                if ($item->no_map) {
                    $lokasiHardcopy .= ' / Map '.$item->no_map;
                }
            } elseif ($item->ada_hardcopy) {
                $lokasiHardcopy = 'Lokasi belum ditentukan';
            }

            $values = [
                $item->no_dokumen ?: '-',
                $item->judul,
                $item->kategori->nama,
                $item->tanggal_dokumen?->format('d/m/Y') ?? '-',
                $item->tanggal_kadaluarsa?->format('d/m/Y') ?? '-',
                $item->penerbit ?: '-',
                $item->keterangan ?: '-',
                $item->ada_hardcopy ? 'Ya' : 'Tidak',
                $lokasiHardcopy,
                $item->no_map ?: '-',
                $item->files_count > 0 ? 'Ya' : 'Tidak',
                $item->files_count,
            ];

            foreach ($values as $index => $value) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $type = is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING;
                $sheet->setCellValueExplicit($column.($rowIndex + 2), $value, $type);
            }
        }

        $lastRow = $records->count() + 1;
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$lastColumn}1")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFEAF1F6');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");
        $sheet->getStyle("A2:{$lastColumn}{$lastRow}")
            ->getAlignment()
            ->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle("G2:G{$lastRow}")->getAlignment()->setWrapText(true);

        foreach ([18, 38, 22, 18, 18, 24, 50, 16, 32, 14, 16, 14] as $index => $width) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index + 1))->setWidth($width);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'Daftar_Arsip_Dokumen_'.now()->format('Ymd_His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function show(int $dokumen): View
    {
        $record = Dokumen::query()
            ->with([
                'kategori',
                'creator',
                'rak.lokasiArsip',
                'files.uploader',
                'logs' => fn ($query) => $query->with('user')->orderByDesc('created_at'),
            ])
            ->findOrFail($dokumen);

        return view('arsip-dokumen.show', ['dokumen' => $record]);
    }

    public function create(): View
    {
        return $this->formView();
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $uploads] = $this->validatedInput($request);
        $storedPaths = [];

        try {
            DB::transaction(function () use ($data, $uploads, &$storedPaths): void {
                $dokumen = Dokumen::create([
                    ...$data,
                    'created_by' => Auth::guard('admin')->id(),
                ]);

                $this->storeUploads($dokumen, $uploads, $storedPaths);
                $this->writeLog($dokumen, 'tambah', 'Dokumen baru ditambahkan.');
            });
        } catch (Throwable $exception) {
            $this->removeStoredFiles($storedPaths, $exception);

            throw $exception;
        }

        return redirect()
            ->route('arsip-dokumen.index')
            ->with('success', 'Dokumen berhasil ditambahkan.');
    }

    public function edit(int $dokumen): View
    {
        $record = Dokumen::query()->with(['files', 'rak'])->findOrFail($dokumen);

        return $this->formView($record);
    }

    public function update(Request $request, int $dokumen): RedirectResponse
    {
        $record = Dokumen::query()->findOrFail($dokumen);
        [$data, $uploads] = $this->validatedInput($request);
        $storedPaths = [];

        try {
            DB::transaction(function () use ($record, $data, $uploads, &$storedPaths): void {
                $record->update($data);
                $this->storeUploads($record, $uploads, $storedPaths);
                $this->writeLog($record, 'ubah', 'Dokumen diperbarui.');
            });
        } catch (Throwable $exception) {
            $this->removeStoredFiles($storedPaths, $exception);

            throw $exception;
        }

        return redirect()
            ->route('arsip-dokumen.index')
            ->with('success', 'Dokumen berhasil diperbarui.');
    }

    public function destroy(int $dokumen): RedirectResponse
    {
        $record = Dokumen::query()->findOrFail($dokumen);

        DB::transaction(function () use ($record): void {
            $this->writeLog($record, 'hapus', 'Dokumen dihapus secara soft delete.');
            $record->delete();
        });

        return redirect()
            ->route('arsip-dokumen.index')
            ->with('success', 'Dokumen berhasil dihapus.');
    }

    public function previewFile(int $dokumen, int $file): StreamedResponse
    {
        $fileRecord = $this->findFile($dokumen, $file);

        abort_unless(
            in_array($fileRecord->mime, ['application/pdf', 'image/jpeg', 'image/png'], true),
            404
        );

        return Storage::disk('local')->response(
            $fileRecord->path,
            $fileRecord->nama_file,
            [
                'Content-Type' => $fileRecord->mime,
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }

    public function downloadFile(int $dokumen, int $file): StreamedResponse
    {
        $fileRecord = $this->findFile($dokumen, $file);
        $this->writeLog($fileRecord->dokumen, 'download', "File {$fileRecord->nama_file} diunduh.");

        return Storage::disk('local')->download(
            $fileRecord->path,
            $fileRecord->nama_file,
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    private function formView(?Dokumen $dokumen = null): View
    {
        $kategori = KategoriDokumen::query()->orderBy('nama')->get();
        $locations = LokasiArsip::query()->orderBy('nama')->get();
        $raks = RakArsip::query()
            ->with('lokasiArsip')
            ->orderBy('lokasi_arsip_id')
            ->orderBy('no_rak')
            ->get();

        return view('arsip-dokumen.form', compact('dokumen', 'kategori', 'locations', 'raks'));
    }

    private function filteredDocumentsQuery(Request $request): array
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'kategori_dokumen_id' => ['nullable', 'integer', 'exists:kategori_dokumen,id'],
            'lokasi_arsip_id' => ['nullable', 'integer', 'exists:lokasi_arsip,id'],
            'rak_arsip_id' => ['nullable', 'integer', 'exists:rak_arsip,id'],
            'hardcopy' => ['nullable', Rule::in(['1', '0'])],
            'softcopy' => ['nullable', Rule::in(['1', '0'])],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        $query = Dokumen::query()
            ->with(['kategori', 'rak.lokasiArsip'])
            ->withCount('files')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('judul', 'like', "%{$search}%")
                        ->orWhere('no_dokumen', 'like', "%{$search}%");
                });
            })
            ->when(
                ! empty($filters['kategori_dokumen_id']),
                fn (Builder $query) => $query->where('kategori_dokumen_id', $filters['kategori_dokumen_id'])
            )
            ->when(
                ! empty($filters['lokasi_arsip_id']),
                fn (Builder $query) => $query->whereHas('rak', fn (Builder $rak) => $rak->where('lokasi_arsip_id', $filters['lokasi_arsip_id']))
            )
            ->when(
                ! empty($filters['rak_arsip_id']),
                fn (Builder $query) => $query->where('rak_arsip_id', $filters['rak_arsip_id'])
            )
            ->when(
                ($filters['hardcopy'] ?? null) === '1',
                fn (Builder $query) => $query->where('ada_hardcopy', true)
            )
            ->when(
                ($filters['hardcopy'] ?? null) === '0',
                fn (Builder $query) => $query->where('ada_hardcopy', false)
            )
            ->when(
                ($filters['softcopy'] ?? null) === '1',
                fn (Builder $query) => $query->whereHas('files')
            )
            ->when(
                ($filters['softcopy'] ?? null) === '0',
                fn (Builder $query) => $query->whereDoesntHave('files')
            );

        return [$query, $filters, $search];
    }

    private function validatedInput(Request $request): array
    {
        $validated = $request->validate([
            'no_dokumen' => ['nullable', 'string', 'max:255'],
            'judul' => ['required', 'string', 'max:255'],
            'kategori_dokumen_id' => ['required', 'integer', 'exists:kategori_dokumen,id'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'tanggal_kadaluarsa' => ['nullable', 'date'],
            'penerbit' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'ada_hardcopy' => ['nullable', 'boolean'],
            'lokasi_arsip_id' => [
                'exclude_unless:ada_hardcopy,1',
                'required',
                'integer',
                'exists:lokasi_arsip,id',
            ],
            'rak_arsip_id' => [
                'exclude_unless:ada_hardcopy,1',
                'required',
                Rule::exists('rak_arsip', 'id')
                    ->where('lokasi_arsip_id', $request->input('lokasi_arsip_id')),
            ],
            'no_map' => ['nullable', 'string', 'max:255'],
            'files' => ['nullable', 'array'],
            'files.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
                function (string $attribute, mixed $file, \Closure $fail): void {
                    if (! $file instanceof UploadedFile) {
                        return;
                    }

                    if (strlen(basename(str_replace('\\', '/', $file->getClientOriginalName()))) > 255) {
                        $fail('Nama file tidak boleh lebih dari 255 byte.');
                    }
                },
            ],
        ]);

        $hasHardcopy = $request->boolean('ada_hardcopy');
        $uploads = $validated['files'] ?? [];
        unset($validated['files'], $validated['lokasi_arsip_id']);

        $validated['ada_hardcopy'] = $hasHardcopy;
        $validated['rak_arsip_id'] = $hasHardcopy ? $validated['rak_arsip_id'] : null;
        $validated['no_map'] = $hasHardcopy ? ($validated['no_map'] ?? null) : null;

        return [$validated, $uploads];
    }

    private function storeUploads(Dokumen $dokumen, array $uploads, array &$storedPaths): void
    {
        $uploadedBy = Auth::guard('admin')->id();

        foreach ($uploads as $file) {
            $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
            $mime = $file->getMimeType();

            if (! $mime) {
                throw new RuntimeException('Tipe file tidak dapat ditentukan.');
            }

            $extension = Str::lower($file->guessExtension() ?: $file->getClientOriginalExtension());
            $path = Storage::disk('local')->putFileAs('dokumen', $file, Str::uuid().'.'.$extension);

            if (! is_string($path) || $path === '') {
                throw new RuntimeException("File {$originalName} gagal disimpan.");
            }

            $storedPaths[] = $path;

            $dokumen->files()->create([
                'nama_file' => $originalName,
                'path' => $path,
                'mime' => $mime,
                'ukuran' => $file->getSize(),
                'uploaded_by' => $uploadedBy,
            ]);
        }
    }

    private function findFile(int $dokumenId, int $fileId): DokumenFile
    {
        Dokumen::query()->findOrFail($dokumenId);

        $file = DokumenFile::query()
            ->where('dokumen_id', $dokumenId)
            ->findOrFail($fileId);

        abort_unless(str_starts_with($file->path, 'dokumen/'), 404);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return $file;
    }

    private function removeStoredFiles(array $storedPaths, Throwable $previous): void
    {
        if ($storedPaths !== [] && ! Storage::disk('local')->delete($storedPaths)) {
            throw new RuntimeException('File yang gagal diproses tidak berhasil dibersihkan.', previous: $previous);
        }
    }

    private function writeLog(Dokumen $dokumen, string $aksi, ?string $keterangan = null): void
    {
        DokumenLog::create([
            'dokumen_id' => $dokumen->id,
            'user_id' => Auth::guard('admin')->id(),
            'aksi' => $aksi,
            'keterangan' => $keterangan,
        ]);
    }
}
